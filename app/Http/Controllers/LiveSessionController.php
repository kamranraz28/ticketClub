<?php

namespace App\Http\Controllers;

use App\Models\Event;
use App\Models\EventSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Running-now board.
 *
 * The admin picks an event, then a module, then one of its sessions, and
 * flips it live. The homepage "Now Showing" strip reads the same flags.
 * Several sessions may run at once (different halls); ending one never
 * touches the others.
 */
class LiveSessionController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Event::class);

        $events = Event::orderBy('start_date')
            ->get(['id', 'uuid', 'title', 'slug', 'start_date', 'status']);

        $event = $request->filled('event_uuid')
            ? Event::where('uuid', $request->input('event_uuid'))->first()
            : $events->firstWhere('status', 'published') ?? $events->first();

        $modules = $event
            ? $event->modules()->ordered()->with(['sessions' => fn ($q) => $q
                ->with('venue:id,name,short_name')
                ->chronological(),
            ])->get()
            : collect();

        $live = EventSession::live()
            ->with(['module:id,event_id,code,name,category', 'venue:id,name,short_name', 'event:id,uuid,title'])
            ->chronological()
            ->get();

        return Inertia::render('Running/Index', [
            'events' => $events,
            'activeEvent' => $event?->only(['id', 'uuid', 'title']),
            'modules' => $modules,
            'live' => $live,
            'canEdit' => $event ? Gate::allows('update', $event) : false,
        ]);
    }

    public function start(Request $request, int $session): RedirectResponse
    {
        $model = EventSession::findOrFail($session);
        $this->authorize('update', $model->event);

        if (! $model->is_live) {
            $model->update(['is_live' => true, 'live_started_at' => now()]);
        }

        return back()->with('flash', ['success' => "\"{$model->title}\" is now running."]);
    }

    /**
     * Flip several sessions live in one shot — parallel halls go on air
     * together. Every id must belong to the given event.
     */
    public function startMany(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'event_uuid' => ['required', 'string', 'exists:events,uuid'],
            'session_ids' => ['required', 'array', 'min:1', 'max:100'],
            'session_ids.*' => ['integer', 'exists:event_sessions,id'],
        ]);

        $event = Event::where('uuid', $validated['event_uuid'])->firstOrFail();
        $this->authorize('update', $event);

        $count = EventSession::where('event_id', $event->id)
            ->whereIn('id', $validated['session_ids'])
            ->where('is_live', false)
            ->update(['is_live' => true, 'live_started_at' => now()]);

        return back()->with('flash', [
            'success' => $count === 1 ? '1 session is now running.' : "{$count} sessions are now running.",
        ]);
    }

    public function end(int $session): RedirectResponse
    {
        $model = EventSession::findOrFail($session);
        $this->authorize('update', $model->event);

        $model->update(['is_live' => false, 'live_started_at' => null]);

        return back()->with('flash', ['success' => "\"{$model->title}\" is no longer running."]);
    }
}
