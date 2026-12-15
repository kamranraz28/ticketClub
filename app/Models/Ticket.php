<?php

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Ticket extends Model
{
    use HasFactory, HasUuid;

    protected $fillable = [
        'uuid',
        'event_id',
        'event_session_id',
        'guest_category_id',
        'customer_id',
        'user_id',
        'voucher_id',
        'ticket_type',
        'price',
        'discount_amount',
        'currency',
        'status',
        'qr_code',
        'qr_code_path',
        'checked_in_at',
        'checked_in_by',
        'approved_by',
        'approved_at',
        'rejected_by',
        'rejected_at',
        'rejection_reason',
        'registered_at',
        'reserved_until',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'checked_in_at' => 'datetime',
            'approved_at' => 'datetime',
            'rejected_at' => 'datetime',
            'registered_at' => 'datetime',
            'reserved_until' => 'datetime',
            'metadata' => 'json',
        ];
    }

    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    public function session()
    {
        return $this->belongsTo(EventSession::class, 'event_session_id');
    }

    public function guestCategory()
    {
        return $this->belongsTo(GuestCategory::class);
    }

    /**
     * Paid extras (lunch, dinner, …) bought with this ticket. The pivot
     * carries the name/price snapshot from purchase time.
     */
    public function addOns()
    {
        return $this->belongsToMany(AddOn::class, 'ticket_add_on')
            ->withPivot(['name', 'price'])
            ->withTimestamps();
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function voucher()
    {
        return $this->belongsTo(Voucher::class);
    }

    /**
     * The modules this ticket pays for. An empty collection means the ticket
     * covers the whole event, which is how every ticket booked before module
     * coverage existed still behaves.
     */
    public function modules()
    {
        // The pivot key is named module_id, not the event_module_id Laravel
        // would infer from the model name.
        return $this->belongsToMany(EventModule::class, 'ticket_module', 'ticket_id', 'module_id')
            ->withTimestamps();
    }

    public function checkIns()
    {
        return $this->hasMany(CheckIn::class);
    }

    /**
     * Kept for the admin screens that only want the latest entry. A ticket can
     * now be scanned once per covered module, so this is "the first scan", not
     * "the scan".
     */
    public function checkIn()
    {
        return $this->hasOne(CheckIn::class)->oldest('id');
    }

    public function approver()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function rejecter()
    {
        return $this->belongsTo(User::class, 'rejected_by');
    }

    public function actions()
    {
        return $this->hasMany(TicketAction::class);
    }

    public function scopeConfirmed($query)
    {
        return $query->where('status', 'confirmed');
    }

    public function scopeByEvent($query, $eventId)
    {
        return $query->where('event_id', $eventId);
    }

    public function scopeByStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    public function scopeByType($query, string $type)
    {
        return $query->where('ticket_type', $type);
    }

    public function scopeByDateRange($query, $from, $to = null)
    {
        $query->where('created_at', '>=', $from);
        if ($to) {
            $query->where('created_at', '<=', $to);
        }
        return $query;
    }

    public function scopePendingApproval($query)
    {
        return $query->where('status', 'pending_approval');
    }

    public function scopeSearch($query, string $term)
    {
        return $query->where(function ($q) use ($term) {
            $q->where('ticket_type', 'like', "%{$term}%")
              ->orWhere('qr_code', 'like', "%{$term}%")
              ->orWhereHas('customer', function ($c) use ($term) {
                  $c->where('first_name', 'like', "%{$term}%")
                    ->orWhere('last_name', 'like', "%{$term}%")
                    ->orWhere('email', 'like', "%{$term}%")
                    ->orWhere('phone', 'like', "%{$term}%");
              })
              ->orWhereHas('event', function ($e) use ($term) {
                  $e->where('title', 'like', "%{$term}%");
              });
        });
    }

    public function isRedeemed(): bool
    {
        return $this->status === 'redeemed';
    }

    public function isCancelled(): bool
    {
        return $this->status === 'cancelled';
    }

    public function isPendingApproval(): bool
    {
        return $this->status === 'pending_approval';
    }

    public function isApproved(): bool
    {
        return $this->status === 'confirmed';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }

    public function isReserved(): bool
    {
        return $this->status === 'reserved';
    }

    public function canBeApproved(): bool
    {
        return in_array($this->status, ['reserved', 'pending_approval']);
    }

    public function canBeRejected(): bool
    {
        return in_array($this->status, ['reserved', 'pending_approval', 'confirmed']);
    }

    public function canBeCheckedIn(?int $moduleId = null): bool
    {
        if ($this->status === 'redeemed') {
            return false;
        }

        if ($moduleId !== null && ! $this->coversModule($moduleId)) {
            return false;
        }

        return ! $this->alreadyCheckedInAt($moduleId);
    }

    /**
     * Whether this ticket admits the holder to a module.
     *
     * No coverage rows means whole-event access, so legacy and admin-created
     * tickets keep working at every module.
     */
    public function coversModule(int $moduleId): bool
    {
        $covered = $this->coveredModuleIds();

        return $covered === [] || in_array($moduleId, $covered, true);
    }

    /**
     * The module ids this ticket is scoped to; empty means "the whole event".
     */
    public function coveredModuleIds(): array
    {
        if ($this->relationLoaded('modules')) {
            return $this->modules->modelKeys();
        }

        return $this->modules()->pluck('event_modules.id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    /**
     * True when a scan for this module is already on record.
     *
     * The database cannot answer this for a null module — SQL treats NULLs as
     * distinct inside a unique index — so the check is done here.
     */
    public function alreadyCheckedInAt(?int $moduleId = null): bool
    {
        $exists = fn ($q) => $moduleId === null
            ? $q->whereNull('module_id')
            : $q->where('module_id', $moduleId);

        if ($this->relationLoaded('checkIns')) {
            return $this->checkIns->contains(
                fn (CheckIn $c) => $c->module_id === $moduleId
            );
        }

        return $exists($this->checkIns())->exists();
    }

    /**
     * A ticket is spent once every module it covers has been scanned. That keeps
     * "redeemed" meaning "fully used" for the admin lists, while a holder with
     * a 15-module ticket is still admitted at each one.
     *
     * A full-access ticket (no coverage rows) is never retired by a scan: it
     * is good at every door, once per door, and the per-door check-in rows are
     * what stop a repeat at the same module.
     */
    public function markRedeemedIfFullyCheckedIn(): void
    {
        $covered = $this->coveredModuleIds();

        if ($covered === []) {
            return;
        }

        $scanned = $this->checkIns()->whereNotNull('module_id')
            ->pluck('module_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if (array_diff($covered, $scanned) !== []) {
            return;
        }

        $first = $this->checkIns()->orderBy('id')->first();

        $this->forceFill([
            'status' => 'redeemed',
            'checked_in_at' => $first?->scanned_at ?? now(),
            'checked_in_by' => $first?->scanned_by ?? auth()->id(),
        ])->saveQuietly();
    }
}
