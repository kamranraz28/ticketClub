<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Services\QrCodeService;
use App\Services\TicketService;
use Illuminate\Support\Facades\URL;
use Inertia\Inertia;

/**
 * Public, account-free ticket views: payment success / failure pages and
 * signed download links issued from those pages or the tracking search.
 */
class PublicTicketController extends Controller
{
    public function __construct(
        protected TicketService $ticketService,
        protected QrCodeService $qrCodeService,
    ) {
    }

    public function success(string $uuid)
    {
        $ticket = Ticket::with([
            'event:id,title,start_date,end_date,venue_name,venue_address,event_type,banner_image',
            'customer:id,first_name,last_name,email,phone',
            'guestCategory:id,name,slug',
            'session:id,title,location,start_time,end_time',
            'addOns:id,name,price',
        ])->where('uuid', $uuid)->firstOrFail();

        if ($ticket->status !== 'confirmed') {
            abort(404, 'Ticket not found.');
        }

        $data = $this->ticketPayload($ticket);

        return Inertia::render('Public/TicketSuccess', [
            'ticket' => $data,
            'paid' => data_get($ticket->metadata, 'payment.verified', false) === true,
            'downloadUrl' => URL::temporarySignedRoute('tickets.public.download', now()->addHours(24), [
                'uuid' => $ticket->uuid,
            ]),
            'qrSvg' => $this->qrCodeService->generate($ticket),
        ]);
    }

    public function failed()
    {
        return Inertia::render('Public/PaymentFailed');
    }

    public function download(string $uuid)
    {
        $ticket = Ticket::where('uuid', $uuid)->where('status', 'confirmed')->firstOrFail();

        return $this->ticketService->downloadPdf($ticket);
    }

    public function downloadAll()
    {
        $uuids = collect(explode(',', request()->query('uuids', '')))
            ->filter(fn ($u) => preg_match('/^[a-f0-9-]{36}$/i', trim($u)) === 1)
            ->map(fn ($u) => trim($u));

        if ($uuids->isEmpty()) {
            abort(404);
        }

        $tickets = Ticket::with(['event', 'customer'])->whereIn('uuid', $uuids)->get();

        if ($tickets->isEmpty()) {
            abort(404);
        }

        $content = app(\App\Services\PdfTicketService::class)->generateCombined($tickets);

        return response()->streamDownload(function () use ($content) {
            echo $content;
        }, 'tickets-' . now()->format('Y-m-d') . '.pdf', [
            'Content-Type' => 'application/pdf',
        ]);
    }

    /**
     * Email a ticket to the address it was booked with. This is reachable
     * without an account, so the only thing making the request trustworthy is
     * the signed URL the tracking page issues plus the throttle on the route —
     * the controller still re-checks status and recipient before sending.
     */
    public function email(string $uuid)
    {
        $ticket = Ticket::with([
            'event:id,title,start_date,end_date,venue_name,venue_address,event_type,banner_image',
            'customer:id,first_name,last_name,email,phone',
        ])->where('uuid', $uuid)->firstOrFail();

        if (! in_array($ticket->status, ['confirmed', 'redeemed'], true)) {
            return $this->emailFailure('This ticket is not confirmed, so there is nothing to send yet.');
        }

        $customer = $ticket->customer;

        if (! $customer || ! $customer->email) {
            return $this->emailFailure('No email address is on file for this ticket. Please contact the event team.');
        }

        try {
            $this->ticketService->sendEmail($ticket);
        } catch (\Throwable $e) {
            report($e);

            return $this->emailFailure('We could not send the email right now. Please try again in a moment.', 500);
        }

        return response()->json([
            'success' => true,
            'message' => "Ticket sent to {$customer->email}.",
        ]);
    }

    protected function emailFailure(string $message, int $status = 422)
    {
        return response()->json([
            'success' => false,
            'message' => $message,
        ], $status);
    }

    protected function benefitsFor(Ticket $ticket): ?array
    {
        if (! $ticket->guest_category_id) {
            return null;
        }

        return \App\Models\EventGuestCategory::where('event_id', $ticket->event_id)
            ->where('guest_category_id', $ticket->guest_category_id)
            ->first()
            ?->benefits;
    }

    protected function ticketPayload(Ticket $ticket): array
    {
        return [
            'uuid' => $ticket->uuid,
            'ticket_type' => $ticket->ticket_type,
            'price' => $ticket->price,
            'discount_amount' => $ticket->discount_amount,
            'currency' => $ticket->currency,
            'status' => $ticket->status,
            'qr_code' => $ticket->qr_code,
            'registered_at' => $ticket->registered_at,
            'approved_at' => $ticket->approved_at,
            'event' => $ticket->event ? [
                'uuid' => $ticket->event->uuid,
                'title' => $ticket->event->title,
                'start_date' => $ticket->event->start_date,
                'end_date' => $ticket->event->end_date,
                'venue_name' => $ticket->event->venue_name,
                'venue_address' => $ticket->event->venue_address,
                'event_type' => $ticket->event->event_type,
                'banner_image' => $ticket->event->banner_image,
            ] : null,
            'customer' => $ticket->customer ? [
                'name' => $ticket->customer->full_name,
                'email' => $ticket->customer->email,
                'phone' => $ticket->customer->phone,
                'nationality' => $ticket->customer->nationality,
                'tshirt_size' => $ticket->customer->tshirt_size,
            ] : null,
            'category' => $ticket->guestCategory?->name,
            'benefits' => $this->benefitsFor($ticket),
            'session' => $ticket->session ? [
                'title' => $ticket->session->title,
                'location' => $ticket->session->location,
                'start_time' => $ticket->session->start_time,
                'end_time' => $ticket->session->end_time,
            ] : null,
            'add_ons' => $ticket->addOns->map(fn ($a) => [
                'id' => $a->id,
                'name' => $a->pivot->name ?? $a->name,
                'price' => (float) ($a->pivot->price ?? $a->price),
            ])->values(),
        ];
    }
}