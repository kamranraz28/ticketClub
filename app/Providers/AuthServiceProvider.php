<?php

namespace App\Providers;

use App\Models\Campaign;
use App\Models\Customer;
use App\Models\Event;
use App\Models\EventModule;
use App\Models\EventSession;
use App\Models\Permission as PermissionModel;
use App\Models\Report;
use App\Models\Role;
use App\Models\Ticket;
use App\Models\User;
use App\Models\Venue;
use App\Policies\CampaignPolicy;
use App\Policies\CustomerPolicy;
use App\Policies\EventModulePolicy;
use App\Policies\EventPolicy;
use App\Policies\EventSessionPolicy;
use App\Policies\PermissionPolicy;
use App\Policies\ReportPolicy;
use App\Policies\RolePolicy;
use App\Policies\TicketPolicy;
use App\Policies\UserPolicy;
use App\Policies\VenuePolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [
        User::class => UserPolicy::class,
        Role::class => RolePolicy::class,
        PermissionModel::class => PermissionPolicy::class,
        Event::class => EventPolicy::class,
        EventModule::class => EventModulePolicy::class,
        EventSession::class => EventSessionPolicy::class,
        Venue::class => VenuePolicy::class,
        Ticket::class => TicketPolicy::class,
        Customer::class => CustomerPolicy::class,
        Campaign::class => CampaignPolicy::class,
        Report::class => ReportPolicy::class,
    ];

    public function boot(): void
    {
        $this->registerPolicies();

        Gate::define('view-dashboard', fn (User $user) => $user->isAdmin());

        Gate::define('view-settings', fn (User $user) => $user->hasPermission('configs.view'));
        Gate::define('edit-settings', fn (User $user) => $user->hasPermission('configs.edit'));

        Gate::before(function (User $user) {
            if ($user->role && $user->role->name === 'super-admin') {
                return true;
            }
        });
    }
}
