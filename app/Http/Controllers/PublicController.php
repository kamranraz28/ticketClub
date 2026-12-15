<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventModule;
use App\Models\EventSession;
use App\Models\Venue;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PublicController extends Controller
{
    /**
     * Landing page — hero plus a strip of upcoming published events.
     */
    public function home()
    {
        $events = Event::published()
            ->withCount(['tickets as confirmed_count' => fn ($q) => $q->whereIn('status', ['confirmed', 'reserved'])])
            ->where('start_date', '>=', now()->subDay())
            ->orderBy('start_date')
            ->limit(6)
            ->get();

        $fest = Event::published()->orderBy('start_date')->first();

        return Inertia::render('Welcome', [
            'featuredEvents' => $events,
            'liveSessions' => \App\Models\EventSession::live()
                ->with(['module:id,code,name,category', 'venue:id,name,short_name', 'event:id,uuid,title'])
                ->chronological()
                ->get()
                ->map(fn ($s) => [
                    'id' => $s->id,
                    'title' => $s->title,
                    'session_date' => $s->session_date,
                    'start_time' => $s->start_time,
                    'end_time' => $s->end_time,
                    'slot' => $s->slot,
                    'hall' => $s->roomLabel(),
                    'venue' => $s->venue?->name,
                    'module' => $s->module ? [
                        'code' => $s->module->code,
                        'name' => $s->module->name,
                        'category' => $s->module->category,
                    ] : null,
                    'event' => $s->event ? [
                        'uuid' => $s->event->uuid,
                        'title' => $s->event->title,
                    ] : null,
                    'live_started_at' => $s->live_started_at,
                ])
                ->values(),
            'fest' => $fest ? [
                'uuid' => $fest->uuid,
                'title' => $fest->title,
                'venue_name' => $fest->venue_name,
                'start_date' => $fest->start_date,
                'end_date' => $fest->end_date,
                'days' => $fest->scheduleDays(),
                'module_count' => $fest->modules()->count(),
                'session_count' => $fest->sessions()->bookable()->count(),
                'modules' => $fest->modules()->get(['code', 'name', 'slug', 'category', 'access', 'summary'])->all(),
            ] : null,
        ]);
    }

    public function events(Request $request)
    {
        $events = Event::published()
            ->withCount(['tickets as confirmed_count' => fn ($q) => $q->whereIn('status', ['confirmed', 'reserved'])])
            ->when($request->search, fn ($q, $s) => $q->search($s))
            ->when($request->event_type, fn ($q, $t) => $q->byType($t))
            ->when($request->date_from, fn ($q, $d) => $q->byDateRange($d, $request->date_to))
            ->latest('start_date')
            ->paginate(12);

        return Inertia::render('Public/Events', [
            'events' => $events,
            'filters' => $request->only(['search', 'event_type', 'date_from', 'date_to']),
            'eventTypes' => Event::published()->select('event_type')->distinct()->pluck('event_type'),
        ]);
    }

    public function eventDetail(string $uuid)
    {
        $event = Event::published()
            ->with([
                'modules',
                'sessions' => fn ($q) => $q->with(['module:id,code,name,category,access', 'venue:id,name,slug,capacity'])
                    ->withSeatCounts()
                    ->chronological(),
                'gallery',
                'creator:id,name',
            ])
            ->withCount(['tickets as confirmed_count' => fn ($q) => $q->whereIn('status', ['confirmed', 'reserved'])])
            ->where('uuid', $uuid)
            ->firstOrFail();

        // Keep the public module cards and room counts on the event's own
        // dates; old setup days stay in the admin programme.
        $event->setRelation('sessions', $event->sessions
            ->filter(function ($session) use ($event) {
                $date = $session->session_date?->toDateString() ?? $session->start_time?->toDateString();

                return $date !== null
                    && $date >= $event->start_date->toDateString()
                    && $date <= $event->end_date->toDateString();
            })
            ->values());

        // A module that only ran on a setup day is no longer part of the
        // public programme. Keep modules with no sessions at all: those are
        // general-entry strands.
        $moduleIdsWithSessions = $event->sessions->pluck('module_id')->filter()->unique()->all();
        $event->setRelation('modules', $event->modules
            ->filter(fn ($module) => in_array($module->id, $moduleIdsWithSessions, true)
                || ! $module->sessions()->exists())
            ->values());

        return Inertia::render('Public/EventDetail', [
            'event' => $event->loadMissing([
                'categoryPrices' => fn ($q) => $q->whereHas('category', fn ($c) => $c->where('is_active', true)),
                'categoryPrices.category:id,name,slug,sort_order',
            ]),
            'isFull' => $event->isFull(),
            'availableSpots' => $event->availableSpots(),
            'schedule' => $this->buildSchedule($event),
            'venues' => $event->venues()->get(),
        ]);
    }

    /**
     * The public programme: day tabs, hall rows, and the slot cards inside them.
     *
     * Closed operational rooms (dining, control, VIP holding) stay on the grid so
     * the venue plan is honest, but are flagged as not bookable rather than hidden.
     */
    public function schedule(Request $request)
    {
        $event = $this->festEvent();

        if (! $event) {
            return Inertia::render('Public/Schedule', [
                'event' => null,
                'days' => [],
                'slots' => [],
                'halls' => [],
                'selectedDay' => null,
                'selectedModule' => $request->module,
            ]);
        }

        $sessions = $event->sessions()
            ->with(['module:id,code,name,category,access', 'venue:id,name,slug,capacity'])
            ->withSeatCounts()
            ->chronological()
            ->get();

        $days = $event->scheduleDays();

        return Inertia::render('Public/Schedule', [
            'event' => [
                'uuid' => $event->uuid,
                'title' => $event->title,
                'slug' => $event->slug,
                'venue_name' => $event->venue_name,
                'venue_address' => $event->venue_address,
                'start_date' => $event->start_date,
                'end_date' => $event->end_date,
                'description' => $event->description,
            ],
            'days' => $days,
            'halls' => $event->venues()->get(),
            'slots' => $this->groupSlots($sessions, $days),
            'modules' => $event->modules()->get(),
            'preEvent' => $event->preEventSessions(),
            'selectedDay' => $request->day,
            'selectedModule' => $request->module,
        ]);
    }

    /**
     * One module strand and every scheduled slot that belongs to it.
     */
    public function moduleDetail(string $slug)
    {
        $module = EventModule::query()
            ->where('slug', $slug)
            ->whereHas('event', fn ($q) => $q->published())
            ->with([
                'event:id,uuid,title,slug,venue_name,start_date,end_date',
                'sessions' => fn ($q) => $q->with(['venue:id,name,slug,capacity'])
                    ->withSeatCounts()
                    ->chronological(),
            ])
            ->firstOrFail();

        $module->setRelation('sessions', $module->sessions
            ->filter(function ($session) use ($module) {
                $date = $session->session_date?->toDateString() ?? $session->start_time?->toDateString();

                return $date !== null
                    && $module->event
                    && $date >= $module->event->start_date->toDateString()
                    && $date <= $module->event->end_date->toDateString();
            })
            ->values());

        return Inertia::render('Public/ModuleDetail', [
            'module' => $module,
            'event' => $module->event,
            'allModules' => $module->event->modules()->get(),
        ]);
    }

    /**
     * BCFCC hall reference — name, published capacity and what runs where.
     */
    public function venues()
    {
        $halls = Venue::orderBy('sort_order')->get();

        return Inertia::render('Public/Venues', [
            'venues' => $halls->map(fn (Venue $venue) => [
                ...$venue->toArray(),
                'session_count' => $venue->sessions()->count(),
                'bookable_count' => $venue->sessions()->bookable()->count(),
            ]),
            'event' => $this->festEvent()?->only(['uuid', 'title', 'venue_name', 'venue_address']),
        ]);
    }

    protected function festEvent(): ?Event
    {
        return Event::published()->orderBy('start_date')->first();
    }

    /**
     * @return array<string, array<int, array>>
     */
    protected function groupSlots($sessions, array $days): array
    {
        $grid = [];

        foreach ($days as $day) {
            foreach (EventSession::SLOTS as $key => $label) {
                $grid[$day][$key] = [];
            }
        }

        foreach ($sessions as $session) {
            $date = $session->session_date?->toDateString();

            // Pre-event activity has its own section, not a grid cell.
            if ($date === null || ! isset($grid[$date])) {
                continue;
            }

            $grid[$date][$session->slot ?: 'allday'][] = $session;
        }

        return $grid;
    }

    /**
     * Same grid shape, embedded in the event page.
     */
    protected function buildSchedule(Event $event): array
    {
        $days = $event->scheduleDays();

        $sessions = $event->sessions()
            ->with(['module:id,code,name,category,access', 'venue:id,name,slug,capacity'])
            ->withSeatCounts()
            ->chronological()
            ->get();

        return [
            'days' => $days,
            'halls' => $event->venues()->get(),
            'slots' => $this->groupSlots($sessions, $days),
        ];
    }
}
