<?php

namespace App\Policies;

use App\Models\EventSession;
use App\Models\User;

/**
 * A session is a bookable room, so editing one is editing the event's
 * programme. Deleting one is a delete because it can drop live registrations,
 * which is why it asks for events.delete rather than events.edit.
 */
class EventSessionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('events.view');
    }

    public function view(User $user, EventSession $session): bool
    {
        return $user->hasPermission('events.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('events.edit');
    }

    public function update(User $user, EventSession $session): bool
    {
        return $user->hasPermission('events.edit');
    }

    public function delete(User $user, EventSession $session): bool
    {
        return $user->hasPermission('events.delete');
    }
}
