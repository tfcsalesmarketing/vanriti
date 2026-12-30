<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Problem;
use App\Services\ImageUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class ProblemController extends Controller
{
    public function index(Request $request): View
    {
        $query = Problem::withCount('products');

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('subtitle', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->input('status') === 'active');
        }

        if ($request->input('allocated') === 'yes') {
            $query->has('products');
        } elseif ($request->input('allocated') === 'no') {
            $query->doesntHave('products');
        }

        $problems = $query->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.problems.index', compact('problems'));
    }

    public function store(Request $request, ImageUploadService $webp): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'subtitle' => 'nullable|string|max:150',
            'image' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:8192',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        $slug = Str::slug($validated['name']);
        $base = $slug ?: 'problem';
        $i = 1;
        while (Problem::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        $validated['slug'] = $slug;
        if ($request->hasFile('image')) {
            $validated['image'] = $webp->storeAsWebp($request->file('image'), 'problems');
        } else {
            unset($validated['image']);
        }
        $validated['sort_order'] = (int) ($validated['sort_order'] ?? 0);
        $validated['is_active'] = $request->boolean('is_active', true);

        Problem::create($validated);

        return back()->with('success', 'Problem added successfully.');
    }

    public function update(Request $request, Problem $problem, ImageUploadService $webp): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'subtitle' => 'nullable|string|max:150',
            'image' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:8192',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        if ($request->hasFile('image')) {
            if ($problem->image) {
                Storage::disk('s3')->delete($problem->image);
            }
            $validated['image'] = $webp->storeAsWebp($request->file('image'), 'problems');
        } else {
            unset($validated['image']);
        }

        $validated['sort_order'] = (int) ($validated['sort_order'] ?? 0);
        $validated['is_active'] = $request->boolean('is_active');

        $problem->update($validated);

        return back()->with('success', 'Problem updated successfully.');
    }

    public function destroy(Problem $problem): RedirectResponse
    {
        if ($problem->image) {
            Storage::disk('s3')->delete($problem->image);
        }

        $problem->delete();

        return back()->with('success', 'Problem deleted.');
    }
}
