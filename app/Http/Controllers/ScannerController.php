<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreScannerRequest;
use App\Http\Requests\UpdateScannerRequest;
use App\Models\Event;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class ScannerController extends Controller
{
    private function accessibleEventIds(Request $request): ?array
    {
        $user = $request->user();

        return $user->isSuperAdmin() ? null : $user->accessibleEventIds();
    }

    private function eventOptions(Request $request)
    {
        return Event::query()
            ->when(! $request->user()->isSuperAdmin(), fn ($q) => $q->whereIn('id', $this->accessibleEventIds($request)))
            ->orderByDesc('start_date')
            ->get(['id', 'uuid', 'title', 'start_date', 'venue_name', 'status']);
    }

    private function ensureScannerAccessible(Request $request, User $scanner): void
    {
        $ids = $this->accessibleEventIds($request);
        if ($ids === null) {
            return;
        }

        if (! $scanner->assignedEvents()->whereIn('events.id', $ids)->exists()) {
            abort(403);
        }
    }

    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'status']);
        $roleId = Role::where('name', 'checkin-staff')->value('id');
        $accessibleIds = $this->accessibleEventIds($request);

        $baseQuery = fn () => User::query()
            ->where('role_id', $roleId)
            ->when($accessibleIds !== null, fn ($q) => $q->whereHas('assignedEvents', fn ($e) => $e->whereIn('events.id', $accessibleIds)));

        $query = $baseQuery()
            ->with(['assignedEvents:id,uuid,title,start_date,venue_name'])
            ->latest();

        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if (($filters['status'] ?? '') === 'active') {
            $query->where('is_active', true);
        } elseif (($filters['status'] ?? '') === 'inactive') {
            $query->where('is_active', false);
        }

        $scanners = $query->paginate($request->integer('per_page', 15))->withQueryString()
            ->through(function (User $scanner) use ($accessibleIds) {
                $events = $scanner->assignedEvents
                    ->when($accessibleIds !== null, fn ($c) => $c->whereIn('id', $accessibleIds))
                    ->values();

                return [
                    'uuid' => $scanner->uuid,
                    'name' => $scanner->name,
                    'email' => $scanner->email,
                    'phone' => $scanner->phone,
                    'is_active' => $scanner->is_active,
                    'last_login_at' => $scanner->last_login_at,
                    'events_count' => $events->count(),
                    'events' => $events->map(fn (Event $e) => [
                        'uuid' => $e->uuid,
                        'title' => $e->title,
                        'venue_name' => $e->venue_name,
                    ]),
                ];
            });

        return Inertia::render('Scanners/Index', [
            'scanners' => $scanners,
            'filters' => $filters,
            'stats' => [
                'total' => $baseQuery()->count(),
                'active' => $baseQuery()->where('is_active', true)->count(),
                'inactive' => $baseQuery()->where('is_active', false)->count(),
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('Scanners/Create', [
            'events' => $this->eventOptions($request),
        ]);
    }

    public function store(StoreScannerRequest $request): RedirectResponse
    {
        $roleId = Role::where('name', 'checkin-staff')->value('id');
        $accessibleIds = $this->accessibleEventIds($request);

        $scanner = DB::transaction(function () use ($request, $roleId, $accessibleIds) {
            $scanner = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
                'password' => Hash::make($request->password),
                'role_id' => $roleId,
                'is_active' => $request->boolean('is_active', true),
                'email_verified_at' => now(),
            ]);

            $scanner->assignedEvents()->sync($this->resolveEventIds($request, null, $accessibleIds));

            return $scanner;
        });

        return redirect()
            ->route('scanners.index')
            ->with('flash', ['success' => "Scanner {$scanner->name} created successfully."]);
    }

    public function edit(Request $request, User $scanner): Response
    {
        $this->ensureScannerAccessible($request, $scanner);

        $accessibleIds = $this->accessibleEventIds($request);
        $scanner->load('assignedEvents:id');

        $eventIds = $scanner->assignedEvents->pluck('id')
            ->when($accessibleIds !== null, fn ($c) => $c->filter(fn ($id) => in_array((int) $id, $accessibleIds, true)))
            ->values();

        return Inertia::render('Scanners/Edit', [
            'scanner' => [
                'uuid' => $scanner->uuid,
                'name' => $scanner->name,
                'email' => $scanner->email,
                'phone' => $scanner->phone,
                'is_active' => $scanner->is_active,
                'event_ids' => $eventIds,
            ],
            'events' => $this->eventOptions($request),
        ]);
    }

    public function update(UpdateScannerRequest $request, User $scanner): RedirectResponse
    {
        $this->ensureScannerAccessible($request, $scanner);
        $accessibleIds = $this->accessibleEventIds($request);

        DB::transaction(function () use ($request, $scanner, $accessibleIds) {
            $data = $request->only(['name', 'email', 'phone']);
            $data['is_active'] = $request->boolean('is_active', true);

            if ($request->filled('password')) {
                $data['password'] = Hash::make($request->password);
            }

            $scanner->update($data);

            $chosen = $this->resolveEventIds($request, $scanner, $accessibleIds);
            if ($accessibleIds !== null) {
                // Preserve assignments to events this manager cannot see.
                $otherAssignments = $scanner->assignedEvents()
                    ->pluck('events.id')
                    ->filter(fn ($id) => ! in_array((int) $id, $accessibleIds, true))
                    ->all();
                $chosen = array_values(array_unique(array_merge($chosen, $otherAssignments)));
            }

            $scanner->assignedEvents()->sync($chosen);
        });

        return redirect()
            ->route('scanners.index')
            ->with('flash', ['success' => "Scanner {$scanner->name} updated successfully."]);
    }

    private function resolveEventIds($request, ?User $scanner = null, ?array $accessibleIds = null): array
    {
        $ids = collect($request->input('event_ids', []))
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($ids !== []) {
            if ($accessibleIds !== null) {
                $disallowed = array_diff($ids, $accessibleIds);
                if ($disallowed !== []) {
                    throw ValidationException::withMessages([
                        'event_ids' => 'You can only assign events you manage.',
                    ]);
                }
            }

            return $ids;
        }

        if ($accessibleIds !== null) {
            if (count($accessibleIds) === 1) {
                return $accessibleIds;
            }

            if ($scanner) {
                $existing = $scanner->assignedEvents()
                    ->pluck('events.id')
                    ->map(fn ($id) => (int) $id)
                    ->filter(fn ($id) => in_array($id, $accessibleIds, true))
                    ->values()
                    ->all();

                if ($existing !== []) {
                    return $existing;
                }
            }
        } else {
            $all = Event::query()->pluck('id')->map(fn ($id) => (int) $id)->all();

            if (count($all) === 1) {
                return $all;
            }

            if ($scanner) {
                $existing = $scanner->assignedEvents()
                    ->pluck('events.id')
                    ->map(fn ($id) => (int) $id)
                    ->all();

                if ($existing !== []) {
                    return $existing;
                }
            }
        }

        throw ValidationException::withMessages([
            'event_ids' => 'Assign at least one event to this scanner.',
        ]);
    }

    public function toggle(Request $request, User $scanner): RedirectResponse
    {
        $this->ensureScannerAccessible($request, $scanner);

        $scanner->update(['is_active' => ! $scanner->is_active]);

        return redirect()->back()->with('flash', [
            'success' => $scanner->is_active ? 'Scanner activated.' : 'Scanner deactivated.',
        ]);
    }

    public function destroy(Request $request, User $scanner): RedirectResponse
    {
        $this->ensureScannerAccessible($request, $scanner);

        $scanner->delete();

        return redirect()->route('scanners.index')->with('flash', ['success' => 'Scanner deleted.']);
    }
}
