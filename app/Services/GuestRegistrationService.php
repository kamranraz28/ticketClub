<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Event;
use App\Models\EventGuestCategory;
use App\Models\EventModule;
use App\Models\EventSession;
use App\Models\Ticket;
use App\Models\TicketAction;
use App\Support\PaymentAmount;
use App\Support\PhoneNumber;
use App\Support\TshirtSize;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Guest, account-free registration.
 *
 * A visitor provides name / email / phone, we find-or-create a Customer and
 * book a ticket as 'reserved' (a payment is due) or 'confirmed' (free event or
 * fully covered by a voucher). There is deliberately no 'pending_approval' in
 * this flow — a registration either completes payment or is removed entirely.
 */
class GuestRegistrationService
{
    public function __construct(
        protected RegistrationService $registrationService,
        protected VoucherService $voucherService,
    ) {
    }

    public function register(Event $event, array $input): Ticket
    {
        return DB::transaction(function () use ($event, $input) {
            $session = $this->resolveSession($event, $input['event_session_id'] ?? null);
            $sessions = $this->resolveSessions($event, $input['session_ids'] ?? []);

            if ($session) {
                $sessions = $sessions->reject(fn ($s) => (int) $s->id === (int) $session->id)
                    ->prepend($session)
                    ->values();
            }

            $modules = $this->resolveModules($event, $input, $sessions);

            // The public form no longer picks modules or rooms. Coverage is
            // what the admin granted the guest category module by module:
            // every bookable module that admits the category. When no module
            // carries any category restriction, that is every bookable module
            // (full access); when none admits the category at all, refuse.
            // An event without bookable modules keeps the whole-event ticket.
            if ($modules->isEmpty() && empty($input['admin_comp'])) {
                $categoryId = (int) ($input['guest_category_id'] ?? 0);

                if ($categoryId) {
                    $bookable = $event->modules()->bookable()->ordered()->get();
                    $allowed = $bookable->filter(fn (EventModule $module) => $module->allowsCategory($categoryId))->values();

                    if ($allowed->isEmpty() && $bookable->isNotEmpty()) {
                        throw new \RuntimeException('No modules are available for your guest category.');
                    }

                    $modules = $allowed;
                }
            }

            $this->assertNoOverlap($sessions);

            // Admin comp registrations bypass category gating (organiser
            // override) but keep every seat, overlap and duplicate guard.
            if (empty($input['admin_comp'])) {
                $this->assertCategoryAccess($event, $input, $modules, $sessions);
            }

            // Lock the category row before the session rows. Every checkout for
            // this category queues here, so two payers cannot take the last
            // seat between the count and the insert.
            $this->assertCategorySeatAvailable($event, (int) ($input['guest_category_id'] ?? 0));

            if ($event->isFull() && $sessions->isEmpty() && $modules->isEmpty()) {
                throw new \RuntimeException('This event is fully booked.');
            }

            if (! $event->isBookingOpen()) {
                throw new \RuntimeException('Booking for this event has closed.');
            }

            // Lock every chosen room's ticket rows so two simultaneous
            // checkouts cannot both take the last seat.
            foreach ($sessions as $locked) {
                $this->assertSeatAvailable($locked);
            }

            $customer = $this->findOrCreateCustomer($input);

            // Prevent duplicate tickets: one ticket per email or phone per event.
            // An unpaid reservation past its hold no longer holds a seat, so it
            // is discarded here even if the retention scheduler is behind.
            $existingTicket = Ticket::where('event_id', $event->id)
                ->where(function ($query) use ($customer) {
                    $query->where('customer_id', $customer->id)
                        ->orWhereHas('customer', function ($q) use ($customer) {
                            $q->where('email', $customer->email)
                                ->orWhere('phone', $customer->phone)
                                ->orWhere('phone_normalized', $customer->phone_normalized);
                        });
                })
                ->whereNotIn('status', ['cancelled'])
                ->latest('id')
                ->first();

            if ($existingTicket) {
                if ($existingTicket->status === 'reserved' && $existingTicket->reserved_until?->isPast()) {
                    // Delete only the ticket; the customer row is reused below.
                    $existingTicket->delete();
                } else {
                    throw new \RuntimeException('A ticket already exists for this event with this email or phone number.');
                }
            }

            $ticket = $this->bookTicket($event, $customer, $input, $sessions, $modules);

            // Free or fully-discounted tickets are complete immediately.
            if ($ticket->status === 'confirmed') {
                $ticket->fresh(['event', 'customer', 'modules']);
            }

            return $ticket;
        });
    }

