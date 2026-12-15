<?php

namespace App\Http\Controllers;

use App\Models\AddOn;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class AddOnController extends Controller
{
    public function index(Request $request): Response
    {
        $addOns = AddOn::query()
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'like', "%{$request->input('search')}%"))
            ->ordered()
            ->paginate($request->integer('per_page', 15))
            ->withQueryString();

        return Inertia::render('AddOns/Index', [
            'addOns' => $addOns,
            'filters' => $request->only('search'),
            'stats' => [
                'total' => AddOn::count(),
                'active' => AddOn::where('is_active', true)->count(),
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('AddOns/Create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:add_ons,name'],
            'description' => ['nullable', 'string', 'max:500'],
            'price' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        AddOn::create([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']),
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'is_active' => $validated['is_active'] ?? true,
            'sort_order' => $validated['sort_order'] ?? 0,
        ]);

        return redirect()->route('add-ons.index')->with('flash', ['success' => 'Add-on created.']);
    }

    public function edit(AddOn $addOn): Response
    {
        return Inertia::render('AddOns/Edit', ['addOn' => $addOn]);
    }

    public function update(Request $request, AddOn $addOn): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:add_ons,name,'.$addOn->id],
            'description' => ['nullable', 'string', 'max:500'],
            'price' => ['required', 'numeric', 'min:0', 'max:999999.99'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        $addOn->update([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']),
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'is_active' => $validated['is_active'] ?? true,
            'sort_order' => $validated['sort_order'] ?? 0,
        ]);

        return redirect()->route('add-ons.index')->with('flash', ['success' => 'Add-on updated.']);
    }

    public function destroy(AddOn $addOn): RedirectResponse
    {
        if ($addOn->tickets()->exists()) {
            return back()->with('flash', ['error' => 'This add-on was sold on tickets and cannot be deleted. Deactivate it instead.']);
        }
        $addOn->delete();

        return redirect()->route('add-ons.index')->with('flash', ['success' => 'Add-on deleted.']);
    }
}
