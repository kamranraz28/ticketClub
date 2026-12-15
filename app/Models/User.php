<?php

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, HasUuid, Notifiable, SoftDeletes;

    protected $fillable = [
        'uuid',
        'name',
        'email',
        'phone',
        'password',
        'two_factor_secret',
        'two_factor_recovery_codes',
        'role_id',
        'is_active',
        'last_login_at',
        'last_login_ip',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_secret',
        'two_factor_recovery_codes',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    public function role()
    {
        return $this->belongsTo(Role::class);
    }

    public function customer()
    {
        return $this->hasOne(Customer::class);
    }

    public function events()
    {
        return $this->hasMany(Event::class, 'created_by');
    }

    public function assignedEvents()
    {
        return $this->belongsToMany(Event::class, 'event_scanner')->withTimestamps();
    }

    public function isSuperAdmin(): bool
    {
        return $this->role?->name === 'super-admin';
    }

    /**
     * The non-super-admin role that can own and manage events.
     * Internally the role is still named "admin" for backwards compatibility.
     */
    public function isEventOwner(): bool
    {
        return in_array($this->role?->name, ['admin', 'event-owner'], true);
    }

    public function isScanner(): bool
    {
        return $this->role?->name === 'checkin-staff';
    }

    /**
     * Every event this user may see and manage: events they own plus events
     * explicitly assigned to them by a super admin.
     *
     * @return array<int, int>
     */
    public function accessibleEventIds(): array
    {
        if ($this->isSuperAdmin()) {
            return Event::query()->pluck('id')->map(fn ($id) => (int) $id)->all();
        }

        $owned = Event::query()
            ->where('created_by', $this->id)
            ->pluck('id')
            ->map(fn ($id) => (int) $id);

        $assigned = $this->assignedEvents()
            ->pluck('events.id')
            ->map(fn ($id) => (int) $id);

        return $owned->merge($assigned)->unique()->values()->all();
    }

    public function accessibleEventsQuery()
    {
        $query = Event::query();

        if ($this->isSuperAdmin()) {
            return $query;
        }

        return $query->whereIn('id', $this->accessibleEventIds());
    }

    public function canManageEvent(Event|int $event): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        if (! $this->isEventOwner()) {
            return false;
        }

        $eventId = $event instanceof Event ? $event->id : $event;

        return in_array((int) $eventId, $this->accessibleEventIds(), true);
    }

    /**
     * Only super admins and event owners can create events. A user who has
     * been assigned to an event by a super admin is an event manager and
     * cannot create more; an unassigned organizer owns the events they create.
     */
    public function canCreateEvent(): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        if (! $this->isEventOwner()) {
            return false;
        }

        if ($this->events()->exists()) {
            return true;
        }

        return ! $this->assignedEvents()->exists();
    }

    public function canScanEvent(int $eventId): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        if ($this->isEventOwner()) {
            return $this->canManageEvent($eventId);
        }

        return $this->assignedEvents()->whereKey($eventId)->exists();
    }

    public function tickets()
    {
        return $this->hasMany(Ticket::class, 'user_id');
    }

    public function checkIns()
    {
        return $this->hasMany(CheckIn::class, 'scanned_by');
    }

    public function reports()
    {
        return $this->hasMany(Report::class, 'generated_by');
    }

    /**
     * In-app notification feed. This intentionally overrides the relation of
     * the same name from the Notifiable trait so reads go through this
     * project's own Notification model (which carries subject/body/channel).
     * Laravel's DatabaseChannel writes via routeNotificationFor() rather than
     * this relation, so mail delivery is unaffected.
     */
    public function notifications()
    {
        return $this->morphMany(Notification::class, 'notifiable')->latest();
    }

    public function unreadNotifications()
    {
        return $this->notifications()->inApp()->unread();
    }

    public function auditLogs()
    {
        return $this->hasMany(AuditLog::class);
    }

    public function campaigns()
    {
        return $this->hasMany(Campaign::class, 'created_by');
    }

    public function hasPermission(string $permission): bool
    {
        return $this->role?->hasPermission($permission) ?? false;
    }

    public function isAdmin(): bool
    {
        return $this->isSuperAdmin() || $this->isEventOwner();
    }
}
