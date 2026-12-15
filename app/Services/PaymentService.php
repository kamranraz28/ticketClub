<?php

namespace App\Services;

use App\Jobs\SendTicketEmail;
use App\Models\Ticket;
use App\Models\TicketAction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentService
{
    public function __construct(protected SslCommerzService $sslCommerz) {}

    public function createCheckoutForTicket(Ticket $ticket): ?array
    {
        $ticket->loadMissing(
            'event:id,uuid,title',
            'customer:id,first_name,last_name,email,phone,metadata',
            'user:id,name,email'
        );

        $orderNumber = $this->generateOrderNumber($ticket);
        $address = data_get($ticket->customer?->metadata, 'address');

        $payment = $this->sslCommerz->createPayment([
            'total_amount' => number_format((float) $ticket->price, 2, '.', ''),
            'tran_id' => $orderNumber,
            'success_url' => route('payment.success'),
            'fail_url' => route('payment.fail'),
            'cancel_url' => route('payment.cancel'),
            'ipn_url' => $this->sslCommerz->ipnUrl(),
            'cus_name' => $this->customerName($ticket),
            'cus_email' => $this->customerEmail($ticket),
            'cus_add1' => is_string($address) && trim($address) !== '' ? $address : 'Dhaka, Bangladesh',
            'cus_add2' => '',
            'cus_city' => 'Dhaka',
            'cus_state' => 'Dhaka',
            'cus_postcode' => '1000',
            'cus_country' => 'Bangladesh',
            'cus_phone' => $this->customerPhone($ticket),
            'num_of_item' => 1,
            'product_name' => $ticket->event?->title ?? 'Event ticket',
            'product_category' => 'Event Ticket',
            'product_profile' => 'general',
            'shipping_method' => 'NO',
            'value_a' => $ticket->uuid,
            'value_b' => $ticket->event?->uuid,
        ]);

        if (! $payment || empty($payment['checkout_url'])) {
            return null;
        }

        $this->storePaymentMetadata($ticket, array_merge($payment, [
            'order_number' => $orderNumber,
            'tran_id' => $payment['tran_id'] ?? $orderNumber,
            'currency' => $this->sslCommerz->currency(),
        ]));

        return $payment;
    }

    /**
     * Ask SSLCommerz to validate a completed transaction by its val_id.
     */
    public function verify(string $valId): ?array
    {
        return $this->sslCommerz->validatePayment($valId);
    }

    public function findTicketByTranId(string $tranId): ?Ticket
    {
        return Ticket::query()
            ->whereIn('status', ['pending_approval', 'reserved', 'confirmed'])
            ->whereRaw("json_extract(metadata, '$.payment.tran_id') = ?", [$tranId])
            ->first();
    }

    public function findTicketByOrderNumber(string $orderNumber): ?Ticket
    {
        $ticketId = $this->extractTicketIdFromOrderNumber($orderNumber);

        return $ticketId
            ? Ticket::query()
                ->whereKey($ticketId)
                ->whereIn('status', ['pending_approval', 'reserved', 'confirmed'])
                ->first()
            : null;
    }

    /**
     * Guard against a callback claiming an amount that does not match the
     * ticket. SSLCommerz validates the request, this validates the payload.
     */
    public function amountMatches(Ticket $ticket, array $validation, ?string $submittedTranId = null): bool
    {
        $expected = round((float) $ticket->price, 2);
        $paid = round((float) ($validation['amount'] ?? 0), 2);
        $currency = strtoupper((string) ($validation['currency'] ?? $this->sslCommerz->currency()));

        $expectedTranId = (string) (
            $submittedTranId
            ?? data_get($ticket->metadata, 'payment.tran_id')
            ?? data_get($ticket->metadata, 'payment.order_number')
        );
        $validatedTranId = (string) ($validation['tran_id'] ?? '');

        // The validated transaction must belong to this callback, not merely
        // carry the right amount (otherwise a val_id could be replayed).
        if ($validatedTranId !== '' && $expectedTranId !== '' && ! hash_equals($expectedTranId, $validatedTranId)) {
            return false;
        }

        return abs($expected - $paid) < 0.01
            && $currency === strtoupper($this->sslCommerz->currency());
    }

    /**
     * Whether a validation response describes this exact transaction. Used
     * before deleting a reservation on a failed payment so a forged tran_id
     * cannot remove someone else's booking.
     */
    public function belongsToTranId(array $validation, string $tranId): bool
    {
        $validatedTranId = (string) ($validation['tran_id'] ?? '');

        return $validatedTranId !== '' && hash_equals($validatedTranId, $tranId);
    }

    public function finalizeSuccessfulPayment(Ticket $ticket, array $validation): Ticket
    {
        $alreadyConfirmed = false;

        $ticket = DB::transaction(function () use ($ticket, $validation, &$alreadyConfirmed) {
            // Lock the row so the browser callback and the IPN cannot both
            // send a confirmation email for the same payment.
            $locked = Ticket::query()->lockForUpdate()->findOrFail($ticket->id);

            $alreadyConfirmed = $locked->status === 'confirmed'
                && (bool) data_get($locked->metadata, 'payment.verified');

            $oldStatus = $locked->status;

            $locked->update([
                'status' => 'confirmed',
                'approved_at' => $locked->approved_at ?? now(),
                'reserved_until' => null,
            ]);

            $transactionId = $validation['bank_tran_id']
                ?? ($validation['val_id'] ?? null);

            $this->storePaymentMetadata($locked, [
                'verified' => true,
                'tran_id' => $validation['tran_id'] ?? data_get($locked->metadata, 'payment.tran_id'),
                'val_id' => $validation['val_id'] ?? null,
                'transaction_id' => $transactionId,
                'bank_txn_id' => $validation['bank_tran_id'] ?? null,
                'method' => $validation['card_type'] ?? null,
                'amount' => $validation['amount'] ?? null,
                'currency' => $validation['currency'] ?? $this->sslCommerz->currency(),
                'status' => $validation['status'] ?? null,
                'risk_level' => $validation['risk_level'] ?? null,
                'verified_at' => now()->toIso8601String(),
            ]);

            TicketAction::create([
                'ticket_id' => $locked->id,
                'event_id' => $locked->event_id,
                'customer_id' => $locked->customer_id,
                'action' => $alreadyConfirmed ? 'payment_verified' : 'paid',
                'status_from' => $alreadyConfirmed ? 'confirmed' : $oldStatus,
                'status_to' => 'confirmed',
                'actor_id' => null,
                'notes' => 'Payment successful via SSLCommerz. Transaction: '.($transactionId ?? 'n/a'),
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
            ]);

            return $locked;
        });

        if (! $alreadyConfirmed) {
            $this->sendTicketToCustomer($ticket->fresh());
        }

        return $ticket;
    }

    protected function sendTicketToCustomer(Ticket $ticket): void
    {
        // Queued: previously this rendered the PDF twice (once here, once
        // inside sendEmail) on the payment-return request.
        SendTicketEmail::dispatch($ticket->uuid)->afterCommit();
    }

    protected function storePaymentMetadata(Ticket $ticket, array $data): void
    {
        $metadata = $this->decodeMetadata($ticket->metadata ?? []);
        $metadata['payment'] = array_merge($metadata['payment'] ?? [], $data);
        $ticket->metadata = $metadata;
        $ticket->saveQuietly();
    }

    protected function decodeMetadata(mixed $metadata): array
    {
        $decoded = $metadata;

        for ($i = 0; $i < 3 && is_string($decoded); $i++) {
            $decoded = json_decode($decoded, true);
        }

        return is_array($decoded) ? $decoded : [];
    }

    protected function customerName(Ticket $ticket): string
    {
        $customer = $ticket->customer;

        if ($customer) {
            return trim($customer->first_name.' '.$customer->last_name) ?: 'Valued Customer';
        }

        return $ticket->user?->name ?? 'Valued Customer';
    }

    protected function customerEmail(Ticket $ticket): string
    {
        $email = $ticket->customer?->email ?? $ticket->user?->email;

        return is_string($email) && trim($email) !== '' ? $email : 'guest@example.com';
    }

    protected function customerPhone(Ticket $ticket): string
    {
        $phone = $ticket->customer?->phone ?? '';

        return is_string($phone) && trim($phone) !== '' ? $phone : '01700000000';
    }

    protected function generateOrderNumber(Ticket $ticket): string
    {
        // SSLCommerz limits tran_id to 30 characters, so keep the ticket id
        // plus a short random suffix rather than the full uuid. The random
        // part makes a retried checkout a distinct transaction.
        return $this->sslCommerz->prefix().'-'.$ticket->id.'-'.strtoupper(Str::random(8));
    }

    protected function extractTicketIdFromOrderNumber(string $orderNumber): ?int
    {
        $pattern = '/^'.preg_quote($this->sslCommerz->prefix(), '/').'-(\d+)-[A-Z0-9]{8}$/i';

        if (! preg_match($pattern, ltrim($orderNumber, '/'), $matches)) {
            return null;
        }

        return (int) $matches[1];
    }
}
