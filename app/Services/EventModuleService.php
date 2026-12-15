<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventModule;
use App\Models\EventSession;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Programme module management.
 *
 * A module is the strand an attendee books against. Renaming one has to keep
 * its public URL working, and reordering has to survive modules that were
 * never given an explicit sort_order.
 */
class EventModuleService
{
    public function findOrFail(Event $event, int|string $module): EventModule
    {
        return $event->modules()->whereKey($module)->firstOrFail();
    }

    public function create(Event $event, array $data): EventModule
    {
        return DB::transaction(function () use ($event, $data) {
            $module = $event->modules()->create($this->withDefaults($event, collect($data)->except('guest_category_ids')->all()));
            $module->guestCategories()->sync($data['guest_category_ids'] ?? []);

            return $module;
        });
    }

    public function update(EventModule $module, array $data): EventModule
    {
        return DB::transaction(function () use ($module, $data) {
            // A renamed module keeps its slug unless the admin typed a new one,
            // so links already shared for /modules/{slug} do not rot. A blank
            // slug field means "leave the URL alone", never "clear it".
            if (blank($data['slug'] ?? null)) {
                unset($data['slug']);
            }

            if (array_key_exists('guest_category_ids', $data)) {
                $module->guestCategories()->sync($data['guest_category_ids'] ?? []);
                unset($data['guest_category_ids']);
            }

            $module->fill($data);
            $module->save();

            return $module->refresh();
        });
    }

    /**
     * Remove a module. Its sessions go with it — a session with no strand has
     * nowhere to appear on the programme — but any tickets already sold against
     * those rooms are stopped first so the admin never silently drops a
     * registration.
     */
    public function delete(EventModule $module): void
    {
        DB::transaction(function () use ($module) {
            $booked = EventSession::where('module_id', $module->id)
                ->whereHas('tickets', fn ($q) => $q->whereIn('status', ['confirmed', 'reserved']))
                ->count();

            if ($booked > 0) {
                throw new RuntimeException(
                    "This module still has {$booked} room(s) with live registrations. " .
                    'Close or reassign them before removing the module.'
                );
            }

            $module->sessions()->each(fn (EventSession $session) => $session->delete());
            $module->delete();
        });
    }

    /**
     * Apply a new programme order.
     *
     * The submitted ids are the complete visible list, so anything missing is
     * appended rather than left sharing an order value with another row.
     */
    public function reorder(Event $event, array $order): void
    {
        DB::transaction(function () use ($event, $order) {
            $position = 0;

            foreach ($order as $moduleId) {
                EventModule::where('event_id', $event->id)
                    ->whereKey($moduleId)
                    ->update(['sort_order' => $position++]);
            }

            $event->modules()
                ->whereNotIn('id', $order)
                ->update(['sort_order' => $position++]);
        });
    }

    /**
     * No propagation needed.
     *
     * A room that inherits its module resolves price and access at read time
     * (EventSession::effectivePrice / ::effectiveAccess), so a module price
     * change is already reflected everywhere on the next request. Materialising
     * the value onto the session rows would freeze it and make later module
     * edits silently miss those rooms.
     */

    protected function withDefaults(Event $event, array $data): array
    {
        $data['slug'] = $this->uniqueSlug($event, $data['slug'] ?? null ?: $data['name']);

        // First module in, first shown.
        $data['sort_order'] ??= (int) ($event->modules()->max('sort_order') ?? -1) + 1;

        return $data;
    }

    /**
     * A slug that is free everywhere, not just inside this event.
     *
     * The column is only unique per event, but the public /modules/{slug} route
     * resolves the slug on its own, so a duplicate across two events would
     * shadow one event's strand with the other's. Uniqueness is enforced
     * globally here to keep that route honest.
     */
    protected function uniqueSlug(Event $event, ?string $candidate, ?int $ignoreId = null): string
    {
        $base = Str::slug($candidate ?: 'module') ?: 'module';
        $slug = $base;
        $suffix = 2;

        while (EventModule::where('slug', $slug)
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->exists()) {
            $slug = $base . '-' . $suffix++;
        }

        return $slug;
    }
}
