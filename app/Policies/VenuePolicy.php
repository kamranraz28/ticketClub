<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Venue;

/**
 * Halls are shared reference data — the same BCFCC room list serves every
 * event — so the same event permissions guard them, but reads are enough for
 * the schedule editor while removal needs the heavier delete permission.
 */
class VenuePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('events.view');
    }

    public function view(User $user, Venue $venue): bool
    {
        return $user->hasPermission('events.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('events.edit');
    }

    public function update(User $user, Venue $venue): bool
    {
        return $user->hasPermission('events.edit');
    }

    public function delete(User $user, Venue $venue): bool
    {
        return $user->hasPermission('events.delete');
    }

    /**
     * Reordering the whole list is an edit to every room's position, so it
     * takes the same permission without needing a specific room.
     */
    public function reorder(User $user): bool
    {
        return $user->hasPermission('events.edit');
    }
}
