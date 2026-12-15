<?php

namespace App\Support;

/**
 * Payment-gateway amount rules.
 *
 * SSLCommerz cannot collect an amount below its minimum (10 BDT). A sub-minimum
 * remainder — e.g. a 99% voucher on a BDT 500 pass leaving BDT 5 — is rounded
 * to zero so the pass becomes free instead of failing at the gateway.
 */
final class PaymentAmount
{
    public static function minimum(): float
    {
        return (float) config('event.payment_minimum_amount', 10);
    }

    /**
     * Resolve the amount actually charged after a discount.
     *
     * @return array{price: float, discount: float}
     */
    public static function payable(float $base, float $discount): array
    {
        $raw = max(0.0, round($base - $discount, 2));

        if ($raw > 0 && $raw < self::minimum()) {
            return [
                'price' => 0.0,
                'discount' => round($base, 2),
            ];
        }

        return [
            'price' => $raw,
            'discount' => round($discount, 2),
        ];
    }
}
