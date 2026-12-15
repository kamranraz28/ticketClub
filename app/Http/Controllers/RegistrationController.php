<?php

namespace App\Http\Controllers;

use App\Http\Requests\ApproveRegistrationRequest;
use App\Http\Requests\BulkImportRegistrationRequest;
use App\Http\Requests\RejectRegistrationRequest;
use App\Models\Event;
use App\Models\Ticket;
use App\Services\GuestRegistrationService;
use App\Services\RegistrationExportService;
use App\Services\RegistrationService;
use App\Support\TshirtSize;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class RegistrationController extends Controller
{
    private $registrationService;
    private $exportService;
    private $guests;

    public function __construct(
        RegistrationService $registrationService,
        RegistrationExportService $exportService,
        GuestRegistrationService $guests
    ) {
        $this->registrationService = $registrationService;
        $this->exportService = $exportService;
        $this->guests = $guests;
    }

    private function accessibleEventIds(Request $request): ?array
    {
        $user = $request->user();

        return $user?->isSuperAdmin() ? null : $user->accessibleEventIds();
    }

    private function accessibleEvents(Request $request)
    {
        return Event::query()
            ->when(! $request->user()->isSuperAdmin(), fn ($q) => $q->whereIn('id', $request->user()->accessibleEventIds()))
            ->orderByDesc('start_date');
    }

    public function index(Request $request): Response
    {
        abort_unless($request->user()->isAdmin(), 403);

        $filters = $request->only(['search', 'status', 'ticket_type', 'event_id', 'date_from', 'date_to']);
        $accessibleIds = $this->accessibleEventIds($request);

        if (! empty($filters['event_id']) && ! $request->user()->canManageEvent((int) $filters['event_id'])) {
            abort(403);
        }

        $filters['accessible_event_ids'] = $accessibleIds;

        return Inertia::render('Registrations/Index', [
            'registrations' => $this->registrationService->paginate($filters, $request->integer('per_page', 15)),
            'filters' => collect($filters)->except('accessible_event_ids')->all(),
            'stats' => $this->registrationService->getStats($accessibleIds),
            'events' => $this->accessibleEvents($request)->get(['id', 'title', 'start_date']),
        ]);
    }

    public function create(Request $request): Response
    {
        abort_unless($request->user()->isAdmin(), 403);

        $events = $this->accessibleEvents($request)
            ->with(['categoryPrices.category:id,name'])
            ->get()
            ->map(fn ($event) => [
                'id' => $event->id,
                'uuid' => $event->uuid,
                'title' => $event->title,
                'start_date' => $event->start_date,
                'categories' => $event->categoryPrices->map(fn ($row) => [
                    'id' => $row->guest_category_id,
                    'name' => $row->category?->name ?? 'Category',
                    'price' => (float) $row->price,
                ])->values(),
            ])
            ->values();

        return Inertia::render('Registrations/Create', [
            'events' => $events,
            'nationalities' => \App\Models\Nationality::ordered()->get(['code', 'name']),
            'tshirtSizes' => TshirtSize::options(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $event = Event::findOrFail($request->input('event_id'));

        if (! $request->user()->canManageEvent($event)) {
            abort(403);
        }

        $validated = $request->validate([
            'event_id' => ['required', 'integer', 'exists:events,id'],
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['required', 'string', 'max:20'],
            'nationality' => ['required', 'string', 'size:3', Rule::exists('nationalities', 'code')],
            'tshirt_size' => ['nullable', 'string', Rule::in(TshirtSize::options())],
            'guest_category_id' => ['nullable', 'integer', 'exists:guest_categories,id'],
        ]);

        $validated['ticket_type'] ??= 'general';
        $validated['admin_comp'] = true;

        try {
            $ticket = $this->guests->register($event, $validated);
        } catch (\RuntimeException $e) {
            return back()
                ->withInput()
                ->with('flash', ['error' => $e->getMessage()]);
        }

        \App\Jobs\SendTicketEmail::dispatch($ticket->uuid)->afterCommit();

        return redirect()
            ->route('tickets.show', $ticket->uuid)
            ->with('flash', ['success' => 'Registration created — ticket confirmed and emailed.']);
    }

    public function show(Request $request, string $uuid): Response
    {
        $ticket = $this->registrationService->find($uuid);

        if (!$ticket) {
            abort(404);
        }

        if (! $request->user()->canManageEvent((int) $ticket->event_id)) {
            abort(403);
        }

        $ticket->loadMissing([
            'event:id,title,start_date,end_date,venue_name,max_capacity,status',
            'customer',
            'guestCategory:id,name',
            'approver:id,name',
            'rejecter:id,name',
        ]);

        $actions = $this->registrationService->getActions($ticket);
        $waitingList = $ticket->event ? $this->registrationService->getWaitingList($ticket->event) : collect();

        return Inertia::render('Registrations/Show', [
            'registration' => $ticket,
            'actions' => $actions,
            'waitingList' => $waitingList,
        ]);
    }

    public function approve(ApproveRegistrationRequest $request, string $uuid): RedirectResponse
    {
        $ticket = $this->registrationService->find($uuid);

        if (!$ticket) {
            abort(404);
        }

        if (! $request->user()->canManageEvent((int) $ticket->event_id)) {
            abort(403);
        }

        try {
            $this->registrationService->approve($ticket, $request->input('notes'));
            return back()->with('flash', ['success' => 'Registration approved.']);
        } catch (\RuntimeException $e) {
            return back()->with('flash', ['error' => $e->getMessage()]);
        }
    }

    public function reject(RejectRegistrationRequest $request, string $uuid): RedirectResponse
    {
        $ticket = $this->registrationService->find($uuid);

        if (!$ticket) {
            abort(404);
        }

        if (! $request->user()->canManageEvent((int) $ticket->event_id)) {
            abort(403);
        }

        try {
            $this->registrationService->reject($ticket, $request->input('reason'), $request->input('notes'));
            return back()->with('flash', ['success' => 'Registration rejected.']);
        } catch (\RuntimeException $e) {
            return back()->with('flash', ['error' => $e->getMessage()]);
        }
    }

    public function cancel(Request $request, string $uuid): RedirectResponse
    {
        $ticket = $this->registrationService->find($uuid);

        if (!$ticket) {
            abort(404);
        }

        if (! $request->user()->canManageEvent((int) $ticket->event_id)) {
            abort(403);
        }

        $request->validate(['reason' => ['nullable', 'string', 'max:500']]);

        $this->registrationService->cancel($ticket, $request->input('reason'));

        return back()->with('flash', ['success' => 'Registration cancelled.']);
    }

    public function waitingList(Request $request, string $eventUuid): Response
    {
        $event = Event::where('uuid', $eventUuid)->firstOrFail();

        if (! $request->user()->canManageEvent($event)) {
            abort(403);
        }

        $waitingList = $this->registrationService->getWaitingList($event);

        return Inertia::render('Registrations/WaitingList', [
            'event' => $event->loadCount(['tickets as confirmed_count' => fn ($q) => $q->where('status', 'confirmed')]),
            'waitingList' => $waitingList,
        ]);
    }

    public function notifyWaitingList(Request $request, string $eventUuid): RedirectResponse
    {
        $event = Event::where('uuid', $eventUuid)->firstOrFail();

        if (! $request->user()->canManageEvent($event)) {
            abort(403);
        }

        $request->validate(['count' => ['required', 'integer', 'min:1', 'max:100']]);

        $notified = $this->registrationService->notifyFromWaitingList($event, $request->integer('count'));

        return back()->with('flash', ['success' => $notified->count() . ' waiting list entries notified.']);
    }

    public function import(BulkImportRegistrationRequest $request): RedirectResponse
    {
        $event = Event::findOrFail($request->input('event_id'));

        if (! $request->user()->canManageEvent($event)) {
            abort(403);
        }

        $file = $request->file('import_file');

        $registrations = $this->parseImportFile($file);

        try {
            $tickets = $this->registrationService->bulkImport($event, $registrations);
            return redirect()
                ->route('registrations.index')
                ->with('flash', ['success' => $tickets->count() . ' registrations imported successfully.']);
        } catch (\RuntimeException $e) {
            return back()->with('flash', ['error' => $e->getMessage()]);
        }
    }

    public function exportCsv(Request $request): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $filters = $request->only(['event_id', 'status', 'date_from', 'date_to']);
        $accessibleIds = $this->accessibleEventIds($request);

        if (! empty($filters['event_id']) && ! $request->user()->canManageEvent((int) $filters['event_id'])) {
            abort(403);
        }

        if ($accessibleIds !== null && empty($filters['event_id'])) {
            $filters['event_ids'] = $accessibleIds;
        }

        $csv = $this->exportService->toCsv($filters);

        return response()->streamDownload(function () use ($csv) {
            echo $csv;
        }, 'registrations-' . now()->format('Y-m-d') . '.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    public function importPage(Request $request): Response
    {
        return Inertia::render('Registrations/Import', [
            'events' => $this->accessibleEvents($request)->get(['id', 'uuid', 'title', 'start_date']),
        ]);
    }

    private function parseImportFile($file): array
    {
        $path = $file->getRealPath();
        $rows = array_map('str_getcsv', file($path));
        $header = array_shift($rows);
        $header = array_map('trim', $header);

        $registrations = [];
        foreach ($rows as $row) {
            if (count($row) !== count($header)) {
                continue;
            }
            $registrations[] = array_combine($header, $row);
        }

        return $registrations;
    }
}
