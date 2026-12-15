<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class EventGuestCategory extends Model
{
    protected $table = 'event_guest_category';

    protected $fillable = [
        'event_id',
        'guest_category_id',
        'price',
        'capacity',
        'benefits',
    ];

    protected $appends = [
        'current_price',
        'seats_taken',
        'remaining_seats',
        'is_full',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'capacity' => 'integer',
            'benefits' => 'array',
        ];
    }

    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    public function category()
    {
        return $this->belongsTo(GuestCategory::class, 'guest_category_id');
    }

    public function currentPrice(): float
    {
        return (float) ($this->price ?? 0);
    }

    /**
     * Seats held by this category for its event. Reserved tickets count so a
     * checkout in progress cannot oversell the last seat.
     */
    public function seatsTaken(): int
    {
        if (! $this->event_id || ! $this->guest_category_id) {
            return 0;
        }

        return (int) Ticket::where('event_id', $this->event_id)
            ->where('guest_category_id', $this->guest_category_id)
            ->whereIn('status', ['confirmed', 'reserved', 'redeemed'])
            ->count();
    }

    /**
     * Null means uncapped. A cap of 0 is treated as uncapped too, so an empty
     * admin field never accidentally closes a category.
     */
    public function remainingSeats(): ?int
    {
        if ($this->capacity === null || $this->capacity <= 0) {
            return null;
        }

        return max(0, $this->capacity - $this->seatsTaken());
    }

    public function isFull(): bool
    {
        $remaining = $this->remainingSeats();

        return $remaining !== null && $remaining === 0;
    }

    /**
     * Read one display benefit from the JSON matrix.
     */
    public function benefit(string $key, mixed $default = null): mixed
    {
        return data_get($this->benefits ?? [], $key, $default);
    }

    public function includesVipDinner(): bool
    {
        return (bool) $this->benefit('vip_dinner', false);
    }

    public function programAccess(): string
    {
        return (string) $this->benefit('program_access', 'all');
    }

    public function getCurrentPriceAttribute(): float
    {
        return $this->currentPrice();
    }

    public function getSeatsTakenAttribute(): int
    {
        return $this->seatsTaken();
    }

    public function getRemainingSeatsAttribute(): ?int
    {
        return $this->remainingSeats();
    }

    public function getIsFullAttribute(): bool
    {
        return $this->isFull();
    }
}
