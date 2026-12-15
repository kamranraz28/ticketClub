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

    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'status', 'ticket_type', 'event_id', 'date_from', 'date_to']);

        return Inertia::render('Registrations/Index', [
            'registrations' => $this->registrationService->paginate($filters, $request->integer('per_page', 15)),
            'filters' => $filters,
            'stats' => $this->registrationService->getStats(),
            'events' => \App\Models\Event::select('id', 'title', 'start_date')->published()->latest('start_date')->get(),
        ]);
    }

    /**
     * Direct admin registration: name, email, phone, nationality, modules
     * and schedules — no payment or voucher. The ticket confirms
     * instantly and is emailed to the address given.
     */
    public function create(): Response
    {
        $events = \App\Models\Event::with([
                'modules' => fn ($q) => $q->bookable()->ordered(),
                'sessions' => fn ($q) => $q->withSeatCounts()->chronological()->with('module', 'venue'),
            ])
            ->published()
            ->latest('start_date')
            ->get()
            ->map(fn ($event) => [
                'id' => $event->id,
                'uuid' => $event->uuid,
                'title' => $event->title,
                'start_date' => $event->start_date,
                'modules' => $event->modules->map(fn ($m) => [
                    'id' => $m->id,
                    'code' => $m->code,
                    'name' => $m->name,
                    'access' => $m->access,
                ])->values(),
                'sessions' => $event->sessions->map(fn ($s) => [
                    'id' => $s->id,
                    'module_id' => $s->module_id,
                    'title' => $s->title,
                    'session_date' => $s->session_date,
                    'start_time' => $s->start_time,
                    'end_time' => $s->end_time,
                    'hall' => $s->roomLabel(),
                    'effective_access' => $s->effectiveAccess(),
                    'is_full' => $s->isFull(),
                    'seats_left' => $s->seatsLeft(),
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

        $validated = $request->validate([
            'event_id' => ['required', 'integer', 'exists:events,id'],
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['required', 'string', 'max:20'],
            'nationality' => ['required', 'string', 'size:3', Rule::exists('nationalities', 'code')],
            'tshirt_size' => ['nullable', 'string', Rule::in(TshirtSize::options())],
            'event_session_id' => ['nullable', 'integer', 'exists:event_sessions,id'],
            'session_ids' => ['nullable', 'array'],
            'session_ids.*' => ['integer', 'exists:event_sessions,id'],
            'module_ids' => ['nullable', 'array'],
            'module_ids.*' => ['integer', 'exists:event_modules,id'],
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

    public function show(string $uuid): Response
    {
        $ticket = $this->registrationService->find($uuid);

        if (!$ticket) {
            abort(404);
        }

        $ticket->loadMissing([
            'event:id,title,start_date,end_date,venue_name,max_capacity,status',
            'customer',
            'session',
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

        $request->validate(['reason' => ['nullable', 'string', 'max:500']]);

        $this->registrationService->cancel($ticket, $request->input('reason'));

        return back()->with('flash', ['success' => 'Registration cancelled.']);
    }

    public function waitingList(string $eventUuid): Response
    {
        $event = Event::where('uuid', $eventUuid)->firstOrFail();
        $waitingList = $this->registrationService->getWaitingList($event);

        return Inertia::render('Registrations/WaitingList', [
            'event' => $event->loadCount(['tickets as confirmed_count' => fn ($q) => $q->where('status', 'confirmed')]),
            'waitingList' => $waitingList,
        ]);
    }

    public function notifyWaitingList(Request $request, string $eventUuid): RedirectResponse
    {
        $event = Event::where('uuid', $eventUuid)->firstOrFail();

        $request->validate(['count' => ['required', 'integer', 'min:1', 'max:100']]);

        $notified = $this->registrationService->notifyFromWaitingList($event, $request->integer('count'));

        return back()->with('flash', ['success' => $notified->count() . ' waiting list entries notified.']);
    }

    public function import(BulkImportRegistrationRequest $request): RedirectResponse
    {
        $event = Event::findOrFail($request->input('event_id'));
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
        $csv = $this->exportService->toCsv($filters);

        return response()->streamDownload(function () use ($csv) {
            echo $csv;
        }, 'registrations-' . now()->format('Y-m-d') . '.csv', [
            'Content-Type' => 'text/csv',
        ]);
    }

    public function importPage(): Response
    {
        return Inertia::render('Registrations/Import', [
            'events' => \App\Models\Event::select('id', 'uuid', 'title', 'start_date')
                ->published()
                ->latest('start_date')
                ->get(),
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