    /**
     * The modules a registration is buying.
     *
     * Every chosen room implies its own module, so picking schedules still
     * buys into the right doors. An empty result means the old whole-event
     * ticket, which is valid everywhere.
     */
    protected function resolveModules(Event $event, array $input, Collection $sessions): Collection
    {
        $ids = collect($input['module_ids'] ?? [])
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        foreach ($sessions as $session) {
            if ($session->module_id) {
                $ids = $ids->push((int) $session->module_id);
            }
        }

        $ids = $ids->unique()->values();

        if ($ids->isEmpty()) {
            return collect();
        }

        $modules = EventModule::where('event_id', $event->id)
            ->whereIn('id', $ids)
            ->ordered()
            ->get();

        if ($modules->count() !== $ids->count()) {
            throw new \RuntimeException('One of the selected modules does not belong to this event.');
        }

        $closed = $modules->first(fn (EventModule $m) => ! $m->isBookable());

        if ($closed) {
            throw new \RuntimeException('"'.$closed->name.'" is not open for registration.');
        }

        return $modules;
    }

    /**
     * One room per schedule choice. Each id is validated like the legacy
     * single room: it must belong to this event, be bookable, and not started.
     */
    protected function resolveSessions(Event $event, $ids): Collection
    {
        return collect($ids ?? [])
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values()
            ->map(fn ($id) => $this->resolveSession($event, $id));
    }

    /**
     * A ticket may name a room, but only a real bookable room of this event.
     */
    protected function resolveSession(Event $event, $sessionId): ?EventSession
    {
        if (blank($sessionId)) {
            return null;
        }

        $session = EventSession::where('event_id', $event->id)->find($sessionId);

        if (! $session) {
            throw new \RuntimeException('That session does not belong to this event.');
        }

        if (! $session->isBookable()) {
            throw new \RuntimeException('This session is not open for public registration.');
        }

        $sessionDate = $session->session_date?->toDateString() ?? $session->start_time?->toDateString();

        if ($sessionDate && $event->start_date && $event->end_date
            && ($sessionDate < $event->start_date->toDateString()
                || $sessionDate > $event->end_date->toDateString())) {
            throw new \RuntimeException('That session is outside this event\'s dates.');
        }

        if ($session->start_time && $session->start_time->isPast()) {
            throw new \RuntimeException('This session has already started.');
        }

        return $session;
    }

    protected function assertSeatAvailable(EventSession $session): void
    {
        $taken = (int) $session->tickets()
            ->whereIn('status', ['confirmed', 'reserved'])
            ->lockForUpdate()
            ->count();

        $capacity = $session->effectiveCapacity();

        if ($capacity > 0 && $taken >= $capacity) {
            throw new \RuntimeException(sprintf(
                '%s is full (%d of %d seats taken).',
                $session->roomLabel(),
                $taken,
                $capacity
            ));
        }
    }

    /**
     * One holder cannot be in two rooms at once: any two chosen schedules
     * whose times overlap are rejected, no matter which modules they belong
     * to. Sessions without times are skipped — they cannot clash.
     */
    protected function assertNoOverlap(Collection $sessions): void
    {
        $timed = $sessions->filter(fn ($s) => $s->start_time && $s->end_time)->values();

        foreach ($timed as $i => $a) {
            foreach ($timed->slice($i + 1) as $b) {
                if ($a->start_time->lt($b->end_time) && $b->start_time->lt($a->end_time)) {
                    throw new \RuntimeException(sprintf(
                        '"%s" overlaps "%s" — you cannot book two sessions at the same time.',
                        $a->title,
                        $b->title
                    ));
                }
            }
        }
    }

    /**
     * A module restricted to certain guest categories admits only those.
     * Modules with no restriction stay open to everyone. Sessions inherit
     * their module's restriction; module-less sessions are always allowed.
     */
    protected function assertCategoryAccess(Event $event, array $input, Collection $modules, Collection $sessions): void
    {
        $categoryId = (int) ($input['guest_category_id'] ?? 0);

        // No category yet: bookTicket reports that with the proper message.
        if (! $categoryId) {
            return;
        }

        $restricted = $modules
            ->each(fn (EventModule $m) => $m->loadMissing('guestCategories'))
            ->reject(fn (EventModule $m) => $m->allowsCategory($categoryId));

        if ($restricted->isNotEmpty()) {
            throw new \RuntimeException(sprintf(
                '"%s" is not available for your guest category.',
                $restricted->first()->name
            ));
        }

        $sessions->each(fn ($s) => $s->loadMissing('module.guestCategories'));
        $bad = $sessions->first(fn ($s) => $s->module && ! $s->module->allowsCategory($categoryId));

        if ($bad) {
            throw new \RuntimeException(sprintf(
                '"%s" is not available for your guest category.',
                $bad->title
            ));
        }
    }

