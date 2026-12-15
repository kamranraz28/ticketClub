<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventModule;
use App\Models\EventSession;
use App\Models\Venue;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Scheduled room management.
 *
 * A session is one bookable slot in one hall. The two things that can silently
 * corrupt the published programme are a room double-booked against itself and a
 * room's capacity being lowered under tickets that already exist, so both are
 * refused here rather than left for the admin to discover on the public page.
 */
class EventSessionService
{
    public function findOrFail(Event $event, int|string $session): EventSession
    {
        return $event->sessions()->whereKey($session)->firstOrFail();
    }

    public function create(Event $event, array $data): EventSession
    {
        return DB::transaction(function () use ($event, $data) {
            $this->assertRoomIsFree($event, $data);

            $this->assertCapacityCoversSales($data);

            return $event->sessions()->create($data);
        });
    }

    public function update(EventSession $session, array $data): EventSession
    {
        return DB::transaction(function () use ($session, $data) {
            $this->assertRoomIsFree($session->event, $data + ['id' => $session->id], $session->id);

            $this->assertCapacityCoversSales($data + ['id' => $session->id]);

            $session->fill($data);
            $session->save();

            return $session->refresh();
        });
    }

    /**
     * Remove a room. Sessions with live tickets are refused: deleting the row
     * would cascade the registrations away, and the admin is better served by
     * closing the room (access = closed), which keeps them visible on the venue
     * plan as "not bookable".
     */
    public function delete(EventSession $session): void
    {
        DB::transaction(function () use ($session) {
            $live = $session->tickets()->whereIn('status', ['confirmed', 'reserved'])->count();

            if ($live > 0) {
                throw new RuntimeException(
                    "{$session->roomLabel()} has {$live} live ticket(s). " .
                    'Set it to "Not bookable" instead of deleting it.'
                );
            }

            $session->delete();
        });
    }

    public function reorder(Event $event, array $order): void
    {
        DB::transaction(function () use ($event, $order) {
            $position = 0;

            foreach ($order as $sessionId) {
                EventSession::where('event_id', $event->id)
                    ->whereKey($sessionId)
                    ->update(['sort_order' => $position++]);
            }

            $event->sessions()->whereNotIn('id', $order)->update(['sort_order' => $position++]);
        });
    }

    /**
     * Put several rooms into one day/slot at once.
     *
     * A hall running a whole afternoon of talks is common enough that making
     * the admin click "add room" twenty times is the wrong default; the shared
     * room still gets its own seat limit, so this only saves keystrokes.
     */
    public function createMany(Event $event, array $rows): Collection
    {
        return DB::transaction(function () use ($event, $rows) {
            $created = collect();

            foreach ($rows as $row) {
                $data = array_filter($row, fn ($value) => $value !== null && $value !== '');
                $data['sort_order'] ??= (int) ($event->sessions()->max('sort_order') ?? -1) + 1;

                $this->assertRoomIsFree($event, $data);

                $created->push($event->sessions()->create($data));
            }

            return $created;
        });
    }

    /**
     * The rooms of an event, grouped into the shape the public grid renders, so
     * the admin schedule editor and the public page agree cell for cell.
     *
     * @return array{days: array, halls: Collection, rows: array<string, array<string, array>>}
     */
    public function grid(Event $event): array
    {
        $event->loadMissing([
            'modules',
            'sessions' => fn ($q) => $q
                ->with(['module:id,event_id,code,name,slug,category,access,price,capacity', 'venue:id,name,slug,short_name,capacity'])
                ->withSeatCounts()
                ->chronological(),
        ]);

        $days = $event->scheduleDays();

        $grid = [];
        foreach ($days as $day) {
            foreach (array_keys(EventSession::SLOTS) as $slot) {
                $grid[$day][$slot] = [];
            }
        }

        foreach ($event->sessions as $session) {
            $day = $session->session_date?->toDateString();

            // Pre-event activity is held away from the venue and has no cell.
            if ($day === null || ! isset($grid[$day])) {
                continue;
            }

            $grid[$day][$session->slot ?: 'allday'][] = $session;
        }

        return [
            'days' => $days,
            'halls' => Venue::orderBy('sort_order')->orderBy('name')->get(),
            'rows' => $grid,
            'unscheduled' => $event->sessions->filter(fn ($s) => $s->session_date === null)->values(),
        ];
    }

    /**
     * A hall cannot run two things at once, and neither can an attendee be in
     * two rooms. Checked against the submitted row rather than the stored one so
     * an edit is validated against its own new values.
     */
    protected function assertRoomIsFree(Event $event, array $data, ?int $ignoreId = null): void
    {
        if (blank($data['start_time'] ?? null)) {
            return;
        }

        $start = $data['start_time'];
        $end = $data['end_time'] ?? $data['start_time'];

        $query = $event->sessions()
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->whereNotNull('start_time')
            ->where('start_time', '<', $end)
            ->where(fn ($q) => $q->whereNull('end_time')->orWhere('end_time', '>', $start));

        if (filled($data['venue_id'] ?? null)) {
            $query->where('venue_id', $data['venue_id']);
        }

        $clash = $query->first();

        if (! $clash) {
            return;
        }

        $room = filled($data['venue_id'] ?? null)
            ? Venue::find($data['venue_id'])?->displayName()
            : null;

        throw new RuntimeException($room
            ? sprintf('%s is already running "%s" at that time.', $room, $clash->title)
            : sprintf('"%s" overlaps with "%s" at that time.', $data['title'] ?? 'This room', $clash->title));
    }

    /**
     * Lowering a room's seat limit below what is already sold would put the
     * event over its own published capacity and leave later bookings saying
     * "full" against a number nobody can see.
     */
    protected function assertCapacityCoversSales(array $data): void
    {
        $capacity = $data['capacity'] ?? null;

        if (blank($capacity) || blank($data['id'] ?? null)) {
            return;
        }

        // Loaded as a model, not a builder: the ticket count is a relation on
        // the session, and the row being edited is the only one that matters.
        $session = EventSession::find($data['id']);

        $taken = (int) $session?->tickets()
            ->whereIn('status', ['confirmed', 'reserved'])
            ->count();

        if ($taken > (int) $capacity) {
            throw new RuntimeException(
                "This room already has {$taken} ticket(s) sold. Set the capacity to at least {$taken}."
            );
        }
    }

    /**
     * The module a room should default to when the admin does not pick one:
     * the only module in the event, else none.
     */
    public function defaultModule(Event $event): ?EventModule
    {
        return $event->modules()->first();
    }
}
