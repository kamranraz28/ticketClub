<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Http\Request;
use Inertia\Inertia;

class PublicController extends Controller
{
    public function home()
    {
        $events = Event::published()
            ->with(['categoryPrices.category:id,name,slug'])
            ->withCount(['tickets as confirmed_count' => fn ($q) => $q->whereIn('status', ['confirmed', 'reserved'])])
            ->where('end_date', '>=', now()->subDay())
            ->orderBy('start_date')
            ->limit(6)
            ->get();

        return Inertia::render('Welcome', [
            'featuredEvents' => $events,
        ]);
    }

    public function events(Request $request)
    {
        $events = Event::published()
            ->with(['categoryPrices.category:id,name,slug'])
            ->withCount(['tickets as confirmed_count' => fn ($q) => $q->whereIn('status', ['confirmed', 'reserved'])])
            ->when($request->search, fn ($q, $s) => $q->search($s))
            ->when($request->event_type, fn ($q, $t) => $q->byType($t))
            ->when($request->date_from, fn ($q, $d) => $q->byDateRange($d, $request->date_to))
            ->orderBy('start_date')
            ->paginate(12)
            ->withQueryString();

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
                'categoryPrices.category:id,name,slug,sort_order',
                'gallery',
                'creator:id,name',
            ])
            ->withCount(['tickets as confirmed_count' => fn ($q) => $q->whereIn('status', ['confirmed', 'reserved'])])
            ->where('uuid', $uuid)
            ->firstOrFail();

        return Inertia::render('Public/EventDetail', [
            'event' => $event,
            'isFull' => $event->isFull(),
            'availableSpots' => $event->availableSpots(),
        ]);
    }
}
