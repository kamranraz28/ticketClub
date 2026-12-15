<?php

namespace App\Http\Controllers;

use App\Models\Ticket;
use App\Services\GuestRegistrationService;
use App\Services\PaymentService;
use App\Services\SslCommerzService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Inertia\Inertia;

class PaymentController extends Controller
{
    public function __construct(
        protected PaymentService $paymentService,
        protected GuestRegistrationService $guests,
    ) {}

    /**
     * Kick a guest off to the SSLCommerz checkout. No account is required.
     */
    public function initiate(Request $request, string $uuid)
    {
        $ticket = Ticket::with('event')->where('uuid', $uuid)->firstOrFail();

        if ($ticket->status === 'confirmed' && data_get($ticket->metadata, 'payment.verified')) {
            return $this->successResponse($ticket);
        }

        if ($ticket->status !== 'reserved') {
            return $this->failedResponse($ticket, 'This registration is no longer payable.');
        }

        if ($ticket->reserved_until && $ticket->reserved_until->isPast()) {
            $this->guests->discardPendingPayment($ticket);

            return $this->abandonedResponse($ticket, 'Your registration expired before payment was completed.');
        }

        $checkout = $this->paymentService->createCheckoutForTicket($ticket);

        if (! $checkout || empty($checkout['checkout_url'])) {
            Log::error('Payment initiation failed', ['ticket_uuid' => $ticket->uuid]);

            // A transient gateway failure must not burn the reservation or the
            // voucher. Keep the hold and give the guest a one-tap retry.
            return redirect()->route('tickets.public.failed')->with('flash', [
                'error' => 'We could not reach the payment gateway. Please try again.',
                'retry_url' => route('payment.initiate', $ticket->uuid),
            ]);
        }

        return Inertia::location($checkout['checkout_url']);
    }

    /**
     * Customer returns from the hosted checkout after paying. The POST body
     * carries tran_id + val_id; only the server-side validation decides.
     */
    public function success(Request $request)
    {
        $tranId = $this->payload($request, 'tran_id');
        $valId = $this->payload($request, 'val_id');

        if (! $tranId) {
            return redirect()->route('home')
                ->with('flash', ['error' => 'Payment reference not found.']);
        }

        $ticket = $this->locateTicket($tranId);

        if (! $ticket) {
            return redirect()->route('home')
                ->with('flash', ['error' => 'Paid ticket not found.']);
        }

        if (in_array($ticket->status, ['cancelled', 'rejected'], true)) {
            return $this->failedResponse($ticket, 'Payment verification failed.');
        }

        // The customer may retry / refresh the return URL after success.
        if ($ticket->status === 'confirmed' && data_get($ticket->metadata, 'payment.verified')) {
            return $this->successResponse($ticket);
        }

        if (! $valId) {
            // Keep the reservation: the IPN may still arrive and confirm it.
            return $this->failedResponse($ticket, 'Payment could not be verified yet. Please check your email shortly.');
        }

        $validation = $this->paymentService->verify($valId);
        Log::info('SSLCommerz validation result', ['tran_id' => $tranId, 'val_id' => $valId, 'result' => $validation]);

        if ($validation === null) {
            // Transient gateway/network problem — keep the reservation for the
            // IPN or the pruner rather than deleting a possibly-paid ticket.
            return $this->failedResponse($ticket, 'We could not confirm the payment yet. Please check your email shortly.');
        }

        if (SslCommerzService::isValid($validation) && $this->paymentService->amountMatches($ticket, $validation, $tranId)) {
            $ticket = $this->paymentService->finalizeSuccessfulPayment($ticket, $validation);

            return $this->successResponse($ticket);
        }

        // Complete or nothing: only remove the reservation when the gateway
        // confirms this very transaction failed. A forged tran_id must not be
        // able to delete someone else's booking.
        if ($this->paymentService->belongsToTranId($validation, $tranId)) {
            $this->guests->discardPendingPayment($ticket);
        }

        return $this->failedResponse($ticket, 'Payment could not be verified. Please try again.');
    }

