<?php

namespace App\Http\Controllers;

use App\Models\GuestCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class GuestCategoryController extends Controller
{
    public function index(Request $request): Response
    {
        $categories = GuestCategory::query()
            ->when($request->filled('search'), fn ($q) => $q->where('name', 'like', "%{$request->input('search')}%"))
            ->ordered()
            ->paginate($request->integer('per_page', 15))
            ->withQueryString();

        return Inertia::render('GuestCategories/Index', [
            'categories' => $categories,
            'filters' => $request->only('search'),
            'stats' => [
                'total' => GuestCategory::count(),
                'active' => GuestCategory::where('is_active', true)->count(),
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('GuestCategories/Create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:guest_categories,name'],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        GuestCategory::create([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']),
            'description' => $validated['description'] ?? null,
            'is_active' => $validated['is_active'] ?? true,
            'sort_order' => $validated['sort_order'] ?? 0,
        ]);

        return redirect()->route('guest-categories.index')->with('flash', ['success' => 'Guest category created.']);
    }

    public function edit(GuestCategory $guestCategory): Response
    {
        return Inertia::render('GuestCategories/Edit', ['category' => $guestCategory]);
    }

    public function update(Request $request, GuestCategory $guestCategory): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:guest_categories,name,'.$guestCategory->id],
            'description' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
        ]);

        $guestCategory->update([
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']),
            'description' => $validated['description'] ?? null,
            'is_active' => $validated['is_active'] ?? true,
            'sort_order' => $validated['sort_order'] ?? 0,
        ]);

        return redirect()->route('guest-categories.index')->with('flash', ['success' => 'Guest category updated.']);
    }

    public function destroy(GuestCategory $guestCategory): RedirectResponse
    {
        if ($guestCategory->events()->exists()) {
            return back()->with('flash', ['error' => 'This category is used by events and cannot be deleted. Deactivate it instead.']);
        }
        $guestCategory->delete();

        return redirect()->route('guest-categories.index')->with('flash', ['success' => 'Guest category deleted.']);
    }
}
