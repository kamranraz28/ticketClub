<?php

namespace App\Services;

use App\Models\Voucher;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;

class VoucherService
{
    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Voucher::query()->withCount('emails')->with('guestCategories:id,name')->latest();

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['status'])) {
            match ($filters['status']) {
                'active' => $query->where('is_active', true)->whereColumn('used_count', '<', 'max_uses'),
                'inactive' => $query->where('is_active', false),
                'used_up' => $query->whereColumn('used_count', '>=', 'max_uses'),
                'expired' => $query->whereNotNull('expires_at')->where('expires_at', '<', now()),
                default => null,
            };
        }

        return $query->paginate($perPage)->withQueryString();
    }

    public function create(array $data): Voucher
    {
        $data['code'] = $this->normalizeCode($data['code']);
        $data['created_by'] = auth()->id();

        $voucher = Voucher::create(collect($data)->except(['emails', 'category_ids'])->all());
        $this->syncEmails($voucher, $data['emails'] ?? null);
        $this->syncCategories($voucher, $data['category_ids'] ?? null);

        return $voucher;
    }

    public function update(Voucher $voucher, array $data): Voucher
    {
        if (isset($data['code'])) {
            $data['code'] = $this->normalizeCode($data['code']);
        }

        if (array_key_exists('emails', $data)) {
            $this->syncEmails($voucher, $data['emails']);
            unset($data['emails']);
        }

        if (array_key_exists('category_ids', $data)) {
            $this->syncCategories($voucher, $data['category_ids']);
            unset($data['category_ids']);
        }

        $voucher->update($data);

        return $voucher;
    }

    /**
     * Replace the eligible-email list. Null means "don't touch" (forms
     * that don't send the field); an empty array reopens the voucher.
     */
    public function syncEmails(Voucher $voucher, ?array $emails): void
    {
        if ($emails === null) {
            return;
        }

        $clean = collect($emails)
            ->map(fn ($e) => strtolower(trim((string) $e)))
            ->filter(fn ($e) => $e !== '' && filter_var($e, FILTER_VALIDATE_EMAIL))
            ->unique()
            ->values();

        $voucher->emails()->delete();
        foreach ($clean as $email) {
            $voucher->emails()->create(['email' => $email]);
        }
    }

    /**
     * Replace the eligible-category list. Null means "don't touch" (forms
     * that don't send the field); an empty array reopens the voucher.
     */
    public function syncCategories(Voucher $voucher, ?array $categoryIds): void
    {
        if ($categoryIds === null) {
            return;
        }

        $clean = collect($categoryIds)
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        $voucher->guestCategories()->sync($clean);
    }

    /**
     * Resolve a voucher code to a usable voucher or throw.
     *
     * A voucher with an email list admits only those addresses; one with a
     * category list admits only those guest categories. No rows = open.
     */
    public function findUsable(string $code, ?string $email = null, ?int $categoryId = null): Voucher
    {
        $voucher = Voucher::where('code', $this->normalizeCode($code))->first();

        if (! $voucher) {
            throw new \RuntimeException('Invalid voucher code.');
        }

        if (! $voucher->is_active) {
            throw new \RuntimeException('This voucher is no longer active.');
        }

        if (! $voucher->hasStarted()) {
            throw new \RuntimeException('This voucher is not active yet.');
        }

        if ($voucher->hasExpired()) {
            throw new \RuntimeException('This voucher has expired.');
        }

        if ($voucher->isExhausted()) {
            throw new \RuntimeException('This voucher has reached its usage limit.');
        }

        if (! $voucher->allowsEmail($email)) {
            throw new \RuntimeException('This voucher is not valid for this email address.');
        }

        if ($voucher->isCategoryRestricted()) {
            if (! $categoryId) {
                throw new \RuntimeException('Select your guest category before using this voucher.');
            }

            if (! $voucher->allowsCategory((int) $categoryId)) {
                throw new \RuntimeException('This voucher is not valid for this guest category.');
            }
        }

        return $voucher;
    }

    public function calculateDiscount(Voucher $voucher, float $price): float
    {
        return round($price * ((float) $voucher->discount_percent) / 100, 2);
    }

    /**
     * Atomically claim one use of the voucher, failing if the cap is reached.
     */
    public function redeem(Voucher $voucher): void
    {
        $affected = Voucher::where('id', $voucher->id)
            ->where('is_active', true)
            ->whereColumn('used_count', '<', 'max_uses')
            ->increment('used_count');

        if ($affected === 0) {
            throw new \RuntimeException('This voucher has reached its usage limit.');
        }
    }

    public function getStats(): array
    {
        return [
            'total' => Voucher::count(),
            'active' => Voucher::where('is_active', true)->whereColumn('used_count', '<', 'max_uses')->count(),
            'inactive' => Voucher::where('is_active', false)->count(),
            'used_up' => Voucher::whereColumn('used_count', '>=', 'max_uses')->count(),
            'redemptions' => (int) Voucher::sum('used_count'),
        ];
    }

    protected function normalizeCode(string $code): string
    {
        return strtoupper(trim($code));
    }
}
