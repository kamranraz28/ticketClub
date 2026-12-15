<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEventSessionRequest;
use App\Http\Requests\UpdateEventSessionRequest;
use App\Models\Event;
use App\Models\EventModule;
use App\Models\EventSession;
use App\Models\Venue;
use App\Services\EventSessionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

/**
 * The schedule editor — every bookable room in an event.
 *
 * The page is the admin twin of the public /schedule grid: same day tabs, same
 * hall rows, same slot columns, so what the organiser arranges here is exactly
 * what an attendee sees. The difference is that every cell is editable.
 */
class EventSessionController extends Controller
{
    public function __construct(private EventSessionService $sessions)
    {
    }

    public function index(Request $request, string $uuid): Response
    {
        $event = $this->event($uuid);

        $this->authorize('view', $event);

        $grid = $this->sessions->grid($event);

        return Inertia::render('Events/Schedule', [
            'event' => $event->only(['id', 'uuid', 'title', 'slug', 'start_date', 'end_date', 'status', 'max_capacity']),
            'days' => $grid['days'],
            'halls' => $grid['halls'],
            'rows' => $grid['rows'],
            'unscheduled' => $grid['unscheduled'],
            'preEvent' => $event->preEventSessions(),
            'modules' => $event->modules()->get(),
            'venues' => Venue::orderBy('sort_order')->orderBy('name')->get(),
            'slots' => EventSession::SLOTS,
            'accessLevels' => EventModule::ACCESS_LEVELS,
            'stats' => $event->programmeStats(),
            'canEdit' => Gate::allows('update', $event),
        ]);
    }

    public function store(StoreEventSessionRequest $request, string $uuid): RedirectResponse
    {
        $event = $this->event($uuid);

        try {
            $session = $this->sessions->create($event, $request->sessionAttributes());
        } catch (RuntimeException $e) {
            return back()->with('flash', ['error' => $e->getMessage()])->withInput();
        }

        return back()->with('flash', ['success' => "\"{$session->title}\" added to the programme."]);
    }

    /**
     * Bulk add — one room per row, all sharing the day/slot/hall the admin
     * picked in the "add block" panel.
     */
    public function storeMany(Request $request, string $uuid): RedirectResponse
    {
        $event = $this->event($uuid);

        $this->authorize('update', $event);

        $validated = $request->validate([
            'module_id' => ['nullable', Rule::exists('event_modules', 'id')->where(fn ($q) => $q->where('event_id', $event->id))],
            'venue_id' => ['nullable', Rule::exists('venues', 'id')],
            'session_date' => ['required', 'date'],
            'slot' => ['nullable', Rule::in(array_keys(EventSession::SLOTS))],
            'start_time' => ['required', 'date'],
            'end_time' => ['required', 'date', 'after:start_time'],
            'access' => ['nullable', Rule::in(array_keys(EventModule::ACCESS_LEVELS))],
            'titles' => ['required', 'array', 'min:1', 'max:40'],
            'titles.*' => ['required', 'string', 'max:255'],
        ], [
            'titles.required' => 'Add at least one room title.',
        ]);

        $shared = collect($validated)->except('titles')->all();

        // The bulk panel posts bare wall-clock times, same as the single form.
        $shared = $this->combineDateAndTime($shared, $request);

        $rows = collect($validated['titles'])
            ->map(fn (string $title) => [...$shared, 'title' => $title])
            ->all();

        try {
            $created = $this->sessions->createMany($event, $rows);
        } catch (RuntimeException $e) {
            return back()->with('flash', ['error' => $e->getMessage()])->withInput();
        }

        return back()->with('flash', [
            'success' => $created->count() === 1
                ? "\"{$created->first()->title}\" added to the programme."
                : $created->count() . ' rooms added to the programme.',
        ]);
    }

    public function update(UpdateEventSessionRequest $request, string $uuid, int $session): RedirectResponse
    {
        $event = $this->event($uuid);

        $model = $this->sessions->findOrFail($event, $session);

        try {
            $this->sessions->update($model, $request->sessionAttributes());
        } catch (RuntimeException $e) {
            return back()->with('flash', ['error' => $e->getMessage()])->withInput();
        }

        return back()->with('flash', ['success' => "\"{$model->fresh()->title}\" updated."]);
    }

    public function destroy(Request $request, string $uuid, int $session): RedirectResponse
    {
        $event = $this->event($uuid);

        $model = $this->sessions->findOrFail($event, $session);

        $this->authorize('delete', $model);

        $title = $model->title;

        try {
            $this->sessions->delete($model);
        } catch (RuntimeException $e) {
            return back()->with('flash', ['error' => $e->getMessage()]);
        }

        return back()->with('flash', ['success' => "\"{$title}\" removed from the programme."]);
    }

    public function reorder(Request $request, string $uuid): RedirectResponse
    {
        $event = $this->event($uuid);

        $this->authorize('update', $event);

        $request->validate([
            'order' => ['required', 'array'],
            'order.*' => ['required', 'integer', Rule::exists('event_sessions', 'id')],
        ]);

        $this->sessions->reorder($event, $request->input('order'));

        return back()->with('flash', ['success' => 'Programme order saved.']);
    }

    private function event(string $uuid): Event
    {
        return Event::where('uuid', $uuid)->firstOrFail();
    }

    /**
     * Merge the posted day with the posted wall-clock times.
     */
    private function combineDateAndTime(array $data, Request $request): array
    {
        $date = trim((string) ($data['session_date'] ?? ''));

        if ($date === '') {
            return $data;
        }

        foreach (['start_time', 'end_time'] as $key) {
            $value = trim((string) $request->input($key, ''));

            if ($value !== '' && preg_match('/(\d{2}):(\d{2})(?::(\d{2}))?/', $value, $m) === 1) {
                $data[$key] = $date . ' ' . $m[1] . ':' . $m[2] . ':' . ($m[3] ?? '00');
            }
        }

        if (blank($data['slot'] ?? null) && ! empty($data['start_time'])) {
            $data['slot'] = $this->inferSlot($data['start_time']);
        }

        return $data;
    }

    private function inferSlot(string $startTime): string
    {
        $hour = (int) date('H', strtotime($startTime));

        return match (true) {
            $hour < 12 => 'morning',
            $hour < 17 => 'afternoon',
            default => 'evening',
        };
    }
}