    /**
     * A category's seat cap is held by confirmed and reserved tickets. The row
     * lock serialises checkouts for the same category across the count and the
     * insert, which is what prevents the last seat being sold twice.
     */
    protected function assertCategorySeatAvailable(Event $event, int $categoryId): void
    {
        if ($categoryId <= 0) {
            // Admin comps have no category and are not capped here.
            return;
        }

        $row = EventGuestCategory::where('event_id', $event->id)
            ->where('guest_category_id', $categoryId)
            ->lockForUpdate()
            ->first();

        if (! $row) {
            throw new \RuntimeException('That category is not available for this event.');
        }

        if (! $row->category?->is_active) {
            throw new \RuntimeException('That category is not available for this event.');
        }

        if ($row->capacity === null || $row->capacity <= 0) {
            return;
        }

        $taken = Ticket::where('event_id', $event->id)
            ->where('guest_category_id', $categoryId)
            ->whereIn('status', ['confirmed', 'reserved', 'redeemed'])
            ->count();

        if ($taken >= $row->capacity) {
            $name = $row->category?->name ?? 'This category';

            throw new \RuntimeException($name.' tickets are sold out.');
        }
    }

    protected function findOrCreateCustomer(array $input): Customer
    {
        $name = trim((string) ($input['name'] ?? ''));
        $parts = preg_split('/\s+/', $name, 2);
        $firstName = $parts[0] ?? 'Guest';
        $lastName = trim($parts[1] ?? '');
        $phone = trim((string) ($input['phone'] ?? ''));
        $nationality = strtoupper(trim((string) ($input['nationality'] ?? ''))) ?: null;
        // Only captured while the size window is open; null once it closes.
        $tshirtSize = TshirtSize::normalize($input['tshirt_size'] ?? null);

        $customer = Customer::where('email', trim($input['email']))->first();

        if (! $customer) {
            $customer = Customer::create([
                'uuid' => (string) Str::uuid(),
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => trim($input['email']),
                'phone' => $phone,
                'nationality' => $nationality,
                'tshirt_size' => $tshirtSize,
            ]);

            return $customer;
        }

        $customer->fill([
            'first_name' => $firstName,
            'last_name' => $lastName,
            'phone' => $phone,
            'nationality' => $nationality,
        ]);

        // Never wipe a size a customer already gave us just because the field
        // is now closed or was left blank.
        if ($tshirtSize !== null) {
            $customer->tshirt_size = $tshirtSize;
        }

        $customer->save();

        return $customer;
    }