    /**
     * Customer aborted the payment on the gateway page.
     */
    public function fail(Request $request)
    {
        $tranId = $this->payload($request, 'tran_id');
        $ticket = $tranId ? $this->paymentService->findTicketByTranId($tranId) : null;

        if ($ticket && $ticket->status === 'reserved') {
            $this->guests->discardPendingPayment($ticket);
        }

        return redirect()->route('tickets.public.failed')
            ->with('flash', ['error' => 'Payment failed — no registration was kept.']);
    }

    /**
     * Customer pressed "cancel" on the gateway page.
     */
    public function cancel(Request $request)
    {
        $tranId = $this->payload($request, 'tran_id');
        $ticket = $tranId ? $this->paymentService->findTicketByTranId($tranId) : null;

        if ($ticket && $ticket->status === 'reserved') {
            $this->guests->discardPendingPayment($ticket);
        }

        return redirect()->route('tickets.public.failed')
            ->with('flash', ['warning' => 'Payment cancelled — no registration was kept.']);
    }

    /**
     * Server-to-server notification from SSLCommerz. It is a safety net for
     * when the customer closes the browser before the success redirect.
     */
    public function ipn(Request $request)
    {
        $tranId = $this->payload($request, 'tran_id');
        $valId = $this->payload($request, 'val_id');

        if (! $tranId) {
            Log::warning('SSLCommerz IPN missing tran_id', ['payload' => $request->all()]);

            return response('Missing tran_id', 200);
        }

        $ticket = $this->locateTicket($tranId);

        if (! $ticket) {
            Log::warning('SSLCommerz IPN ticket not found', ['tran_id' => $tranId]);

            return response('Ticket not found', 200);
        }

        if ($ticket->status === 'confirmed' && data_get($ticket->metadata, 'payment.verified')) {
            return response('Already confirmed', 200);
        }

        if (! $valId) {
            Log::warning('SSLCommerz IPN missing val_id', ['tran_id' => $tranId]);

            return response('Missing val_id', 200);
        }

        $validation = $this->paymentService->verify($valId);

        if ($validation === null) {
            // Ask SSLCommerz to retry: we could not reach the validator.
            Log::warning('SSLCommerz IPN validation unavailable', ['tran_id' => $tranId, 'val_id' => $valId]);

            return response('Validator unavailable', 500);
        }

        if (SslCommerzService::isValid($validation) && $this->paymentService->amountMatches($ticket, $validation, $tranId)) {
            $this->paymentService->finalizeSuccessfulPayment($ticket, $validation);
            Log::info('SSLCommerz IPN confirmed payment', ['tran_id' => $tranId, 'val_id' => $valId]);

            return response('OK', 200);
        }

        Log::warning('SSLCommerz IPN validation failed', [
            'tran_id' => $tranId,
            'val_id' => $valId,
            'result' => $validation,
        ]);

        // 200 so SSLCommerz stops retrying a transaction we will never accept.
        return response('Invalid', 200);
    }

    protected function locateTicket(?string $tranId): ?Ticket
    {
        if (! $tranId) {
            return null;
        }

        return $this->paymentService->findTicketByTranId($tranId)
            ?? $this->paymentService->findTicketByOrderNumber($tranId);
    }

    protected function payload(Request $request, string $key): ?string
    {
        $value = $request->input($key, $request->query($key));

        return is_string($value) && trim($value) !== '' ? trim($value) : null;
    }

    protected function successResponse(Ticket $ticket)
    {
        return redirect()->route('tickets.public.success', ['uuid' => $ticket->uuid])
            ->with('flash', ['success' => 'Payment successful! Your event ticket is booked.']);
    }

    protected function failedResponse(Ticket $ticket, string $reason)
    {
        return redirect()->route('tickets.public.failed')
            ->with('flash', ['error' => $reason]);
    }

    protected function abandonedResponse(Ticket $ticket, string $reason)
    {
        $uuid = $ticket->event?->uuid;

        return $uuid
            ? redirect()->route('events.public.show', $uuid)->with('flash', ['error' => $reason])
            : redirect()->route('home')->with('flash', ['error' => $reason]);
    }
}
