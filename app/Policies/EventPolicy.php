<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\User;

class EventPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() && $user->hasPermission('events.view');
    }

    public function view(User $user, Event $event): bool
    {
        return $user->hasPermission('events.view') && $user->canManageEvent($event);
    }

    public function create(User $user): bool
    {
        return $user->canCreateEvent() && ($user->isSuperAdmin() || $user->hasPermission('events.create'));
    }

    public function update(User $user, Event $event): bool
    {
        return $user->hasPermission('events.edit') && $user->canManageEvent($event);
    }

    public function delete(User $user, Event $event): bool
    {
        return $user->hasPermission('events.delete') && $user->canManageEvent($event);
    }

    public function publish(User $user, Event $event): bool
    {
        return $user->hasPermission('events.publish') && $user->canManageEvent($event);
    }

    public function cancel(User $user, Event $event): bool
    {
        return $user->hasPermission('events.cancel') && $user->canManageEvent($event);
    }
}
