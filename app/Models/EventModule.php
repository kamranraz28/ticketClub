<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class EventModule extends Model
{
    use HasFactory;

    public const CATEGORIES = [
        'ceremony',
        'presentation',
        'technical',
        'panel',
        'workshop',
        'expo',
        'contest',
        'award',
        'networking',
        'operations',
    ];

    public const ACCESS_LEVELS = [
        'open' => 'Open registration',
        'limited' => 'Limited seats',
        'invite_only' => 'Invited only',
        'closed' => 'Not bookable',
    ];

    protected $fillable = [
        'event_id',
        'code',
        'name',
        'slug',
        'category',
        'access',
        'capacity',
        'summary',
        'description',
        'sort_order',
    ];

    protected $appends = ['access_label', 'is_free', 'is_seat_limited'];

    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $module) {
            $module->slug = $module->slug ?: Str::slug($module->name);
        });

        static::updating(function (self $module) {
            // A module renamed without a fresh slug would break its public URL
            // and the ?module= deep links into the schedule grid.
            if ($module->isDirty('name') && blank($module->slug)) {
                $module->slug = Str::slug($module->name);
            }
        });
    }

    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    public function sessions()
    {
        return $this->hasMany(EventSession::class, 'module_id');
    }

    /**
     * Tickets that pay for this module. A ticket bought for every module of
     * the event appears in all of them.
     */
    public function tickets()
    {
        return $this->belongsToMany(Ticket::class, 'ticket_module', 'module_id', 'ticket_id')
            ->withTimestamps();
    }

    /**
     * Guest categories allowed into this module. No rows means open to every
     * category — restriction is opt-in per module.
     */
    public function guestCategories()
    {
        return $this->belongsToMany(GuestCategory::class, 'module_guest_category', 'event_module_id', 'guest_category_id')
            ->withTimestamps();
    }

    public function allowsCategory(?int $categoryId): bool
    {
        if ($this->relationLoaded('guestCategories')) {
            return $this->guestCategories->isEmpty() || $this->guestCategories->contains('id', $categoryId);
        }

        return ! $this->guestCategories()->exists()
            || $this->guestCategories()->where('guest_categories.id', $categoryId)->exists();
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function scopeBookable($query)
    {
        return $query->whereIn('access', ['open', 'limited', 'invite_only']);
    }

    /**
     * Sessions with their seat counters pre-joined, for the admin tables and
     * any module list that shows live availability.
     *
     * The seats are a per-session figure with a three-level fallback (session →
     * module → hall), so it is resolved in PHP from the loaded rows rather than
     * pushed into a correlated subquery that would have to repeat that chain.
     * The module and venue relations come along for the same reason: the
     * fallback reads them, so leaving them lazy turns a 90-room fest into 180
     * extra queries on this page alone.
     */
    public function scopeWithSessionStats($query)
    {
        return $query->with(['sessions' => fn ($q) => $q->withSeatCounts()->chronological()->with('module', 'venue')]);
    }

    /**
     * Seats already taken across this module's bookable rooms.
     */
    public function seatsTaken(): int
    {
        if ($this->relationLoaded('sessions')) {
            return (int) $this->sessions->filter->isBookable()->sum(fn ($s) => $s->seatsTaken());
        }

        return (int) $this->sessions()
            ->bookable()
            ->withCount(['tickets as seats' => fn ($q) => $q->whereIn('status', ['confirmed', 'reserved'])])
            ->get()
            ->sum('seats');
    }

    public function isBookable(): bool
    {
        return $this->access !== 'closed';
    }

    public function accessLabel(): string
    {
        return self::ACCESS_LEVELS[$this->access] ?? ucfirst((string) $this->access);
    }

    public function isFree(): bool
    {
        return false;
    }

    /**
     * A module with no capacity is open-ended, the same as an event or a hall
     * that publishes no seat number.
     */
    public function isSeatLimited(): bool
    {
        return $this->capacity !== null && $this->capacity > 0;
    }

    public function availableSpots(): ?int
    {
        if (! $this->isSeatLimited()) {
            return null;
        }

        return max(0, $this->capacity - $this->seatsTaken());
    }

    public function isFull(): bool
    {
        $left = $this->availableSpots();

        return $left !== null && $left === 0;
    }

    public function getAccessLabelAttribute(): string
    {
        return $this->accessLabel();
    }

    public function getIsFreeAttribute(): bool
    {
        return $this->isFree();
    }

    public function getIsSeatLimitedAttribute(): bool
    {
        return $this->isSeatLimited();
    }
}
