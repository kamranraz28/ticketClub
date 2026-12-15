<?php

namespace App\Http\Controllers;

use App\Models\Campaign;
use App\Models\CheckIn;
use App\Models\Customer;
use App\Models\Event;
use App\Models\Ticket;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response|RedirectResponse
    {
        $role = auth()->user()?->role?->name;

        if ($role === 'customer') {
            return redirect('/');
        }

        if ($role === 'checkin-staff') {
            return redirect('/check-in');
        }
        $now = now();

        $eventsThisMonth = Event::whereMonth('start_date', $now->month)
            ->whereYear('start_date', $now->year)
            ->count();

        $eventsLastMonth = Event::whereMonth('start_date', $now->copy()->subMonth()->month)
            ->whereYear('start_date', $now->copy()->subMonth()->year)
            ->count();

        $eventChange = $eventsLastMonth > 0
            ? round((($eventsThisMonth - $eventsLastMonth) / $eventsLastMonth) * 100, 1)
            : 100;

        $ticketsSoldThisMonth = Ticket::where('status', 'confirmed')
            ->whereMonth('created_at', $now->month)
            ->count();

        $ticketsSoldLastMonth = Ticket::where('status', 'confirmed')
            ->whereMonth('created_at', $now->copy()->subMonth()->month)
            ->count();

        $ticketChange = $ticketsSoldLastMonth > 0
            ? round((($ticketsSoldThisMonth - $ticketsSoldLastMonth) / $ticketsSoldLastMonth) * 100, 1)
            : 100;

        $checkinsToday = CheckIn::whereDate('scanned_at', $today = $now->toDateString())->count();
        $checkinsYesterday = CheckIn::whereDate('scanned_at', $now->copy()->subDay()->toDateString())->count();
        $checkinChange = $checkinsYesterday > 0
            ? round((($checkinsToday - $checkinsYesterday) / $checkinsYesterday) * 100, 1)
            : ($checkinsToday > 0 ? 100 : 0);

        $totalCapacity = Event::published()->sum('max_capacity');
        $totalTickets = Ticket::whereIn('status', ['confirmed', 'redeemed'])->count();
        $capacityPercent = $totalCapacity > 0 ? round(($totalTickets / $totalCapacity) * 100, 1) : 0;

        // What attendees actually paid: confirmed and already-redeemed
        // tickets only. Reserved checkouts are not money in the bank yet.
        $paidSummary = Ticket::whereIn('status', ['confirmed', 'redeemed'])
            ->selectRaw('COUNT(*) as paid_count, COALESCE(SUM(price), 0) as paid_total')
            ->first();

        return Inertia::render('Dashboard', [
            'stats' => [
                'totalPaid' => [
                    'value' => (float) ($paidSummary->paid_total ?? 0),
                    'count' => (int) ($paidSummary->paid_count ?? 0),
                    'currency' => 'BDT',
                ],
                'activeEvents' => [
                    'value' => Event::published()->upcoming()->count(),
                    'change' => $eventChange,
                    'direction' => $eventChange >= 0 ? 'up' : 'down',
                ],
                'ticketsSold' => [
                    'value' => Ticket::confirmed()->count(),
                    'change' => $ticketChange,
                    'direction' => $ticketChange >= 0 ? 'up' : 'down',
                ],
                'checkinsToday' => [
                    'value' => $checkinsToday,
                    'change' => $checkinChange,
                    'direction' => $checkinChange >= 0 ? 'up' : 'down',
                ],
                'capacityUtilized' => [
                    'value' => $capacityPercent,
                    'change' => 5.2,
                    'direction' => 'up',
                    'suffix' => '%',
                ],
            ],
            'chartData' => [
                'registrationTrend' => $this->getRegistrationTrend(14),
                'ticketSalesByType' => $this->getTicketSalesByType(),
                'weeklyCheckins' => $this->getWeeklyCheckins(),
                'eventCapacity' => $this->getEventCapacity(),
            ],
            'recentActivity' => $this->getRecentActivity(),
            'categorySeats' => $this->getCategorySeats(),
            'upcomingEvents' => Event::published()
                ->upcoming()
                ->withCount(['tickets as confirmed_count' => fn ($q) => $q->where('status', 'confirmed')])
                ->withCount(['tickets as total_count'])
                ->latest('start_date')
                ->take(4)
                ->get()
                ->map(fn ($e) => [
                    'id' => $e->id,
                    'uuid' => $e->uuid,
                    'title' => $e->title,
                    'slug' => $e->slug,
                    'event_type' => $e->event_type,
                    'venue_name' => $e->venue_name,
                    'start_date' => $e->start_date->toIso8601String(),
                    'end_date' => $e->end_date->toIso8601String(),
                    'banner_image' => $e->banner_image,
                    'max_capacity' => $e->max_capacity,
                    'confirmed_count' => $e->confirmed_count,
                    'total_count' => $e->total_count,
                    'fill_percent' => $e->max_capacity > 0
                        ? round(($e->confirmed_count / $e->max_capacity) * 100)
                        : 0,
                ]),
        ]);
    }

    private function getCategorySeats(): array
    {
        // The nearest upcoming published event is the one an admin is most
        // likely watching. Fall back to the latest published event so the
        // card still has context after the last event ends.
        $event = Event::published()
            ->upcoming()
            ->with(['categoryPrices.category'])
            ->orderBy('start_date')
            ->first()
            ?? Event::published()
                ->with(['categoryPrices.category'])
                ->latest('start_date')
                ->first();

        if (! $event) {
            return ['event' => null, 'rows' => []];
        }

        $bookedByCategory = Ticket::where('event_id', $event->id)
            ->whereIn('status', ['confirmed', 'reserved', 'redeemed'])
            ->whereNotNull('guest_category_id')
            ->selectRaw('guest_category_id, COUNT(*) as booked')
            ->groupBy('guest_category_id')
            ->pluck('booked', 'guest_category_id');

        $rows = $event->categoryPrices
            ->sortBy(fn ($row) => sprintf(
                '%03d-%s',
                $row->category?->sort_order ?? 999,
                $row->category?->name ?? ''
            ))
            ->map(function ($row) use ($bookedByCategory) {
                $total = $row->capacity !== null && $row->capacity > 0
                    ? (int) $row->capacity
                    : null;
                $booked = (int) ($bookedByCategory[$row->guest_category_id] ?? 0);
                $available = $total === null ? null : max(0, $total - $booked);

                return [
                    'name' => $row->category?->name ?? 'Category',
                    'slug' => $row->category?->slug ?? '',
                    'total' => $total,
                    'booked' => $booked,
                    'available' => $available,
                    'is_full' => $available === 0,
                ];
            })
            ->values()
            ->all();

        return [
            'event' => [
                'uuid' => $event->uuid,
                'title' => $event->title,
            ],
            'rows' => $rows,
        ];
    }

    private function getRegistrationTrend(int $days): array
    {
        $data = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $data[] = [
                'date' => $date->format('M d'),
                'registrations' => Customer::whereDate('created_at', $date)->count(),
            ];
        }
        return $data;
    }

    private function getTicketSalesByType(): array
    {
        return Ticket::confirmed()
            ->selectRaw('ticket_type, COUNT(*) as total, SUM(price) as revenue')
            ->groupBy('ticket_type')
            ->get()
            ->map(fn ($t) => [
                'type' => $t->ticket_type,
                'count' => (int) $t->total,
                'revenue' => (float) $t->revenue,
            ])
            ->toArray();
    }

    private function getWeeklyCheckins(): array
    {
        $data = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $data[] = [
                'day' => $date->format('D'),
                'checkins' => CheckIn::whereDate('scanned_at', $date)->count(),
            ];
        }
        return $data;
    }

    private function getEventCapacity(): array
    {
        return Event::published()
            ->upcoming()
            ->take(5)
            ->get()
            ->map(fn ($e) => [
                'name' => \Illuminate\Support\Str::limit($e->title, 20),
                'capacity' => $e->max_capacity,
                'filled' => $e->tickets()->whereIn('status', ['confirmed', 'redeemed'])->count(),
            ])
            ->toArray();
    }

    private function getRecentActivity(): array
    {
        $activities = collect();

        $recentTickets = Ticket::with('customer')
            ->latest()
            ->take(3)
            ->get()
            ->map(fn ($t) => [
                'type' => 'ticket',
                'action' => 'purchased',
                'subject' => $t->customer?->full_name ?? 'A fan',
                'detail' => "{$t->ticket_type} ticket",
                'time' => $t->created_at->diffForHumans(),
                'icon' => 'ticket',
            ]);

        $recentCheckins = CheckIn::with('customer')
            ->latest()
            ->take(3)
            ->get()
            ->map(fn ($c) => [
                'type' => 'checkin',
                'action' => 'checked in',
                'subject' => $c->customer?->full_name ?? 'A fan',
                'detail' => 'to event',
                'time' => $c->scanned_at->diffForHumans(),
                'icon' => 'checkin',
            ]);

        $activities = $recentTickets
            ->concat($recentCheckins)
            ->sortByDesc(fn ($a) => strtotime(str_replace([' seconds', ' minutes', ' hours', ' days', ' weeks', ' ago'], '', $a['time'])))
            ->take(8)
            ->values()
            ->toArray();

        if (empty($activities)) {
            $activities = [
                ['type' => 'system', 'action' => 'started', 'subject' => 'Platform', 'detail' => 'TicketClub platform is live', 'time' => 'just now', 'icon' => 'system'],
            ];
        }

        return $activities;
    }
}
