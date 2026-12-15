<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Venue extends Model
{
    protected $fillable = [
        'name',
        'slug',
        'short_name',
        'capacity',
        'seating_style',
        'primary_allocation',
        'operational_use',
        'zones',
        'sort_order',
    ];

    protected $appends = ['has_published_capacity', 'display_name'];

    protected function casts(): array
    {
        return [
            'capacity' => 'integer',
            'zones' => 'array',
            'sort_order' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function sessions()
    {
        return $this->hasMany(EventSession::class, 'venue_id');
    }

    /**
     * Every event that runs a room here, for the admin "in use by" column.
     */
    public function events()
    {
        return $this->belongsToMany(Event::class, 'event_sessions', 'venue_id', 'event_id')->distinct();
    }

    /** Exhibition floors have no published seat number. */
    public function hasPublishedCapacity(): bool
    {
        return $this->capacity !== null && $this->capacity > 0;
    }

    public function displayName(): string
    {
        return $this->short_name ?: $this->name;
    }

    /**
     * Deleting a hall that is running sessions would silently blank the room on
     * every published programme, so the admin blocks on this instead.
     */
    public function isInUse(): bool
    {
        return $this->sessions()->exists();
    }

    public function getHasPublishedCapacityAttribute(): bool
    {
        return $this->hasPublishedCapacity();
    }

    public function getDisplayNameAttribute(): string
    {
        return $this->displayName();
    }
}
