<?php

namespace App\Services;

use App\Models\Voucher;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class VoucherService
{
    public function paginate(array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Voucher::query()->with('event:id,title,uuid')->withCount('emails')->with('guestCategories:id,name')->latest();

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        if (!empty($filters['event_id'])) {
            $query->where('event_id', (int) $filters['event_id']);
        }

        if (array_key_exists('event_ids', $filters) && $filters['event_ids'] !== null) {
            $query->whereIn('event_id', $filters['event_ids']);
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
     * Resolve a voucher code to a usable voucher for an event or throw.
     */
    public function findUsable(string $code, ?string $email = null, ?int $categoryId = null, ?int $eventId = null): Voucher
    {
        $voucher = Voucher::where('code', $this->normalizeCode($code))->first();

        if (! $voucher) {
            throw new \RuntimeException('Invalid voucher code.');
        }

        if ($eventId !== null && $voucher->event_id !== null && (int) $voucher->event_id !== (int) $eventId) {
            throw new \RuntimeException('This voucher is not valid for this event.');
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

    public function getStats(?int $eventId = null, ?array $eventIds = null): array
    {
        $query = fn () => Voucher::query()
            ->when($eventId, fn ($q) => $q->where('event_id', $eventId))
            ->when($eventIds !== null, fn ($q) => $q->whereIn('event_id', $eventIds));

        return [
            'total' => $query()->count(),
            'active' => $query()->where('is_active', true)->whereColumn('used_count', '<', 'max_uses')->count(),
            'inactive' => $query()->where('is_active', false)->count(),
            'used_up' => $query()->whereColumn('used_count', '>=', 'max_uses')->count(),
            'redemptions' => (int) $query()->sum('used_count'),
        ];
    }

    protected function normalizeCode(string $code): string
    {
        return strtoupper(trim($code));
    }
}
