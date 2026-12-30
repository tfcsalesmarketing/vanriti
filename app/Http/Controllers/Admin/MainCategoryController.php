<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MainCategoryController extends Controller
{
    public function index(Request $request): View
    {
        $query = Category::whereNull('parent_id')
            ->withCount('children', 'products');

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        $categories = $query->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.main-categories.index', compact('categories'));
    }

    public function create(): View
    {
        return view('admin.main-categories.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|unique:categories,slug',
            'description' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,png,webp|max:2048',
            'status' => 'required|in:active,inactive',
            'sort_order' => 'nullable|integer',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string',
            'meta_keywords' => 'nullable|string',
        ]);

        if ($request->hasFile('image')) {
            try {
                $validated['image'] = app(\App\Services\ImageUploadService::class)->storeAsWebp($request->file('image'), 'categories');
            } catch (\Throwable $e) {
                report($e);
                $validated['image'] = $request->file('image')->store('categories', 'public');
            }
        }

        $validated['slug'] = !empty($validated['slug'])
            ? Category::uniqueSlugFromName($validated['slug'])
            : Category::uniqueSlugFromName($validated['name']);

        $validated['sort_order'] = !empty($validated['sort_order']) ? (int) $validated['sort_order'] : 0;
        $validated['parent_id'] = null;

        Category::create($validated);

        return redirect()->route('admin.main-categories.index')->with('success', 'Main category created successfully.');
    }

    public function edit(Category $main_category): View
    {
        return view('admin.main-categories.edit', ['category' => $main_category]);
    }

    public function update(Request $request, Category $main_category): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|unique:categories,slug,'.$main_category->id,
            'description' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,png,webp|max:2048',
            'status' => 'required|in:active,inactive',
            'sort_order' => 'nullable|integer',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string',
            'meta_keywords' => 'nullable|string',
        ]);

        if ($request->hasFile('image')) {
            try {
                $validated['image'] = app(\App\Services\ImageUploadService::class)->storeAsWebp($request->file('image'), 'categories');
            } catch (\Throwable $e) {
                report($e);
                $validated['image'] = $request->file('image')->store('categories', 'public');
            }
        }

        if (!empty($validated['slug'])) {
            $validated['slug'] = Category::uniqueSlugFromName($validated['slug'], $main_category->id);
        } elseif (!empty($main_category->slug)) {
            $validated['slug'] = $main_category->slug;
        } else {
            $validated['slug'] = Category::uniqueSlugFromName($validated['name'], $main_category->id);
        }

        $validated['sort_order'] = !empty($validated['sort_order']) ? (int) $validated['sort_order'] : 0;
        $validated['parent_id'] = null;

        $main_category->update($validated);

        return redirect()->route('admin.main-categories.index')->with('success', 'Main category updated successfully.');
    }

    public function destroy(Category $main_category): RedirectResponse
    {
        if ($main_category->children()->count() > 0) {
            return back()->with('error', 'Cannot delete this main category because it has sub-categories. Remove or reassign them first.');
        }

        $main_category->products()->detach();
        $main_category->delete();

        return back()->with('success', 'Main category deleted successfully.');
    }
}
