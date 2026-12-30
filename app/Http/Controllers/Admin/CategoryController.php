<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $isFiltered = $request->filled('search') || $request->filled('status') || $request->filled('homepage') || $request->filled('parent_id');
        $parentOptions = Category::whereNull('parent_id')->orderBy('name')->get(['id', 'name']);

        if ($isFiltered) {
            $query = Category::with('parent')->withCount('products');

            if ($search = trim((string) $request->input('search'))) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%");
                });
            }

            if ($request->filled('status')) {
                $query->where('status', $request->input('status'));
            }

            if ($request->filled('homepage')) {
                $query->where('show_on_homepage', $request->input('homepage') === '1');
            }

            if ($request->filled('parent_id')) {
                if ($request->input('parent_id') === 'root') {
                    $query->whereNull('parent_id');
                } else {
                    $query->where('parent_id', (int) $request->input('parent_id'));
                }
            }

            $categories = $query->orderBy('sort_order')->orderBy('name')->paginate(20)->withQueryString();

            return view('admin.categories.index', compact('categories', 'parentOptions', 'isFiltered'));
        }

        $categories = Category::whereNull('parent_id')
            ->withCount('products')
            ->with(['children' => function ($q) {
                $q->withCount('products')->orderBy('sort_order')->orderBy('name')
                    ->with(['children' => function ($gq) {
                        $gq->withCount('products')->orderBy('sort_order')->orderBy('name');
                    }]);
            }])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.categories.index', compact('categories', 'parentOptions', 'isFiltered'));
    }

    public function create(): View
    {
        $categories = Category::orderBy('name')->get();

        return view('admin.categories.create', compact('categories'));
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
            'show_on_homepage' => 'nullable|boolean',
            'parent_id' => 'nullable|exists:categories,id',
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
        $validated['show_on_homepage'] = $request->boolean('show_on_homepage');
        $validated['parent_id'] = !empty($validated['parent_id']) ? (int) $validated['parent_id'] : null;

        Category::create($validated);

        return redirect()->route('admin.categories.index')->with('success', 'Category created successfully.');
    }

    public function edit(Category $category): View
    {
        $categories = Category::orderBy('name')->get();
        $excludeIds = $category->descendants();

        return view('admin.categories.edit', compact('category', 'categories', 'excludeIds'));
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|string|unique:categories,slug,'.$category->id,
            'description' => 'nullable|string',
            'image' => 'nullable|image|mimes:jpeg,png,webp|max:2048',
            'status' => 'required|in:active,inactive',
            'sort_order' => 'nullable|integer',
            'show_on_homepage' => 'nullable|boolean',
            'parent_id' => 'nullable|exists:categories,id',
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
            $validated['slug'] = Category::uniqueSlugFromName($validated['slug'], $category->id);
        } elseif (!empty($category->slug)) {
            // Keep existing slug when slug field is omitted, preserving URLs/SEO
            $validated['slug'] = $category->slug;
        } else {
            $validated['slug'] = Category::uniqueSlugFromName($validated['name'], $category->id);
        }

        $validated['sort_order'] = !empty($validated['sort_order']) ? (int) $validated['sort_order'] : 0;
        $validated['show_on_homepage'] = $request->boolean('show_on_homepage');
        $validated['parent_id'] = !empty($validated['parent_id']) ? (int) $validated['parent_id'] : null;

        if ($validated['parent_id'] !== null && $validated['parent_id'] === $category->id) {
            $validated['parent_id'] = null;
        }

        $category->update($validated);

        return redirect()->route('admin.categories.index')->with('success', 'Category updated successfully.');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->children()->count() > 0) {
            return back()->with('error', 'Cannot delete a category that has child categories.');
        }

        $category->products()->detach();
        $category->delete();

        return back()->with('success', 'Category deleted successfully.');
    }
}
