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
        'venue_id',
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

    protected $appends = [];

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

    public function sessions()
    {
        return $this->hasMany(EventSession::class);
    }

    public function modules()
    {
        return $this->hasMany(EventModule::class)->ordered();
    }

    /**
     * The programme with everything the admin editors need in one payload:
     * module strands, their sessions, and the hall each room runs in.
     */
    public function programme()
    {
        return $this->loadMissing([
            'modules',
            'sessions' => fn ($q) => $q
                ->with(['module:id,event_id,code,name,slug,category,access,capacity', 'venue:id,name,slug,short_name,capacity'])
                ->withSeatCounts()
                ->chronological(),
        ]);
    }

    /**
     * Headline counts for the event overview, so the admin can tell at a glance
     * whether a programme is bookable yet.
     */
    public function programmeStats(): array
    {
        // Every figure below reads a session's module (access + cap), its hall
        // and its ticket count, so all three are eager loaded here. Without
        // this a 90-room fest costs ~180 extra queries on the overview.
        $sessions = $this->relationLoaded('sessions')
            ? $this->sessions
            : $this->sessions()->withSeatCounts()->with('module', 'venue')->get();

        $bookable = $sessions->filter->isBookable();

        return [
            'modules' => $this->modules()->count(),
            'sessions' => $sessions->count(),
            'bookable_sessions' => $bookable->count(),
            'closed_sessions' => $sessions->count() - $bookable->count(),
            'rooms' => $sessions->pluck('venue_id')->filter()->unique()->count(),
            'seats' => (int) $bookable->sum(fn ($s) => $s->effectiveCapacity()),
            'seats_taken' => (int) $bookable->sum(fn ($s) => $s->seatsTaken()),
        ];
    }

    /**
     * The main hall, when the event is tied to a room record. venue_name stays
     * authoritative for the public header, so this is for reporting and for
     * cross-linking rather than for display.
     */
    public function primaryVenue()
    {
        return $this->belongsTo(Venue::class, 'venue_id');
    }

    /**
     * Halls used by this event, in programme order.
     *
     * Counted through the sessions rather than the pivot's distinct(), because
     * a belongsToMany count() over event_sessions reports one row per session
     * — 85 for an 11-hall fest — not the number of distinct rooms.
     */
    public function venues()
    {
        return $this->belongsToMany(Venue::class, 'event_sessions', 'event_id', 'venue_id')
            ->distinct()
            // Qualified: event_sessions carries its own sort_order, so a bare
            // one is ambiguous the moment the pivot joins in.
            ->orderBy('venues.sort_order');
    }

    /**
     * The fest days themselves, as Y-m-d.
     *
     * Pre-event activity (online contests, divisional rounds) also hangs off the
     * event but falls outside the venue days, so it is deliberately excluded
     * here and surfaced separately via preEventSessions().
     */
    public function scheduleDays(): array
    {
        // The admin lets a draft be saved before its dates are set, so the
        // schedule page must survive a half-filled event rather than fatal.
        if (! $this->start_date) {
            return [];
        }

        $days = $this->sessions()
            ->whereBetween('session_date', [$this->start_date->toDateString(), $this->end_date->toDateString()])
            ->distinct()
            ->orderBy('session_date')
            ->pluck('session_date')
            ->map(fn ($d) => \Illuminate\Support\Carbon::parse($d)->toDateString())
            ->all();

        return $days ?: [$this->start_date->toDateString()];
    }

    /**
     * Activity attached to the event but held away from the venue.
     */
    public function preEventSessions()
    {
        if (! $this->start_date || ! $this->end_date) {
            return $this->sessions()->get();
        }

        return $this->sessions()
            // Anything held away from the venue, which in practice means a
            // session with no hall. The date window is deliberately not used as
            // the test: a pre-event activity that overlaps the fest dates (the
            // Olympiad divisional rounds are run at partner universities) would
            // otherwise fall through to the venue grid and appear twice.
            ->whereNull('venue_id')
            ->where(fn ($q) => $q->whereNull('session_date')
                ->orWhereDate('session_date', '<', $this->start_date->toDateString())
                ->orWhereDate('session_date', '>', $this->end_date->toDateString()))
            ->chronological()
            ->get();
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

    /**
     * Per-event price list: what this event charges each guest category.
     * Price lives ONLY here — events, modules, rooms and schedules carry
     * no price of their own.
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

    /**
     * Taken seats: a reserved checkout still holds its seat and a redeemed
     * ticket keeps the seat it was sold.
     */
    public function confirmedCount(): int
    {
        return $this->tickets()->whereIn('status', ['confirmed', 'reserved', 'redeemed'])->count();
    }

    public function isFull(): bool
    {
        // A null capacity means the event is uncapped, never "zero seats".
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
        return $this->start_date->isFuture();
    }

    public function isOngoing(): bool
    {
        return $this->start_date->isPast() && $this->end_date->isFuture();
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
            && $this->start_date->isFuture()
            && !empty($this->title);
    }

    public function canBeCancelled(): bool
    {
        return in_array($this->status, ['draft', 'published']) && $this->start_date->isFuture();
    }
}
