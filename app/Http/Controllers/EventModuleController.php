<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEventModuleRequest;
use App\Http\Requests\UpdateEventModuleRequest;
use App\Models\Event;
use App\Models\EventModule;
use App\Services\EventModuleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;

/**
 * Programme modules — the strands an event is built from.
 *
 * Mounted under an event because a module is meaningless on its own: its price
 * and seat limit are the defaults its rooms inherit, so the event is what gives
 * them meaning.
 */
class EventModuleController extends Controller
{
    public function __construct(private EventModuleService $modules)
    {
    }

    public function index(Request $request, string $uuid): Response
    {
        $event = $this->event($uuid);

        $this->authorize('view', $event);

        $modules = $event->modules()
            ->withSessionStats()
            ->with('guestCategories:id,name')
            ->get()
            ->map(fn (EventModule $module) => [
                ...$module->toArray(),
                'access_label' => $module->accessLabel(),
                'available_spots' => $module->availableSpots(),
                'is_full' => $module->isFull(),
                'seats_taken' => $module->seatsTaken(),
                'session_count' => $module->sessions->count(),
                'bookable_session_count' => $module->sessions->filter->isBookable()->count(),
                'guest_category_ids' => $module->guestCategories->pluck('id')->all(),
                'public_url' => route('modules.show', $module->slug),
            ]);

        return Inertia::render('Events/Modules', [
            'event' => $event->only(['id', 'uuid', 'title', 'slug', 'max_capacity', 'start_date', 'end_date', 'status']),
            'modules' => $modules,
            'stats' => $event->programmeStats(),
            'categories' => EventModule::CATEGORIES,
            'accessLevels' => EventModule::ACCESS_LEVELS,
            'guestCategories' => $event->categoryPrices()
                ->whereHas('category', fn ($q) => $q->where('is_active', true))
                ->with('category:id,name')
                ->get()
                ->map(fn ($row) => ['id' => $row->guest_category_id, 'name' => $row->category?->name])
                ->values(),
            'canEdit' => Gate::allows('update', $event),
        ]);
    }

    public function store(StoreEventModuleRequest $request, string $uuid): RedirectResponse
    {
        $event = $this->event($uuid);

        $module = $this->modules->create($event, $request->moduleAttributes());

        return back()->with('flash', ['success' => "Module \"{$module->name}\" added."]);
    }

    public function update(UpdateEventModuleRequest $request, string $uuid, int $module): RedirectResponse
    {
        $event = $this->event($uuid);

        $model = $this->modules->findOrFail($event, $module);

        $this->modules->update($model, $request->moduleAttributes());

        return back()->with('flash', ['success' => "Module \"{$model->fresh()->name}\" updated."]);
    }

    public function destroy(Request $request, string $uuid, int $module): RedirectResponse
    {
        $event = $this->event($uuid);

        $model = $this->modules->findOrFail($event, $module);

        $this->authorize('delete', $model);

        $name = $model->name;

        try {
            $this->modules->delete($model);
        } catch (RuntimeException $e) {
            return back()->with('flash', ['error' => $e->getMessage()]);
        }

        return back()->with('flash', ['success' => "Module \"{$name}\" removed."]);
    }

    public function reorder(Request $request, string $uuid): RedirectResponse
    {
        $event = $this->event($uuid);

        $this->authorize('update', $event);

        $request->validate([
            'order' => ['required', 'array'],
            'order.*' => ['required', 'integer', Rule::exists('event_modules', 'id')],
        ]);

        $this->modules->reorder($event, $request->input('order'));

        return back()->with('flash', ['success' => 'Module order saved.']);
    }

    private function event(string $uuid): Event
    {
        return Event::where('uuid', $uuid)->firstOrFail();
    }
}
