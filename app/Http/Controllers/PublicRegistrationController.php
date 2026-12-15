<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Services\GuestRegistrationService;
use App\Support\PaymentAmount;
use App\Support\PhoneNumber;
use App\Support\TshirtSize;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class PublicRegistrationController extends Controller
{
    public function __construct(
        protected GuestRegistrationService $guests,
    ) {
    }

    public function create(string $uuid, Request $request)
    {
        // module + venue come along for the ride: every session is serialised to
        // the page with its effective price, access and seat limit, and those
        // all read down the inheritance chain rather than the row itself.
        $event = Event::published()
            ->with(['sessions' => fn ($q) => $q->withSeatCounts()->chronological()->with('module', 'venue')])
            ->where('uuid', $uuid)
            ->firstOrFail();

        if (! $event->isBookingOpen()) {
            return back()->with('flash', ['error' => 'Booking for this event has closed.']);
        }

        // ?category=<id> deep-links from the event page's category cards.
        $preselectedCategory = $request->integer('category') ?: null;
        if ($preselectedCategory && ! $event->categoryPrices()->where('guest_category_id', $preselectedCategory)->exists()) {
            $preselectedCategory = null;
        }

        return Inertia::render('Public/Register', [
            'event' => [
                'uuid' => $event->uuid,
                'title' => $event->title,
                'start_date' => $event->start_date,
                'end_date' => $event->end_date,
                'venue_name' => $event->venue_name,
                'venue_address' => $event->venue_address,
                'is_booking_open' => $event->isBookingOpen(),
                'registration_deadline' => $event->registration_deadline,
                'max_capacity' => $event->max_capacity,
                'event_type' => $event->event_type,
                'banner_image' => $event->banner_image,
                // Price comes only from the guest category picked first.
                'guestCategories' => $event->categoryPrices()
                    ->whereHas('category', fn ($q) => $q->where('is_active', true))
                    ->with('category:id,name,slug,sort_order')
                    ->get()
                    ->sortBy(fn ($row) => $row->category?->sort_order ?? 0)
                    ->values()
                    ->map(function ($row) {
                        $taken = $row->seatsTaken();
                        $remaining = $row->capacity !== null && $row->capacity > 0
                            ? max(0, $row->capacity - $taken)
                            : null;

                        return [
                            'id' => $row->guest_category_id,
                            'name' => $row->category?->name,
                            'slug' => $row->category?->slug,
                            'price' => (float) $row->currentPrice(),
                            'capacity' => $row->capacity,
                            'seats_taken' => $taken,
                            'remaining' => $remaining,
                            'is_full' => $remaining !== null && $remaining === 0,
                            'benefits' => $row->benefits ?? [],
                        ];
                    })
                    ->values(),
                // Searchable nationality dropdown (ISO alpha-3 codes).
                'nationalities' => \App\Models\Nationality::ordered()
                    ->get(['code', 'name'])
                    ->map(fn ($n) => ['code' => $n->code, 'name' => $n->name])
                    ->values(),
                'isFull' => $event->isFull(),
            ],
            'preselectedCategoryId' => $preselectedCategory,
            'tshirtSizes' => TshirtSize::options(),
        ]);
    }

    public function csrfToken()
    {
        // A public, CSRF-free endpoint that hands back the token of the
        // current session. A page that sat open (or a session that rotated)
        // otherwise carries a stale token and every POST dies with a 419.
        return response()->json(['token' => csrf_token()]);
    }

    /**
     * Live voucher preview while typing: validates the code + email combo,
     * the usage cap and the discount against the current category.
     * The checkout POST re-validates everything — this is display only.
     */
    public function checkVoucher(Request $request, string $uuid)
    {
        $event = Event::published()->where('uuid', $uuid)->firstOrFail();

        $validated = $request->validate([
            'voucher_code' => ['required', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:190'],
            'guest_category_id' => ['nullable', 'integer', Rule::exists('guest_categories', 'id')->where(fn ($q) => $q->where('is_active', true))],
        ]);

        $code = trim((string) $validated['voucher_code']);
        $email = strtolower(trim((string) ($validated['email'] ?? '')));

        $voucher = \App\Models\Voucher::where('code', strtoupper($code))->first();

        if (! $voucher) {
            return response()->json([
                'valid' => false,
                'message' => "We can't find that voucher code. Double-check it and try again.",
            ]);
        }

        if (! $voucher->is_active) {
            return response()->json([
                'valid' => false,
                'message' => 'This voucher is deactivated and can no longer be used.',
            ]);
        }

        if (! $voucher->hasStarted()) {
            return response()->json([
                'valid' => false,
                'message' => 'This voucher is not active yet. Please try again later.',
            ]);
        }

        if ($voucher->hasExpired()) {
            return response()->json([
                'valid' => false,
                'message' => 'This voucher has expired. Please try a different one.',
            ]);
        }

        if ($voucher->isExhausted()) {
            return response()->json([
                'valid' => false,
                'message' => 'This voucher has reached its max limit — please try a different voucher.',
            ]);
        }

        if ($voucher->isEmailRestricted()) {
            if ($email === '') {
                return response()->json([
                    'valid' => false,
                    'message' => 'This voucher is reserved for specific emails — enter your email above first.',
                ]);
            }

            if (! $voucher->allowsEmail($email)) {
                return response()->json([
                    'valid' => false,
                    'message' => "This voucher isn't valid for {$email}. Use the email it was issued to.",
                ]);
            }
        }

        if ($voucher->isCategoryRestricted()) {
            if (empty($validated['guest_category_id'])) {
                return response()->json([
                    'valid' => false,
                    'message' => 'Select your guest category first, then check this voucher.',
                ]);
            }

            if (! $voucher->allowsCategory((int) $validated['guest_category_id'])) {
                return response()->json([
                    'valid' => false,
                    'message' => 'This voucher is not valid for the selected guest category.',
                ]);
            }
        }

        // Preview the discount on the current category total.
        $base = 0.0;
        if (! empty($validated['guest_category_id'])) {
            $row = $event->priceForCategory((int) $validated['guest_category_id']);
            $base += $row ? $row->currentPrice() : 0.0;
        }

        $discount = round($base * ((float) $voucher->discount_percent) / 100, 2);
        [$total, $discount] = array_values(PaymentAmount::payable($base, $discount));

        return response()->json([
            'valid' => true,
            'code' => $voucher->code,
            'discount_percent' => (float) $voucher->discount_percent,
            'discount_amount' => $discount,
            'total' => $total,
            'message' => $total <= 0 && $base > 0
                ? 'Voucher applied — your pass is now free.'
                : ($discount > 0
                    ? "Voucher applied — you save BDT {$discount}."
                    : 'Voucher applied.'),
        ]);
    }

    public function store(Request $request, string $uuid)
    {
        $event = Event::published()->where('uuid', $uuid)->firstOrFail();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['required', 'string', 'max:20'],
            'nationality' => ['required', 'string', 'size:3', Rule::exists('nationalities', 'code')],
            'tshirt_size' => ['nullable', 'string', Rule::in(TshirtSize::options())],
            'guest_category_id' => ['required', 'integer', Rule::exists('guest_categories', 'id')->where(fn ($q) => $q->where('is_active', true))],
            'voucher_code' => ['nullable', 'string', 'max:50'],
        ]);

        // Guests no longer pick a ticket tier; book the standard entry.
        $validated['ticket_type'] ??= 'general';

        if (! PhoneNumber::isValid($validated['phone'])) {
            return back()->withErrors(['phone' => 'Please enter a valid Bangladeshi mobile number.'])
                ->withInput();
        }

        try {
            $ticket = $this->guests->register($event, $validated);
        } catch (\RuntimeException $e) {
            return back()->with('flash', ['error' => $e->getMessage()])->withInput();
        }

        if ($ticket->status === 'confirmed') {
            // PDF + mail go to the queue — the success page must not wait on
            // DomPDF and SMTP when thousands register at once.
            \App\Jobs\SendTicketEmail::dispatch($ticket->uuid)->afterCommit();

            return redirect()->route('tickets.public.success', ['uuid' => $ticket->uuid])
                ->with('flash', ['success' => 'Your ticket is ready!']);
        }

        return redirect()->route('payment.initiate', ['uuid' => $ticket->uuid])
            ->with('flash', ['success' => 'Redirecting to the secure payment gateway…']);
    }
}