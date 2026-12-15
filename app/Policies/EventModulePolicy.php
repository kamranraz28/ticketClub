<?php

namespace App\Policies;

use App\Models\EventModule;
use App\Models\User;

/**
 * Modules are the event's own programme, so they ride on the event permissions
 * rather than owning a new permission set — an organiser who may edit an event
 * may edit its modules and rooms.
 */
class EventModulePolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('events.view');
    }

    public function view(User $user, EventModule $module): bool
    {
        return $user->hasPermission('events.view');
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('events.edit');
    }

    public function update(User $user, EventModule $module): bool
    {
        return $user->hasPermission('events.edit');
    }

    public function delete(User $user, EventModule $module): bool
    {
        return $user->hasPermission('events.delete');
    }
}
