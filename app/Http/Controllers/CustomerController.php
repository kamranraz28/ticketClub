<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreCustomerRequest;
use App\Http\Requests\UpdateCustomerRequest;
use App\Models\Customer;
use App\Services\CustomerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    private $customerService;

    public function __construct(CustomerService $customerService)
    {
        $this->customerService = $customerService;
    }

    private function canAccessCustomer(Request $request, Customer $customer): bool
    {
        $user = $request->user();

        if (! $user) {
            return false;
        }

        if ($user->isSuperAdmin()) {
            return true;
        }

        return $customer->tickets()
            ->whereIn('event_id', $user->accessibleEventIds())
            ->exists();
    }

    public function index(Request $request): Response
    {
        $user = $request->user();
        abort_unless($user->isAdmin(), 403);

        $filters = $request->only(['search', 'status', 'document_type', 'nationality', 'date_from', 'date_to']);
        $accessibleIds = $user->isSuperAdmin() ? null : $user->accessibleEventIds();
        $filters['accessible_event_ids'] = $accessibleIds;

        return Inertia::render('Customers/Index', [
            'customers' => $this->customerService->paginate($filters, $request->integer('per_page', 15)),
            'filters' => collect($filters)->except('accessible_event_ids')->all(),
            'stats' => $this->customerService->getStats($accessibleIds),
            'nationalities' => \App\Models\Nationality::ordered()->get(['code', 'name']),
        ]);
    }

    public function create(): Response
    {
        if (! request()->user()?->isSuperAdmin()) {
            abort(403);
        }

        return Inertia::render('Customers/Create', [
            'nationalities' => \App\Models\Nationality::ordered()->get(['code', 'name']),
        ]);
    }

    public function store(StoreCustomerRequest $request): RedirectResponse
    {
        if (! $request->user()->isSuperAdmin()) {
            abort(403);
        }

        $customer = $this->customerService->create($request->validated());

        return redirect()
            ->route('customers.show', $customer)
            ->with('flash', ['success' => 'Customer created successfully.']);
    }

    public function show(Request $request, string $uuid): Response
    {
        $customer = $this->customerService->find($uuid);

        if (!$customer) {
            abort(404);
        }

        if (! $this->canAccessCustomer($request, $customer)) {
            abort(403);
        }

        $customer->loadMissing(['user', 'tickets' => function ($q) {
            $q->latest()->take(5);
        }]);

        $duplicates = $this->customerService->findDuplicates($customer);

        return Inertia::render('Customers/Show', [
            'customer' => $customer,
            'duplicates' => $duplicates,
            'nationalities' => \App\Models\Nationality::ordered()->get(['code', 'name']),
        ]);
    }

    public function edit(Request $request, string $uuid): Response
    {
        $customer = $this->customerService->find($uuid);

        if (!$customer) {
            abort(404);
        }

        if (! $this->canAccessCustomer($request, $customer)) {
            abort(403);
        }

        $this->authorize('update', $customer);

        return Inertia::render('Customers/Edit', [
            'customer' => $customer,
            'nationalities' => \App\Models\Nationality::ordered()->get(['code', 'name']),
        ]);
    }

    public function update(UpdateCustomerRequest $request, string $uuid): RedirectResponse
    {
        $customer = $this->customerService->find($uuid);

        if (!$customer) {
            abort(404);
        }

        if (! $this->canAccessCustomer($request, $customer)) {
            abort(403);
        }

        $this->customerService->update($customer, $request->validated());

        return redirect()
            ->route('customers.show', $customer)
            ->with('flash', ['success' => 'Customer updated successfully.']);
    }

    public function destroy(Request $request, string $uuid): RedirectResponse
    {
        $customer = $this->customerService->find($uuid);

        if (!$customer) {
            abort(404);
        }

        if (! $this->canAccessCustomer($request, $customer)) {
            abort(403);
        }

        $this->authorize('delete', $customer);

        $this->customerService->delete($customer);

        return redirect()
            ->route('customers.index')
            ->with('flash', ['success' => 'Customer deleted successfully.']);
    }
}
