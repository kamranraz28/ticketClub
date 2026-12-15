<?php

namespace App\Services;

use App\Models\Venue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * The shared hall / room reference list.
 *
 * Venues are global reference data — one BCFCC room list serves every event —
 * so the only genuinely dangerous operation is removing a hall that running
 * sessions point at, since event_sessions.venue_id nulls out on delete and the
 * room would silently vanish from published programmes.
 */
class VenueService
{
    public function findOrFail(string|Venue $venue): Venue
    {
        if ($venue instanceof Venue) {
            return $venue;
        }

        return Venue::where('slug', $venue)->firstOrFail();
    }

    public function create(array $data): Venue
    {
        $data['slug'] = $this->uniqueSlug($data['slug'] ?? null ?: $data['name']);
        $data['sort_order'] ??= (int) (Venue::max('sort_order') ?? -1) + 1;

        return Venue::create($data);
    }

    public function update(Venue $venue, array $data): Venue
    {
        // A shortened published capacity is the other way a live programme gets
        // quietly wrong, so it is checked the same way a session's is.
        $this->assertCapacityCoversBookings($venue, $data['capacity'] ?? null);

        if (blank($data['slug'] ?? null)) {
            // A blank slug field means "leave the URL alone", not "clear it" —
            // the column is NOT NULL and every published programme links to it.
            unset($data['slug']);
        }

        $venue->fill($data);
        $venue->save();

        return $venue->refresh();
    }

    public function delete(Venue $venue): void
    {
        $using = $venue->sessions()->count();

        if ($using > 0) {
            $events = $venue->events()->pluck('title')->filter()->unique()->take(3)->implode(', ');

            throw new RuntimeException(sprintf(
                '%s is used by %d scheduled room(s)%s. Move those rooms to another hall first.',
                $venue->displayName(),
                $using,
                $events !== '' ? " ({$events})" : ''
            ));
        }

        $venue->delete();
    }

    public function reorder(array $order): void
    {
        $position = 0;

        foreach ($order as $slug) {
            Venue::where('slug', $slug)->update(['sort_order' => $position++]);
        }

        Venue::whereNotIn('slug', $order)->update(['sort_order' => $position]);
    }

    protected function assertCapacityCoversBookings(Venue $venue, mixed $capacity): void
    {
        if (blank($capacity)) {
            return;
        }

        // One ticket is one seat in this schema, so this counts ticket rows. A
        // closed room's tickets are included: closing a room stops sales, it
        // does not free the seats it already gave away.
        $booked = (int) DB::table('event_sessions')
            ->join('tickets', 'tickets.event_session_id', '=', 'event_sessions.id')
            ->where('event_sessions.venue_id', $venue->id)
            ->whereIn('tickets.status', ['confirmed', 'reserved'])
            ->count();

        if ($booked > (int) $capacity) {
            throw new RuntimeException(
                "Rooms in {$venue->displayName()} already hold {$booked} ticket(s). " .
                "Set the capacity to at least {$booked}."
            );
        }
    }

    protected function uniqueSlug(?string $candidate, ?int $ignoreId = null): string
    {
        $base = Str::slug($candidate ?: 'venue') ?: 'venue';
        $slug = $base;
        $suffix = 2;

        while (Venue::where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->exists()) {
            $slug = $base . '-' . $suffix++;
        }

        return $slug;
    }
}
