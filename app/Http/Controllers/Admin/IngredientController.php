<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Ingredient;
use App\Services\ImageUploadService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class IngredientController extends Controller
{
    public function index(): View
    {
        $ingredients = Ingredient::withCount('products')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get();

        return view('admin.ingredients.index', compact('ingredients'));
    }

    public function store(Request $request, ImageUploadService $webp): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'scientific_name' => 'nullable|string|max:150',
            'image' => 'required|image|mimes:jpeg,jpg,png,webp|max:8192',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        $slug = Str::slug($validated['name']);
        $base = $slug ?: 'ingredient';
        $i = 1;
        while (Ingredient::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        $validated['slug'] = $slug;
        $validated['image'] = $webp->storeAsWebp($request->file('image'), 'ingredients');
        $validated['sort_order'] = (int) ($validated['sort_order'] ?? 0);
        $validated['is_active'] = $request->boolean('is_active', true);

        Ingredient::create($validated);

        return back()->with('success', 'Ingredient added successfully.');
    }

    public function update(Request $request, Ingredient $ingredient, ImageUploadService $webp): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'scientific_name' => 'nullable|string|max:150',
            'image' => 'nullable|image|mimes:jpeg,jpg,png,webp|max:8192',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        if ($request->hasFile('image')) {
            if ($ingredient->image) {
                Storage::disk('s3')->delete($ingredient->image);
            }
            $validated['image'] = $webp->storeAsWebp($request->file('image'), 'ingredients');
        } else {
            unset($validated['image']);
        }

        $validated['sort_order'] = (int) ($validated['sort_order'] ?? 0);
        $validated['is_active'] = $request->boolean('is_active');

        $ingredient->update($validated);

        return back()->with('success', 'Ingredient updated successfully.');
    }

    public function destroy(Ingredient $ingredient): RedirectResponse
    {
        if ($ingredient->image) {
            Storage::disk('s3')->delete($ingredient->image);
        }

        $ingredient->delete();

        return back()->with('success', 'Ingredient deleted.');
    }
}