    protected function bookTicket(Event $event, Customer $customer, array $input, Collection $sessions, ?Collection $modules = null): Ticket
    {
        $modules ??= collect();
        $session = $sessions->first();

        // Price comes ONLY from the guest category selected first.
        // Modules and schedules are just coverage — they never add price.
        // Admin comp registrations skip pricing entirely: free, confirmed.
        $isAdminComp = ! empty($input['admin_comp']);
        $priceRow = null;

        if ($isAdminComp) {
            $basePrice = 0.0;
        } else {
            $categoryId = (int) ($input['guest_category_id'] ?? 0);
            if (! $categoryId) {
                throw new \RuntimeException('Please select your guest category first.');
            }
            $priceRow = $event->priceForCategory($categoryId);
            if (! $priceRow) {
                throw new \RuntimeException('That category is not available for this event.');
            }
            $basePrice = $priceRow->currentPrice();
        }

        $voucher = null;
        $discount = 0.0;
        $voucherCode = trim((string) ($input['voucher_code'] ?? ''));
        if ($voucherCode !== '') {
            $voucher = $this->voucherService->findUsable(
                $voucherCode,
                $input['email'] ?? null,
                $priceRow?->guest_category_id !== null ? (int) $priceRow->guest_category_id : null
            );
            $discount = $this->voucherService->calculateDiscount($voucher, $basePrice);
        }

        $price = max(0, round($basePrice - $discount, 2));

        // A remainder below the gateway minimum (e.g. 99% off BDT 500 leaves
        // BDT 5) cannot be charged, so it becomes a free pass.
        if ($price > 0 && $price < PaymentAmount::minimum()) {
            if ($voucher) {
                $discount = round($basePrice, 2);
            }
            $price = 0.0;
        }

        $fullyCovered = $price <= 0;

        $metadata = [];
        if ($session) {
            $metadata['session'] = [
                'title' => $session->title,
                'hall' => $session->roomLabel(),
                'start_time' => $session->start_time?->toIso8601String(),
            ];
        }
        if ($sessions->count() > 1) {
            $metadata['sessions'] = $sessions->map(fn (EventSession $s) => [
                'id' => $s->id,
                'module_id' => $s->module_id,
                'title' => $s->title,
                'hall' => $s->roomLabel(),
                'session_date' => $s->session_date?->toDateString(),
                'start_time' => $s->start_time?->toIso8601String(),
                'end_time' => $s->end_time?->toIso8601String(),
            ])->values()->all();
        }
        if ($modules->isNotEmpty()) {
            $metadata['modules'] = $modules->map(fn (EventModule $m) => [
                'id' => $m->id,
                'code' => $m->code,
                'name' => $m->name,
            ])->values()->all();
        }
        if ($priceRow) {
            $metadata['guest_category'] = [
                'id' => $priceRow->guest_category_id,
                'price' => (float) $priceRow->currentPrice(),
            ];
        } elseif ($isAdminComp) {
            $metadata['admin_comp'] = true;
        }
        if ($voucher) {
            $metadata['voucher'] = [
                'code' => $voucher->code,
                'percent' => (float) $voucher->discount_percent,
                'discount' => $discount,
                'original_price' => $basePrice,
            ];
        }

        $ticketData = [
            'ticket_type' => $input['ticket_type'] ?? 'general',
            'guest_category_id' => $priceRow?->guest_category_id,
            'price' => $price,
            'discount_amount' => $discount,
            'voucher_id' => $voucher?->id,
            'currency' => 'BDT',
            'status' => $fullyCovered ? 'confirmed' : 'reserved',
            'event_session_id' => $session?->id,
            'reserved_until' => $fullyCovered ? null : now()->addMinutes((int) config('event.payment_hold_minutes', 30)),
            'metadata' => $metadata ?: null,
        ];

        if ($voucher) {
            $this->voucherService->redeem($voucher);
        }

        $ticket = $this->registrationService->register($event, $ticketData, $customer);

        // The coverage is what the scanner checks, so it is written here and
        // nowhere else.
        if ($modules->isNotEmpty()) {
            $ticket->modules()->sync($modules->pluck('id')->all());
            $ticket->load('modules');
        }

        if ($fullyCovered) {
            $ticket->update(['approved_at' => now()]);
            TicketAction::create([
                'ticket_id' => $ticket->id,
                'event_id' => $ticket->event_id,
                'customer_id' => $ticket->customer_id,
                'action' => 'paid',
                'status_from' => 'reserved',
                'status_to' => 'confirmed',
                'actor_id' => auth()->id(),
                'notes' => $isAdminComp
                    ? 'Registered by admin — no payment required'
                    : ($voucher
                        ? "Fully covered by voucher {$voucher->code} ({$voucher->discount_percent}% discount)"
                        : 'Free event — no payment required'),
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);
        }

        return $ticket;
    }

    /**
     * Price is the selected guest category's price.
     */
    private function resolveBasePrice(Event $event, Collection $sessions, Collection $modules, ?int $categoryId = null): float
    {
        if ($categoryId) {
            $row = $event->priceForCategory($categoryId);
            if ($row) {
                return $row->currentPrice();
            }
        }

        $fallback = $event->relationLoaded('categoryPrices')
            ? $event->categoryPrices->sortBy('price')->first()
            : $event->categoryPrices()->orderBy('price')->first();

        return $fallback ? $fallback->currentPrice() : 0.0;
    }

    /**
     * Complete an abandoned payment — remove every trace of the registration.
     * Ticket actions and check-ins cascade on delete.
     *
     * A guest who fills the form and never pays should not linger in the
     * attendee list, so an account-free customer left with no tickets at all
     * is soft-deleted alongside the registration.
     */
    public function discardPendingPayment(Ticket $ticket): void
    {
        $customerId = $ticket->customer_id;
        $voucherId = $ticket->voucher_id;

        $ticket->delete();

        // A checkout that never paid must not keep the voucher's use — release
        // it so the guest can try again with the same code.
        if ($voucherId) {
            \App\Models\Voucher::whereKey($voucherId)
                ->where('used_count', '>', 0)
                ->decrement('used_count');
        }

        if ($customerId === null) {
            return;
        }

        $customer = Customer::find($customerId);

        if (! $customer || $customer->user_id !== null) {
            return;
        }

        if (! $customer->tickets()->exists()) {
            $customer->delete();
        }
    }

    /**
     * Prune every 'reserved' ticket whose payment window has lapsed.
     *
     * @return int number of tickets removed
     */
    public function pruneExpiredReservations(): int
    {
        $expired = Ticket::where('status', 'reserved')
            ->whereNotNull('reserved_until')
            ->where('reserved_until', '<', now())
            ->with('customer')
            ->get();

        $count = 0;
        foreach ($expired as $ticket) {
            try {
                $this->discardPendingPayment($ticket);
                $count++;
            } catch (\Throwable $e) {
                Log::warning('Failed to prune abandoned reservation', [
                    'ticket_uuid' => $ticket->uuid,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $count;
    }

    /**
     * A readable attendee line used by the payment gateway / tickets.
     */
    public function customerName(Customer $customer): string
    {
        return $customer->full_name ?: 'Valued Guest';
    }

    public function normalizePhone(?string $phone): ?string
    {
        return PhoneNumber::normalize($phone);
    }
}