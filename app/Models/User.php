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

    /**
     * Modules this scanner is confined to. Empty means every module of every
     * assigned event, which is how a scanner behaves before it is narrowed.
     */
    public function assignedModules()
    {
        return $this->belongsToMany(EventModule::class, 'scanner_module', 'user_id', 'module_id')
            ->withTimestamps();
    }

    public function isModuleScoped(): bool
    {
        return $this->assignedModules()->exists();
    }

    public function canScanModule(int $moduleId): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        // An unscoped scanner keeps whole-event access.
        if (! $this->isModuleScoped()) {
            return true;
        }

        return $this->assignedModules()->whereKey($moduleId)->exists();
    }

    /**
     * The modules of one event this scanner may work, narrowed to its
     * assignments when it has any.
     */
    public function scannableModulesFor(int $eventId)
    {
        $query = EventModule::where('event_id', $eventId);

        if (! $this->isAdmin() && $this->isModuleScoped()) {
            $query->whereIn('id', $this->assignedModules()->select('event_modules.id'));
        }

        return $query->ordered()->get();
    }

    public function isScanner(): bool
    {
        return $this->role?->name === 'checkin-staff';
    }

    public function canScanEvent(int $eventId): bool
    {
        if ($this->isAdmin()) {
            return true;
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
        return $this->role?->name === 'super-admin' || $this->role?->name === 'admin';
    }
}
