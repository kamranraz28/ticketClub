<?php

namespace App\Http\Controllers;

use App\Http\Requests\GalleryUploadRequest;
use App\Http\Requests\StoreEventRequest;
use App\Http\Requests\UpdateEventRequest;
use App\Models\Event;
use App\Models\GuestCategory;
use App\Services\EventService;
use App\Services\FileStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class EventController extends Controller
{
    private $eventService;
    private $storageService;

    public function __construct(EventService $eventService, FileStorageService $storageService)
    {
        $this->eventService = $eventService;
        $this->storageService = $storageService;
    }

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Event::class);

        $user = $request->user();
        $filters = $request->only(['search', 'status', 'event_type', 'date_from', 'date_to']);

        $events = $this->eventService->paginate(
            [...$filters, 'accessible_to' => $user],
            $request->integer('per_page', 15)
        );

        $scoped = Event::query()->accessibleTo($user);

        return Inertia::render('Events/Index', [
            'events' => $events,
            'filters' => $filters,
            'canCreate' => $user->canCreateEvent(),
            'stats' => [
                'total' => (clone $scoped)->count(),
                'published' => (clone $scoped)->where('status', 'published')->count(),
                'draft' => (clone $scoped)->where('status', 'draft')->count(),
                'upcoming' => (clone $scoped)->upcoming()->count(),
            ],
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Event::class);

        return Inertia::render('Events/Create', [
            'guestCategories' => GuestCategory::active()->ordered()->get(['id', 'name', 'slug']),
        ]);
    }

    public function store(StoreEventRequest $request): RedirectResponse
    {
        $event = $this->eventService->create(
            $request->validated(),
            $request->file('banner_image'),
            $request->file('ticket_template'),
        );

        return redirect()
            ->route('events.show', $event)
            ->with('flash', ['success' => 'Event created successfully.']);
    }

    public function show(string $uuid): Response
    {
        $event = $this->eventService->find($uuid);

        if (!$event) {
            abort(404);
        }

        $this->authorize('view', $event);

        return Inertia::render('Events/Show', [
            'event' => $event->loadMissing([
                'creator:id,name,email',
                'gallery',
                'categoryPrices.category:id,name,slug',
            ])
                ->loadCount(['tickets as confirmed_tickets' => fn ($q) => $q->where('status', 'confirmed')])
                ->loadCount(['tickets as total_tickets'])
                ->loadCount(['tickets as checked_in_count' => fn ($q) => $q->where('status', 'redeemed')]),
            'stats' => [
                'revenue' => (float) $event->tickets()->whereIn('status', ['confirmed', 'redeemed'])->sum('price'),
                'vouchers' => $event->vouchers()->count(),
                'scanners' => $event->scanners()->count(),
                'vouchers_active' => $event->vouchers()->where('is_active', true)->count(),
            ],
            'canEdit' => \Illuminate\Support\Facades\Gate::allows('update', $event),
        ]);
    }

    public function edit(string $uuid): Response
    {
        $event = $this->eventService->find($uuid);

        if (!$event) {
            abort(404);
        }

        $this->authorize('update', $event);

        return Inertia::render('Events/Edit', [
            'event' => $event->loadMissing(['gallery', 'categoryPrices.category']),
            'guestCategories' => GuestCategory::active()->ordered()->get(['id', 'name', 'slug']),
        ]);
    }

    public function update(UpdateEventRequest $request, string $uuid): RedirectResponse
    {
        $event = $this->eventService->find($uuid);

        if (!$event) {
            abort(404);
        }

        $this->eventService->update($event, $request->validated(), $request->file('banner_image'));

        return redirect()
            ->route('events.show', $event)
            ->with('flash', ['success' => 'Event updated successfully.']);
    }

    public function destroy(string $uuid): RedirectResponse
    {
        $event = $this->eventService->find($uuid);

        if (!$event) {
            abort(404);
        }

        $this->authorize('delete', $event);

        $this->eventService->delete($event);

        return redirect()
            ->route('events.index')
            ->with('flash', ['success' => 'Event deleted successfully.']);
    }

    public function publish(string $uuid): RedirectResponse
    {
        $event = $this->eventService->find($uuid);

        if (!$event) {
            abort(404);
        }

        $this->authorize('publish', $event);

        try {
            $this->eventService->publish($event);
            return back()->with('flash', ['success' => 'Event published successfully.']);
        } catch (\RuntimeException $e) {
            return back()->with('flash', ['error' => $e->getMessage()]);
        }
    }

    public function cancel(string $uuid): RedirectResponse
    {
        $event = $this->eventService->find($uuid);

        if (!$event) {
            abort(404);
        }

        $this->authorize('cancel', $event);

        try {
            $this->eventService->cancel($event);
            return back()->with('flash', ['success' => 'Event cancelled successfully.']);
        } catch (\RuntimeException $e) {
            return back()->with('flash', ['error' => $e->getMessage()]);
        }
    }

    public function duplicate(string $uuid): RedirectResponse
    {
        $event = $this->eventService->find($uuid);

        if (!$event) {
            abort(404);
        }

        $this->authorize('create', Event::class);

        $duplicate = $this->eventService->duplicate($event);

        return redirect()
            ->route('events.edit', $duplicate)
            ->with('flash', ['success' => 'Event duplicated successfully.']);
    }

    public function uploadGallery(GalleryUploadRequest $request, string $uuid): RedirectResponse
    {
        $event = $this->eventService->find($uuid);

        if (!$event) {
            abort(404);
        }

        $this->authorize('update', $event);

        $this->eventService->addToGallery($event, $request->file('image'), $request->input('caption'));

        return back()->with('flash', ['success' => 'Image added to gallery.']);
    }

    public function deleteGalleryImage(string $uuid, int $galleryId): RedirectResponse
    {
        $event = $this->eventService->find($uuid);

        if (!$event) {
            abort(404);
        }

        $this->authorize('update', $event);

        $this->eventService->removeFromGallery($event, $galleryId);

        return back()->with('flash', ['success' => 'Image removed from gallery.']);
    }

    public function reorderGallery(Request $request, string $uuid): RedirectResponse
    {
        $event = $this->eventService->find($uuid);

        if (!$event) {
            abort(404);
        }

        $this->authorize('update', $event);

        $request->validate([
            'order' => ['required', 'array'],
            'order.*' => ['required', 'integer', 'exists:event_galleries,id'],
        ]);

        $this->eventService->reorderGallery($event, $request->input('order'));

        return back()->with('flash', ['success' => 'Gallery reordered.']);
    }

    public function uploadTicketTemplate(Request $request, string $uuid): RedirectResponse
    {
        $event = $this->eventService->find($uuid);

        if (!$event) {
            abort(404);
        }

        $this->authorize('update', $event);

        $request->validate([
            'template' => ['required', 'file', 'mimes:pdf', 'max:5120'],
            'qr_x' => ['nullable', 'numeric', 'min:0', 'max:500'],
            'qr_y' => ['nullable', 'numeric', 'min:0', 'max:500'],
            'qr_size' => ['nullable', 'numeric', 'min:10', 'max:150'],
        ]);

        if ($event->ticket_template_path) {
            $this->storageService->delete($event->ticket_template_path);
        }

        $path = $this->storageService->upload($request->file('template'), 'events/templates', "event-{$event->uuid}-ticket-template");

        $event->update([
            'ticket_template_path' => $path,
            'qr_x' => $request->input('qr_x'),
            'qr_y' => $request->input('qr_y'),
            'qr_size' => $request->input('qr_size', 40),
        ]);

        return back()->with('flash', ['success' => 'Ticket template uploaded.']);
    }

    public function deleteTicketTemplate(string $uuid): RedirectResponse
    {
        $event = $this->eventService->find($uuid);

        if (!$event) {
            abort(404);
        }

        $this->authorize('update', $event);

        if ($event->ticket_template_path) {
            $this->storageService->delete($event->ticket_template_path);
        }

        $event->update(['ticket_template_path' => null]);

        return back()->with('flash', ['success' => 'Ticket template removed.']);
    }

    public function updateQrPosition(Request $request, string $uuid): RedirectResponse
    {
        $event = $this->eventService->find($uuid);

        if (!$event) {
            abort(404);
        }

        $this->authorize('update', $event);

        $validated = $request->validate([
            'qr_x' => ['required', 'numeric', 'min:0', 'max:500'],
            'qr_y' => ['required', 'numeric', 'min:0', 'max:500'],
            'qr_size' => ['required', 'numeric', 'min:10', 'max:150'],
        ]);

        $event->update($validated);

        return back()->with('flash', ['success' => 'QR position saved.']);
    }
}
