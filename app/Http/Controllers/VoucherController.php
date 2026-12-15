<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreVoucherRequest;
use App\Http\Requests\UpdateVoucherRequest;
use App\Models\Event;
use App\Models\GuestCategory;
use App\Models\Voucher;
use App\Services\VoucherService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VoucherController extends Controller
{
    private $voucherService;

    public function __construct(VoucherService $voucherService)
    {
        $this->voucherService = $voucherService;
    }

    private function ensureVoucherAccessible(Request $request, Voucher $voucher): void
    {
        $user = $request->user();
        if (! $user->isSuperAdmin() && ($voucher->event_id === null || ! $user->canManageEvent((int) $voucher->event_id))) {
            abort(403);
        }
    }

    private function accessibleEvents(Request $request)
    {
        return Event::query()
            ->when(! $request->user()->isSuperAdmin(), fn ($q) => $q->whereIn('id', $request->user()->accessibleEventIds()))
            ->orderByDesc('start_date');
    }

    private function eventOptions(Request $request): array
    {
        return $this->accessibleEvents($request)
            ->get(['id', 'uuid', 'title', 'start_date'])
            ->map(fn (Event $e) => [
                'id' => $e->id,
                'title' => $e->title,
                'start_date' => $e->start_date,
            ])
            ->all();
    }

    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user->isAdmin(), 403);

        $filters = $request->only(['search', 'status', 'event_id']);

        if (! empty($filters['event_id']) && ! $user->canManageEvent((int) $filters['event_id'])) {
            abort(403);
        }

        $accessibleIds = $user->isSuperAdmin() ? null : $user->accessibleEventIds();
        $filters['event_ids'] = $accessibleIds;

        return Inertia::render('Vouchers/Index', [
            'vouchers' => $this->voucherService->paginate($filters, $request->integer('per_page', 15)),
            'filters' => collect($filters)->except('event_ids')->all(),
            'events' => $this->eventOptions($request),
            'stats' => $this->voucherService->getStats($request->integer('event_id') ?: null, $accessibleIds),
        ]);
    }

    public function create(Request $request): Response
    {
        abort_unless($request->user()->isAdmin(), 403);

        $selectedEventId = $request->integer('event_id') ?: null;
        if ($selectedEventId && ! $request->user()->canManageEvent($selectedEventId)) {
            abort(403);
        }

        return Inertia::render('Vouchers/Create', [
            'events' => $this->eventOptions($request),
            'selectedEventId' => $selectedEventId,
            'guestCategories' => GuestCategory::active()->ordered()->get(['id', 'name']),
        ]);
    }

    public function store(StoreVoucherRequest $request): RedirectResponse
    {
        if (! $request->user()->canManageEvent((int) $request->input('event_id'))) {
            abort(403);
        }

        $voucher = $this->voucherService->create($request->validated());

        return redirect()
            ->route('vouchers.index')
            ->with('flash', ['success' => "Voucher {$voucher->code} created successfully."]);
    }

    public function edit(Request $request, Voucher $voucher): Response
    {
        $this->ensureVoucherAccessible($request, $voucher);

        return Inertia::render('Vouchers/Edit', [
            'voucher' => [
                'uuid' => $voucher->uuid,
                'event_id' => $voucher->event_id,
                'code' => $voucher->code,
                'description' => $voucher->description,
                'discount_percent' => $voucher->discount_percent,
                'max_uses' => $voucher->max_uses,
                'used_count' => $voucher->used_count,
                'starts_at' => $voucher->starts_at,
                'expires_at' => $voucher->expires_at,
                'is_active' => $voucher->is_active,
                'status' => $voucher->status,
                'emails' => $voucher->emails()->orderBy('email')->pluck('email')->all(),
                'category_ids' => $voucher->guestCategories()->pluck('guest_categories.id')->all(),
            ],
            'events' => $this->eventOptions($request),
            'guestCategories' => GuestCategory::active()->ordered()->get(['id', 'name']),
        ]);
    }

    public function update(UpdateVoucherRequest $request, Voucher $voucher): RedirectResponse
    {
        $this->ensureVoucherAccessible($request, $voucher);

        if ($request->filled('event_id') && ! $request->user()->canManageEvent((int) $request->input('event_id'))) {
            abort(403);
        }

        $this->voucherService->update($voucher, $request->validated());

        return redirect()
            ->route('vouchers.index')
            ->with('flash', ['success' => "Voucher {$voucher->code} updated successfully."]);
    }

    public function toggle(Request $request, Voucher $voucher): RedirectResponse
    {
        $this->ensureVoucherAccessible($request, $voucher);

        $voucher->update(['is_active' => ! $voucher->is_active]);

        return redirect()->back()->with('flash', [
            'success' => $voucher->is_active ? 'Voucher activated.' : 'Voucher deactivated.',
        ]);
    }

    public function emails(Request $request, Voucher $voucher): \Illuminate\Http\JsonResponse
    {
        $this->ensureVoucherAccessible($request, $voucher);

        return response()->json([
            'code' => $voucher->code,
            'emails' => $voucher->emails()->orderBy('email')->pluck('email')->all(),
        ]);
    }

    public function destroy(Request $request, Voucher $voucher): RedirectResponse
    {
        $this->ensureVoucherAccessible($request, $voucher);

        if ($voucher->used_count > 0) {
            return redirect()->back()->with('flash', [
                'error' => 'This voucher has already been used and cannot be deleted. Deactivate it instead.',
            ]);
        }

        $voucher->delete();

        return redirect()->route('vouchers.index')->with('flash', ['success' => 'Voucher deleted.']);
    }
}
