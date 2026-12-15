<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreVenueRequest;
use App\Http\Requests\UpdateVenueRequest;
use App\Models\Venue;
use App\Services\VenueService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

/**
 * The shared hall / room list.
 *
 * Global rather than per event: BCFCC's hall of fame is the same room for every
 * event held there, and a session points at one via venue_id. The public
 * /venues page reads the same rows.
 */
class VenueController extends Controller
{
    public function __construct(private VenueService $venues)
    {
    }

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Venue::class);

        $venues = Venue::query()
            ->withCount([
                'sessions',
                // Aliased with the _count suffix by hand: withCount() uses an
                // "as" alias verbatim, and the page reads bookable_sessions_count.
                'sessions as bookable_sessions_count' => fn ($q) => $q->bookable(),
            ])
            ->when($request->filled('search'), fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', "%{$request->input('search')}%")
                ->orWhere('short_name', 'like', "%{$request->input('search')}%")
                ->orWhere('primary_allocation', 'like', "%{$request->input('search')}%")))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return Inertia::render('Rooms/Index', [
            'venues' => $this->withUsage($venues),
            'filters' => $request->only('search'),
            'canEdit' => Gate::allows('create', Venue::class),
        ]);
    }

    /**
     * Per-hall occupancy and "in use by" columns.
     *
     * Two grouped queries for the whole list rather than two per row: the hall
     * list is shared reference data, so it is small and long-lived, and the
     * admin lands on this page every time they touch the schedule.
     */
    private function withUsage(Collection $venues): SupportCollection
    {
        if ($venues->isEmpty()) {
            return $venues;
        }

        $ids = $venues->pluck('id');

        $tickets = DB::table('event_sessions')
            ->join('tickets', 'tickets.event_session_id', '=', 'event_sessions.id')
            ->whereIn('tickets.status', ['confirmed', 'reserved'])
            ->whereIn('event_sessions.venue_id', $ids)
            ->groupBy('event_sessions.venue_id')
            ->selectRaw('event_sessions.venue_id as venue_id, count(*) as tickets_sold')
            ->pluck('tickets_sold', 'venue_id');

        // Qualified: the join table is event_sessions, which has an `id` of its
        // own, so a bare ['id', ...] select is ambiguous.
        $events = DB::table('event_sessions')
            ->join('events', 'events.id', '=', 'event_sessions.event_id')
            ->whereNull('events.deleted_at')
            ->whereIn('event_sessions.venue_id', $ids)
            ->distinct()
            ->orderBy('events.title')
            ->get(['event_sessions.venue_id as venue_id', 'events.id', 'events.uuid', 'events.title'])
            ->groupBy('venue_id');

        return $venues->map(fn (Venue $venue) => [
            ...$venue->toArray(),
            'events' => ($events->get($venue->id) ?? collect())
                ->map(fn ($event) => [
                    'id' => $event->id,
                    'uuid' => $event->uuid,
                    'title' => $event->title,
                ])
                ->values()
                ->all(),
            'tickets_sold' => (int) ($tickets[$venue->id] ?? 0),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Venue::class);

        return Inertia::render('Rooms/Edit', [
            'venue' => null,
            'maxSortOrder' => (int) (Venue::max('sort_order') ?? -1) + 1,
        ]);
    }

    public function store(StoreVenueRequest $request): RedirectResponse
    {
        $venue = $this->venues->create($request->venueAttributes());

        return redirect()
            ->route('rooms.index')
            ->with('flash', ['success' => "\"{$venue->displayName()}\" added to the room list."]);
    }

    public function edit(Venue $venue): Response
    {
        $this->authorize('update', $venue);

        return Inertia::render('Rooms/Edit', [
            'venue' => $venue,
            'maxSortOrder' => (int) (Venue::max('sort_order') ?? -1) + 1,
        ]);
    }

    public function update(UpdateVenueRequest $request, Venue $venue): RedirectResponse
    {
        try {
            $this->venues->update($venue, $request->venueAttributes());
        } catch (RuntimeException $e) {
            return back()->with('flash', ['error' => $e->getMessage()])->withInput();
        }

        return redirect()
            ->route('rooms.index')
            ->with('flash', ['success' => "\"{$venue->fresh()->displayName()}\" updated."]);
    }

    public function destroy(Request $request, Venue $venue): RedirectResponse
    {
        $this->authorize('delete', $venue);

        $name = $venue->displayName();

        try {
            $this->venues->delete($venue);
        } catch (RuntimeException $e) {
            return back()->with('flash', ['error' => $e->getMessage()]);
        }

        return back()->with('flash', ['success' => "\"{$name}\" removed from the room list."]);
    }

    public function reorder(Request $request): RedirectResponse
    {
        $this->authorize('reorder', Venue::class);

        $request->validate([
            'order' => ['required', 'array'],
            'order.*' => ['required', 'string', Rule::exists('venues', 'slug')],
        ]);

        $this->venues->reorder($request->input('order'));

        return back()->with('flash', ['success' => 'Room order saved.']);
    }
}
