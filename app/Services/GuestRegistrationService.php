<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Event;
use App\Models\EventGuestCategory;
use App\Models\Ticket;
use App\Models\TicketAction;
use App\Support\PaymentAmount;
use App\Support\PhoneNumber;
use App\Support\TshirtSize;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Guest, account-free registration.
 *
 * A visitor provides name / email / phone, we find-or-create a Customer and
 * book a ticket as 'reserved' (a payment is due) or 'confirmed' (free event or
 * fully covered by a voucher).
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
            $isAdminComp = ! empty($input['admin_comp']);

            if (! $event->isBookingOpen() && ! $isAdminComp) {
                throw new \RuntimeException('Booking for this event has closed.');
            }

            $this->assertCategorySeatAvailable($event, (int) ($input['guest_category_id'] ?? 0), $isAdminComp);

            if ($event->isFull()) {
                throw new \RuntimeException('This event is fully booked.');
            }

            $customer = $this->findOrCreateCustomer($input);

            // One ticket per email or phone per event. Stale unpaid holds are
            // discarded first so the guest can try again.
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
                    $existingTicket->delete();
                } else {
                    throw new \RuntimeException('A ticket already exists for this event with this email or phone number.');
                }
            }

            return $this->bookTicket($event, $customer, $input);
        });
    }

    protected function assertCategorySeatAvailable(Event $event, int $categoryId, bool $isAdminComp = false): void
    {
        if ($categoryId <= 0) {
            if (! $isAdminComp) {
                throw new \RuntimeException('Please select your guest category first.');
            }
            return;
        }

        $row = EventGuestCategory::where('event_id', $event->id)
            ->where('guest_category_id', $categoryId)
            ->lockForUpdate()
            ->first();

        if (! $row) {
            if ($isAdminComp) {
                return;
            }
            throw new \RuntimeException('That category is not available for this event.');
        }

        if (! $row->category?->is_active && ! $isAdminComp) {
            throw new \RuntimeException('That category is not available for this event.');
        }

        if ($isAdminComp || $row->capacity === null || $row->capacity <= 0) {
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
        $tshirtSize = TshirtSize::normalize($input['tshirt_size'] ?? null);

        $customer = Customer::where('email', trim($input['email']))->first();

        if (! $customer) {
            return Customer::create([
                'uuid' => (string) Str::uuid(),
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => trim($input['email']),
                'phone' => $phone,
                'nationality' => $nationality,
                'tshirt_size' => $tshirtSize,
            ]);
        }

        $customer->fill([
            'first_name' => $firstName,
            'last_name' => $lastName,
            'phone' => $phone,
            'nationality' => $nationality,
        ]);

        if ($tshirtSize !== null) {
            $customer->tshirt_size = $tshirtSize;
        }

        $customer->save();

        return $customer;
    }

    protected function bookTicket(Event $event, Customer $customer, array $input): Ticket
    {
        $isAdminComp = ! empty($input['admin_comp']);
        $categoryId = (int) ($input['guest_category_id'] ?? 0);
        $priceRow = null;

        if ($isAdminComp) {
            $basePrice = 0.0;
            $priceRow = $categoryId > 0 ? $event->priceForCategory($categoryId) : null;
        } else {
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
        if ($voucherCode !== '' && ! $isAdminComp) {
            $voucher = $this->voucherService->findUsable(
                $voucherCode,
                $input['email'] ?? null,
                $priceRow?->guest_category_id !== null ? (int) $priceRow->guest_category_id : null,
                $event->id
            );
            $discount = $this->voucherService->calculateDiscount($voucher, $basePrice);
        }

        $price = max(0, round($basePrice - $discount, 2));

        if ($price > 0 && $price < PaymentAmount::minimum()) {
            if ($voucher) {
                $discount = round($basePrice, 2);
            }
            $price = 0.0;
        }

        $fullyCovered = $price <= 0 || $isAdminComp;

        $metadata = [];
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
            'guest_category_id' => $priceRow?->guest_category_id ?? ($categoryId > 0 ? $categoryId : null),
            'price' => $price,
            'discount_amount' => $discount,
            'voucher_id' => $voucher?->id,
            'currency' => 'BDT',
            'status' => $fullyCovered ? 'confirmed' : 'reserved',
            'reserved_until' => $fullyCovered ? null : now()->addMinutes((int) config('event.payment_hold_minutes', 30)),
            'metadata' => $metadata ?: null,
        ];

        if ($voucher) {
            $this->voucherService->redeem($voucher);
        }

        $ticket = $this->registrationService->register($event, $ticketData, $customer);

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

    public function discardPendingPayment(Ticket $ticket): void
    {
        $customerId = $ticket->customer_id;
        $voucherId = $ticket->voucher_id;

        $ticket->delete();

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

    public function customerName(Customer $customer): string
    {
        return $customer->full_name ?: 'Valued Guest';
    }

    public function normalizePhone(?string $phone): ?string
    {
        return PhoneNumber::normalize($phone);
    }
}
