<?php

namespace App\Services;

use App\Models\CheckIn;
use App\Models\Event;
use App\Models\Ticket;
use App\Models\TicketAction;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CheckInService
{
    public function scan(string $qrCode, int $eventId, array $context = []): array
    {
        $qrCode = trim($qrCode);

        Log::channel('stack')->info('SCAN_REQUEST', [
            'qr_code_raw' => $qrCode,
            'qr_code_len' => strlen($qrCode),
            'event_id' => $eventId,
        ]);

        $relations = ['customer', 'guestCategory:id,name', 'checkIns:id,ticket_id,scanned_at'];

        $ticket = Ticket::where('qr_code', $qrCode)
            ->where('event_id', $eventId)
            ->with($relations)
            ->first();

        if (! $ticket) {
            $ticket = Ticket::whereRaw('LOWER(qr_code) = ?', [strtolower($qrCode)])
                ->where('event_id', $eventId)
                ->with($relations)
                ->first();
        }

        if (! $ticket) {
            Log::channel('stack')->error('SCAN_FAILED', ['qr_code' => $qrCode, 'event_id' => $eventId]);

            return [
                'success' => false,
                'message' => 'Ticket not found for this event.',
                'code' => 'TICKET_NOT_FOUND',
            ];
        }

        if ($ticket->status === 'redeemed' || $ticket->checked_in_at !== null || $ticket->checkIns->isNotEmpty()) {
            return [
                'success' => false,
                'message' => 'This ticket has already been used.',
                'code' => 'ALREADY_REDEEMED',
                'data' => ['ticket' => $this->formatTicketData($ticket)],
            ];
        }

        if ($ticket->status !== 'confirmed') {
            return [
                'success' => false,
                'message' => 'Ticket status is "' . $ticket->status . '". Cannot check in.',
                'code' => 'INVALID_STATUS',
                'data' => ['ticket' => $this->formatTicketData($ticket)],
            ];
        }

        try {
            DB::beginTransaction();
            $now = now();

            $locked = Ticket::whereKey($ticket->id)->with($relations)->lockForUpdate()->first();

            if (! $locked) {
                DB::rollBack();

                return [
                    'success' => false,
                    'message' => 'Ticket not found for this event.',
                    'code' => 'TICKET_NOT_FOUND',
                ];
            }

            if ($locked->status === 'redeemed' || $locked->checked_in_at !== null || $locked->checkIns()->exists()) {
                DB::rollBack();

                return [
                    'success' => false,
                    'message' => 'This ticket has already been used.',
                    'code' => 'ALREADY_REDEEMED',
                    'data' => ['ticket' => $this->formatTicketData($locked)],
                ];
            }

            if ($locked->status !== 'confirmed') {
                DB::rollBack();

                return [
                    'success' => false,
                    'message' => 'Ticket status is "' . $locked->status . '". Cannot check in.',
                    'code' => 'INVALID_STATUS',
                    'data' => ['ticket' => $this->formatTicketData($locked)],
                ];
            }

            CheckIn::create([
                'ticket_id' => $locked->id,
                'event_id' => $eventId,
                'customer_id' => $locked->customer_id,
                'scanned_by' => auth()->id(),
                'scan_method' => $context['scan_method'] ?? 'qr',
                'device_id' => $context['device_id'] ?? null,
                'location_data' => $context['location'] ?? null,
                'is_valid' => true,
                'scanned_at' => $now,
            ]);

            $locked->forceFill([
                'status' => 'redeemed',
                'checked_in_at' => $now,
                'checked_in_by' => auth()->id(),
            ])->saveQuietly();

            TicketAction::create([
                'ticket_id' => $locked->id,
                'event_id' => $eventId,
                'customer_id' => $locked->customer_id,
                'action' => 'checked_in',
                'actor_id' => auth()->id(),
                'notes' => 'QR check-in via scanner',
            ]);

            DB::commit();

            $locked->load($relations);

            return [
                'success' => true,
                'message' => 'Check-in successful! Welcome ' . ($locked->customer->full_name ?? '') . '.',
                'code' => 'CHECKED_IN',
                'data' => ['ticket' => $this->formatTicketData($locked)],
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            Log::channel('stack')->error('SCAN_EXCEPTION', ['error' => $e->getMessage()]);

            return [
                'success' => false,
                'message' => 'Check-in failed: ' . $e->getMessage(),
                'code' => 'ERROR',
            ];
        }
    }

    public function validateQrCode(string $qrCode, int $eventId): array
    {
        $ticket = Ticket::where('qr_code', $qrCode)
            ->where('event_id', $eventId)
            ->with(['customer:id,first_name,last_name,email,phone', 'guestCategory:id,name', 'checkIns:id,ticket_id'])
            ->first();

        if (! $ticket) {
            return [
                'valid' => false,
                'message' => 'Ticket not found.',
                'code' => 'NOT_FOUND',
            ];
        }

        $used = $ticket->status === 'redeemed'
            || $ticket->checked_in_at !== null
            || $ticket->checkIns->isNotEmpty();
        $valid = $ticket->status === 'confirmed' && ! $used;

        return [
            'valid' => $valid,
            'code' => match (true) {
                $used => 'ALREADY_REDEEMED',
                $ticket->status !== 'confirmed' => 'INVALID_STATUS',
                default => 'VALID',
            },
            'message' => match (true) {
                $used => 'This ticket has already been used.',
                $ticket->status !== 'confirmed' => 'Ticket status is "' . $ticket->status . '". Cannot check in.',
                default => 'Ticket is valid.',
            },
            'data' => [
                'ticket' => $this->formatTicketData($ticket),
                'has_checkin' => $ticket->checkIns->isNotEmpty(),
                'can_checkin' => $valid,
            ],
        ];
    }

    public function processOfflineQueue(array $queueItems): array
    {
        $results = [];
        foreach ($queueItems as $item) {
            $result = $this->scan(
                $item['qr_code'],
                (int) $item['event_id'],
                [
                    'scan_method' => $item['scan_method'] ?? 'qr',
                    'device_id' => $item['device_id'] ?? null,
                    'location' => $item['location'] ?? null,
                ]
            );
            $results[] = array_merge($result, ['offline_queue_id' => $item['offline_queue_id'] ?? null]);
        }
        return $results;
    }

    public function getEventAttendance(int $eventId, array $filters = []): array
    {
        $event = Event::where('id', $eventId)->withCount([
            'tickets as total_tickets' => fn ($q) => $q->whereIn('status', ['confirmed', 'redeemed']),
            'tickets as confirmed_tickets' => fn ($q) => $q->where('status', 'confirmed'),
            'tickets as redeemed_tickets' => fn ($q) => $q->where('status', 'redeemed'),
            'checkIns as valid_checkins' => fn ($q) => $q->where('is_valid', true),
            'checkIns as duplicate_checkins' => fn ($q) => $q->where('is_valid', false),
        ])->first();

        if (! $event) {
            return [];
        }

        $attended = (int) CheckIn::where('event_id', $eventId)
            ->where('is_valid', true)
            ->distinct()
            ->count('ticket_id');

        $totalTickets = (int) $event->total_tickets;
        $attendanceRate = $totalTickets > 0 ? round(($attended / $totalTickets) * 100, 1) : 0;

        return [
            'event_id' => $event->id,
            'event_uuid' => $event->uuid,
            'event_title' => $event->title,
            'total_tickets' => $totalTickets,
            'confirmed_tickets' => (int) $event->confirmed_tickets,
            'redeemed_tickets' => (int) $event->redeemed_tickets,
            'attended_tickets' => $attended,
            'valid_checkins' => (int) $event->valid_checkins,
            'duplicate_checkins' => (int) $event->duplicate_checkins,
            'attendance_rate' => $attendanceRate,
            'remaining' => max(0, $totalTickets - $attended),
        ];
    }

    public function getHistory(array $filters = []): Collection
    {
        $query = CheckIn::with([
            'ticket:id,uuid,qr_code,ticket_type,status',
            'event:id,uuid,title',
            'customer:id,uuid,first_name,last_name,email,phone',
            'scanner:id,name',
        ])->latest('scanned_at');

        if (!empty($filters['event_id'])) {
            $query->where('event_id', $filters['event_id']);
        }
        if (!empty($filters['customer_id'])) {
            $query->where('customer_id', $filters['customer_id']);
        }
        if (!empty($filters['date_from'])) {
            $query->where('scanned_at', '>=', Carbon::parse($filters['date_from'])->startOfDay());
        }
        if (!empty($filters['date_to'])) {
            $query->where('scanned_at', '<=', Carbon::parse($filters['date_to'])->endOfDay());
        }
        if (!empty($filters['is_valid'])) {
            $query->where('is_valid', filter_var($filters['is_valid'], FILTER_VALIDATE_BOOLEAN));
        }
        if (!empty($filters['scan_method'])) {
            $query->where('scan_method', $filters['scan_method']);
        }
        if (!empty($filters['search'])) {
            $term = $filters['search'];
            $query->where(function ($q) use ($term) {
                $q->whereHas('customer', function ($c) use ($term) {
                    $c->where('first_name', 'like', "%{$term}%")
                        ->orWhere('last_name', 'like', "%{$term}%")
                        ->orWhere('email', 'like', "%{$term}%")
                        ->orWhere('phone', 'like', "%{$term}%");
                })->orWhereHas('ticket', function ($t) use ($term) {
                    $t->where('qr_code', 'like', "%{$term}%");
                });
            });
        }

        return $query->get()->map(function ($checkIn) {
            return [
                'id' => $checkIn->id,
                'ticket' => $checkIn->ticket ? [
                    'uuid' => $checkIn->ticket->uuid,
                    'qr_code' => $checkIn->ticket->qr_code,
                    'ticket_type' => $checkIn->ticket->ticket_type,
                    'status' => $checkIn->ticket->status,
                ] : null,
                'event' => $checkIn->event ? [
                    'uuid' => $checkIn->event->uuid,
                    'title' => $checkIn->event->title,
                ] : null,
                'customer' => $checkIn->customer ? [
                    'uuid' => $checkIn->customer->uuid,
                    'first_name' => $checkIn->customer->first_name,
                    'last_name' => $checkIn->customer->last_name,
                    'email' => $checkIn->customer->email,
                    'phone' => $checkIn->customer->phone,
                ] : null,
                'scanner' => $checkIn->scanner ? $checkIn->scanner->name : 'System',
                'scan_method' => $checkIn->scan_method,
                'device_id' => $checkIn->device_id,
                'is_valid' => $checkIn->is_valid,
                'validation_message' => $checkIn->validation_message,
                'scanned_at' => $checkIn->scanned_at,
                'synced_at' => $checkIn->synced_at,
                'offline_queue_id' => $checkIn->offline_queue_id,
            ];
        });
    }

    public function getDailyStats(?array $eventIds = null): array
    {
        $today = now()->startOfDay();
        $yesterday = now()->subDay()->startOfDay();

        $scoped = fn () => CheckIn::query()
            ->when($eventIds !== null, fn ($q) => $q->whereIn('event_id', $eventIds));

        $todayCount = $scoped()->where('scanned_at', '>=', $today)->count();
        $yesterdayCount = $scoped()->whereBetween('scanned_at', [$yesterday, $today])->count();

        return [
            'today' => $todayCount,
            'yesterday' => $yesterdayCount,
            'change' => $yesterdayCount > 0
                ? round((($todayCount - $yesterdayCount) / $yesterdayCount) * 100, 1)
                : ($todayCount > 0 ? 100 : 0),
            'valid_today' => $scoped()->where('scanned_at', '>=', $today)->where('is_valid', true)->count(),
            'invalid_today' => $scoped()->where('scanned_at', '>=', $today)->where('is_valid', false)->count(),
            'unique_customers_today' => $scoped()->where('scanned_at', '>=', $today)
                ->distinct('customer_id')->count('customer_id'),
            'by_method' => $scoped()->where('scanned_at', '>=', $today)
                ->selectRaw('scan_method, COUNT(*) as count')
                ->groupBy('scan_method')
                ->pluck('count', 'scan_method')
                ->toArray(),
            'hourly_breakdown' => $scoped()->where('scanned_at', '>=', $today)
                ->selectRaw($this->hourExpression().' as hour, COUNT(*) as count')
                ->groupBy('hour')
                ->orderBy('hour')
                ->pluck('count', 'hour')
                ->toArray(),
        ];
    }

    public function getPendingSyncCount(): int
    {
        return CheckIn::whereNull('synced_at')
            ->whereNotNull('offline_queue_id')
            ->count();
    }

    private function hourExpression(string $column = 'scanned_at'): string
    {
        return DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%H', {$column})"
            : "HOUR({$column})";
    }

    public function getEventsForDropdown(?User $user = null): Collection
    {
        $query = Event::where('status', 'published')
            ->where(function ($q) {
                $q->where('end_date', '>=', now()->subDay())
                    ->orWhereNull('end_date');
            });

        if ($user && ! $user->isSuperAdmin()) {
            $query->whereIn('id', $user->accessibleEventIds());
        }

        return $query->orderBy('start_date')
            ->get(['id', 'uuid', 'title', 'start_date', 'venue_name']);
    }

    public function resolvePrimaryEventId(?User $user = null): ?int
    {
        $id = $this->getEventsForDropdown($user)->first()?->id;

        return $id !== null ? (int) $id : null;
    }

    private function formatTicketData(Ticket $ticket): array
    {
        $categoryRow = $ticket->guest_category_id
            ? \App\Models\EventGuestCategory::where('event_id', $ticket->event_id)
                ->where('guest_category_id', $ticket->guest_category_id)
                ->first()
            : null;

        return [
            'uuid' => $ticket->uuid,
            'ticket_type' => $ticket->ticket_type,
            'category' => $ticket->guestCategory?->name,
            'vip_dinner' => (bool) $categoryRow?->includesVipDinner(),
            'price' => $ticket->price,
            'currency' => $ticket->currency,
            'status' => $ticket->status,
            'qr_code' => $ticket->qr_code,
            'checked_in_at' => $ticket->checked_in_at,
            'registered_at' => $ticket->registered_at,
            'customer' => $ticket->customer ? [
                'uuid' => $ticket->customer->uuid,
                'first_name' => $ticket->customer->first_name,
                'last_name' => $ticket->customer->last_name,
                'email' => $ticket->customer->email,
                'phone' => $ticket->customer->phone,
                'nationality' => $ticket->customer->nationality,
                'initials' => ($ticket->customer->first_name ? $ticket->customer->first_name[0] : '') . ($ticket->customer->last_name ? $ticket->customer->last_name[0] : ''),
            ] : null,
        ];
    }
}
