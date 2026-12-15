<?php

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Voucher extends Model
{
    use HasFactory, HasUuid;

    protected $fillable = [
        'uuid',
        'event_id',
        'code',
        'description',
        'discount_percent',
        'max_uses',
        'used_count',
        'starts_at',
        'expires_at',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'discount_percent' => 'decimal:2',
            'max_uses' => 'integer',
            'used_count' => 'integer',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    public function tickets()
    {
        return $this->hasMany(Ticket::class);
    }

    /**
     * Emails allowed to use this voucher. No rows = open voucher, anyone
     * may use it — restriction is opt-in per voucher.
     */
    public function emails()
    {
        return $this->hasMany(VoucherEmail::class);
    }

    /**
     * Guest categories this voucher is limited to. No rows = open voucher,
     * any category can redeem it.
     */
    public function guestCategories()
    {
        return $this->belongsToMany(GuestCategory::class, 'voucher_guest_category')
            ->withTimestamps();
    }

    public function isCategoryRestricted(): bool
    {
        if ($this->relationLoaded('guestCategories')) {
            return $this->guestCategories->isNotEmpty();
        }

        return $this->guestCategories()->exists();
    }

    public function allowsCategory(?int $categoryId): bool
    {
        if (! $this->isCategoryRestricted()) {
            return true;
        }

        if (! $categoryId) {
            return false;
        }

        if ($this->relationLoaded('guestCategories')) {
            return $this->guestCategories->contains('id', $categoryId);
        }

        return $this->guestCategories()->whereKey($categoryId)->exists();
    }

    public function isEmailRestricted(): bool
    {
        if ($this->relationLoaded('emails')) {
            return $this->emails->isNotEmpty();
        }

        return $this->emails()->exists();
    }

    public function allowsEmail(?string $email): bool
    {
        if (! $this->isEmailRestricted()) {
            return true;
        }

        $email = strtolower(trim((string) $email));

        if ($email === '') {
            return false;
        }

        if ($this->relationLoaded('emails')) {
            return $this->emails->contains(fn (VoucherEmail $e) => strtolower($e->email) === $email);
        }

        return $this->emails()->whereRaw('LOWER(email) = ?', [$email])->exists();
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function remainingUses(): int
    {
        return max(0, $this->max_uses - $this->used_count);
    }

    public function isExhausted(): bool
    {
        return $this->used_count >= $this->max_uses;
    }

    public function hasStarted(): bool
    {
        return $this->starts_at === null || now()->gte($this->starts_at);
    }

    public function hasExpired(): bool
    {
        return $this->expires_at !== null && now()->gt($this->expires_at);
    }

    public function isUsable(): bool
    {
        return $this->is_active && !$this->isExhausted() && $this->hasStarted() && !$this->hasExpired();
    }

    public function getStatusAttribute(): string
    {
        if (!$this->is_active) {
            return 'inactive';
        }
        if ($this->hasExpired()) {
            return 'expired';
        }
        if (!$this->hasStarted()) {
            return 'scheduled';
        }
        if ($this->isExhausted()) {
            return 'used_up';
        }

        return 'active';
    }
}
