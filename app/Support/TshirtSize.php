<?php

namespace App\Support;

/**
 * Rules for t-shirt size capture at registration.
 *
 * Sizes are always open for selection; the submitted value is normalised
 * against the configured size list.
 */
class TshirtSize
{
    /** @return array<int, string> */
    public static function options(): array
    {
        return array_values(config('event.tshirt_sizes', ['XS', 'S', 'M', 'L', 'XL', 'XXL', 'XXXL']));
    }

    /**
     * Normalise and vet a posted size. Returns null when it is missing or
     * unknown.
     */
    public static function normalize(mixed $value): ?string
    {
        $size = strtoupper(trim((string) $value));

        return in_array($size, static::options(), true) ? $size : null;
    }
}
