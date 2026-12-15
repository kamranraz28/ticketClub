<?php

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Event extends Model
{
    use HasFactory, HasUuid, SoftDeletes;

    protected $fillable = [
        'uuid',
        'title',
        'slug',
        'description',
        'event_type',
        'venue_name',
        'venue_address',
        'venue_lat',
        'venue_lng',
        'max_capacity',
        'start_date',
        'end_date',
        'registration_deadline',
        'banner_image',
        'ticket_template_path',
        'qr_x',
        'qr_y',
        'qr_size',
        'status',
        'metadata',
        'created_by',
    ];

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    protected function casts(): array
    {
        return [
            'venue_lat' => 'decimal:7',
            'venue_lng' => 'decimal:7',
            'max_capacity' => 'integer',
            'start_date' => 'datetime',
            'end_date' => 'datetime',
            'registration_deadline' => 'datetime',
            'qr_x' => 'decimal:2',
            'qr_y' => 'decimal:2',
            'qr_size' => 'decimal:2',
            'metadata' => 'json',
        ];
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function tickets()
    {
        return $this->hasMany(Ticket::class);
    }

    public function scanners()
    {
        return $this->belongsToMany(User::class, 'event_scanner')->withTimestamps();
    }

    public function checkIns()
    {
        return $this->hasMany(CheckIn::class);
    }

    public function gallery()
    {
        return $this->hasMany(EventGallery::class)->orderBy('order');
    }

    public function vouchers()
    {
        return $this->hasMany(Voucher::class);
    }

    public function addOns()
    {
        return $this->hasMany(AddOn::class);
    }

    /**
     * Per-event price list: what this event charges each ticket category.
     */
    public function categoryPrices()
    {
        return $this->hasMany(EventGuestCategory::class);
    }

    public function guestCategories()
    {
        return $this->belongsToMany(GuestCategory::class, 'event_guest_category')
            ->withPivot(['price', 'capacity', 'benefits'])
            ->withTimestamps();
    }

    public function priceForCategory(int|string $categoryId): ?EventGuestCategory
    {
        if ($this->relationLoaded('categoryPrices')) {
            return $this->categoryPrices->firstWhere('guest_category_id', (int) $categoryId);
        }

        return $this->categoryPrices()->where('guest_category_id', $categoryId)->first();
    }

    public function scopeAccessibleTo($query, User $user)
    {
        if ($user->isSuperAdmin()) {
            return $query;
        }

        return $query->whereIn('id', $user->accessibleEventIds());
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    public function scopeUpcoming($query)
    {
        return $query->where('start_date', '>', now())
            ->whereIn('status', ['published', 'draft']);
    }

    public function scopePast($query)
    {
        return $query->where('end_date', '<', now());
    }

    public function scopeByType($query, string $type)
    {
        return $query->where('event_type', $type);
    }

    public function scopeByStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    public function scopeByDateRange($query, string $from, ?string $to = null)
    {
        $query->where('start_date', '>=', $from);

        if ($to) {
            $query->where('start_date', '<=', $to);
        }

        return $query;
    }

    public function scopeSearch($query, string $term)
    {
        return $query->where(function ($q) use ($term) {
            $q->where('title', 'like', "%{$term}%")
                ->orWhere('description', 'like', "%{$term}%")
                ->orWhere('venue_name', 'like', "%{$term}%")
                ->orWhere('venue_address', 'like', "%{$term}%");
        });
    }

    public function confirmedCount(): int
    {
        return $this->tickets()->whereIn('status', ['confirmed', 'reserved', 'redeemed'])->count();
    }

    public function isFull(): bool
    {
        return $this->max_capacity !== null && $this->confirmedCount() >= $this->max_capacity;
    }

    public function availableSpots(): ?int
    {
        if ($this->max_capacity === null) {
            return null;
        }

        return max(0, $this->max_capacity - $this->confirmedCount());
    }

    public function currentPrice(): float
    {
        return 0.0;
    }

    public function isBookingOpen(): bool
    {
        return $this->registration_deadline === null || now()->lte($this->registration_deadline);
    }

    public function getCurrentPriceAttribute(): float
    {
        return 0.0;
    }

    public function isUpcoming(): bool
    {
        return $this->start_date !== null && $this->start_date->isFuture();
    }

    public function isOngoing(): bool
    {
        return $this->start_date !== null && $this->end_date !== null
            && $this->start_date->isPast() && $this->end_date->isFuture();
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    public function canBePublished(): bool
    {
        return $this->status === 'draft'
            && $this->start_date !== null
            && $this->start_date->isFuture()
            && ! empty($this->title);
    }

    public function canBeCancelled(): bool
    {
        return in_array($this->status, ['draft', 'published'])
            && $this->start_date !== null
            && $this->start_date->isFuture();
    }
}
