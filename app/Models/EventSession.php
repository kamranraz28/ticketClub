<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class EventSession extends Model
{
    use HasFactory;

    public const SLOTS = [
        'morning' => 'Morning',
        'afternoon' => 'Afternoon',
        'evening' => 'Evening',
        'allday' => 'All day',
    ];

    protected $fillable = [
        'event_id',
        'module_id',
        'title',
        'start_time',
        'end_time',
        'location',
        'venue_id',
        'hall',
        'hall_capacity',
        'capacity',
        'session_date',
        'slot',
        'access',
        'is_live',
        'live_started_at',
        'description',
        'sort_order',
    ];

    protected $appends = [
        'seats_taken',
        'seats_left',
        'effective_capacity',
        'is_full',
        'slot_label',
        'access_label',
        'effective_access',
    ];

    protected function casts(): array
    {
        return [
            'start_time' => 'datetime',
            'end_time' => 'datetime',
            'session_date' => 'date',
            'capacity' => 'integer',
            'hall_capacity' => 'integer',
            'sort_order' => 'integer',
            'is_live' => 'boolean',
            'live_started_at' => 'datetime',
        ];
    }

    public function scopeByLocation($query, string $location)
    {
        return $query->where('location', $location);
    }

    public function scopeForDay($query, $date)
    {
        return $query->whereDate('session_date', $date);
    }

    public function scopeChronological($query)
    {
        return $query->orderByRaw('COALESCE(start_time, created_at) asc')->orderBy('sort_order');
    }

    /**
     * Sessions the admin flipped live for the homepage "Now Showing" strip.
     */
    public function scopeLive($query)
    {
        return $query->where('is_live', true);
    }

    /**
     * Only sessions an attendee can actually be admitted to.
     *
     * A NULL `access` means "whatever my module says", so it is bookable as long
     * as the module is — the module is resolved in the subquery rather than by
     * loading every relation.
     */
    public function scopeBookable($query)
    {
        // Every side is qualified. event_sessions and event_modules each carry an
        // `access` column, and a bare one binds to the innermost table in scope —
        // which is quietly wrong rather than an error once this runs as a
        // withCount subquery over the halls list.
        $open = ['open', 'limited', 'invite_only'];
        $session = $this->qualifyColumn('access');
        $module_id = $this->qualifyColumn('module_id');

        return $query->where(function (Builder $q) use ($open, $session, $module_id) {
            $q->whereIn($session, $open)
                ->orWhere(function (Builder $inheriting) use ($open, $session, $module_id) {
                    $inheriting->whereNull($session)
                        ->where(function (Builder $inner) use ($open, $session, $module_id) {
                            $inner->whereNull($module_id)
                                ->orWhereHas(
                                    'module',
                                    fn (Builder $m) => $m->whereIn($m->qualifyColumn('access'), $open)
                                );
                        });
                });
        });
    }

    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    public function module()
    {
        return $this->belongsTo(EventModule::class, 'module_id');
    }

    public function venue()
    {
        return $this->belongsTo(Venue::class, 'venue_id');
    }

    public function tickets()
    {
        return $this->hasMany(Ticket::class);
    }

    /**
     * The access this slot is actually sold under.
     *
     * A session may override its module, otherwise it follows it, and an
     * orphan session (no module) falls back to open.
     */
    public function effectiveAccess(): string
    {
        if ($this->access !== null) {
            return $this->access;
        }

        return $this->module?->access ?? 'open';
    }

    /**
     * Schedules carry no price. The ticket price comes from the guest
     * category selected at registration.
     */
    public function effectivePrice(): ?float
    {
        return null;
    }

    /**
     * The room's real seating limit, resolved down a four-step chain:
     * this slot's manual override → the module's cap → the hall's override →
     * the hall's published capacity.
     *
     * 0 means "no published limit" (an exhibition floor, a closed ops room),
     * which callers render as "no seat limit" rather than "zero seats".
     */
    public function effectiveCapacity(): int
    {
        return (int) (
            $this->capacity
            ?: $this->module?->capacity
            ?: $this->hall_capacity
            ?: $this->venue?->capacity
            ?: 0
        );
    }

    /**
     * Seats already taken, preferring an eager-loaded count over a fresh query.
     */
    public function seatsTaken(): int
    {
        if (array_key_exists('seats_taken', $this->attributes)) {
            return (int) $this->attributes['seats_taken'];
        }

        if (array_key_exists('tickets', $this->relations)) {
            return $this->tickets->count();
        }

        return (int) $this->tickets()->whereIn('status', ['confirmed', 'reserved'])->count();
    }

    public function seatsLeft(): ?int
    {
        $capacity = $this->effectiveCapacity();

        // No published limit (exhibition floors, closed ops rooms) never fills.
        if ($capacity <= 0) {
            return null;
        }

        return max(0, $capacity - $this->seatsTaken());
    }

    public function isFull(): bool
    {
        $capacity = $this->effectiveCapacity();

        if ($capacity <= 0) {
            return false;
        }

        return $this->seatsTaken() >= $capacity;
    }

    /**
     * Closed rooms and invite-only sessions are not sold on the public site.
     */
    public function isBookable(): bool
    {
        return $this->effectiveAccess() !== 'closed';
    }

    public function overlapsWith(self $other): bool
    {
        if (! $this->start_time || ! $other->start_time) {
            return false;
        }

        return $this->start_time < $other->end_time && $other->start_time < $this->end_time;
    }

    public function roomLabel(): string
    {
        return $this->hall ?: $this->location ?: $this->venue?->displayName() ?: 'To be announced';
    }

    public function getSeatsTakenAttribute(): int
    {
        return $this->seatsTaken();
    }

    public function getEffectiveCapacityAttribute(): int
    {
        return $this->effectiveCapacity();
    }

    public function getSeatsLeftAttribute(): ?int
    {
        return $this->seatsLeft();
    }

    public function getIsFullAttribute(): bool
    {
        return $this->isFull();
    }

    public function getSlotLabelAttribute(): string
    {
        return self::SLOTS[$this->slot] ?? '';
    }

    public function getAccessLabelAttribute(): string
    {
        return EventModule::ACCESS_LEVELS[$this->effectiveAccess()] ?? ucfirst($this->effectiveAccess());
    }

    public function getEffectiveAccessAttribute(): string
    {
        return $this->effectiveAccess();
    }

    public function getEffectivePriceAttribute(): ?float
    {
        return null;
    }

    /**
     * Price inheritance no longer exists — schedules carry no price.
     */
    public function getInheritsModuleAttribute(): bool
    {
        return false;
    }

    /**
     * Attach the computed seat counters in one query instead of N+1 lookups.
     */
    public function scopeWithSeatCounts($query)
    {
        return $query->withCount([
            'tickets as seats_taken' => fn (Builder $q) => $q->whereIn('status', ['confirmed', 'reserved']),
        ]);
    }
}
