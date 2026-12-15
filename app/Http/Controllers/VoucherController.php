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

    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'status', 'event_id']);

        return Inertia::render('Vouchers/Index', [
            'vouchers' => $this->voucherService->paginate($filters, $request->integer('per_page', 15)),
            'filters' => $filters,
            'events' => $this->eventOptions(),
            'stats' => $this->voucherService->getStats($request->integer('event_id') ?: null),
        ]);
    }

    public function create(Request $request): Response
    {
        return Inertia::render('Vouchers/Create', [
            'events' => $this->eventOptions(),
            'selectedEventId' => $request->integer('event_id') ?: null,
            'guestCategories' => GuestCategory::active()->ordered()->get(['id', 'name']),
        ]);
    }

    public function store(StoreVoucherRequest $request): RedirectResponse
    {
        $voucher = $this->voucherService->create($request->validated());

        return redirect()
            ->route('vouchers.index')
            ->with('flash', ['success' => "Voucher {$voucher->code} created successfully."]);
    }

    public function edit(Voucher $voucher): Response
    {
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
            'events' => $this->eventOptions(),
            'guestCategories' => GuestCategory::active()->ordered()->get(['id', 'name']),
        ]);
    }

    public function update(UpdateVoucherRequest $request, Voucher $voucher): RedirectResponse
    {
        $this->voucherService->update($voucher, $request->validated());

        return redirect()
            ->route('vouchers.index')
            ->with('flash', ['success' => "Voucher {$voucher->code} updated successfully."]);
    }

    public function toggle(Voucher $voucher): RedirectResponse
    {
        $voucher->update(['is_active' => ! $voucher->is_active]);

        return redirect()->back()->with('flash', [
            'success' => $voucher->is_active ? 'Voucher activated.' : 'Voucher deactivated.',
        ]);
    }

    public function emails(Voucher $voucher): \Illuminate\Http\JsonResponse
    {
        return response()->json([
            'code' => $voucher->code,
            'emails' => $voucher->emails()->orderBy('email')->pluck('email')->all(),
        ]);
    }

    public function destroy(Voucher $voucher): RedirectResponse
    {
        if ($voucher->used_count > 0) {
            return redirect()->back()->with('flash', [
                'error' => 'This voucher has already been used and cannot be deleted. Deactivate it instead.',
            ]);
        }

        $voucher->delete();

        return redirect()->route('vouchers.index')->with('flash', ['success' => 'Voucher deleted.']);
    }

    private function eventOptions(): array
    {
        return Event::orderByDesc('start_date')
            ->get(['id', 'uuid', 'title', 'start_date'])
            ->map(fn (Event $e) => [
                'id' => $e->id,
                'title' => $e->title,
                'start_date' => $e->start_date,
            ])
            ->all();
    }
}
