<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BeforeAfterItem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class BeforeAfterController extends Controller
{
    public function index(): View
    {
        $items = BeforeAfterItem::orderBy('category')->orderBy('sort_order')->orderByDesc('id')->get();

        return view('admin.before-after.index', compact('items'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'category' => 'required|in:skin_care,hair_care',
            'title' => 'nullable|string|max:150',
            'before_image' => 'required|image|mimes:jpeg,png,webp|max:5120',
            'after_image' => 'required|image|mimes:jpeg,png,webp|max:5120',
            'product_image' => 'required|image|mimes:jpeg,png,webp|max:5120',
            'product_url' => 'required|string|max:500',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        $webp = app(\App\Services\ImageUploadService::class);
        $validated['before_image'] = $webp->storeAsWebp($request->file('before_image'), 'before-after');
        $validated['after_image'] = $webp->storeAsWebp($request->file('after_image'), 'before-after');
        $validated['product_image'] = $webp->storeAsWebp($request->file('product_image'), 'before-after');
        $validated['sort_order'] = (int) ($validated['sort_order'] ?? 0);
        $validated['is_active'] = $request->boolean('is_active', true);

        BeforeAfterItem::create($validated);

        return back()->with('success', 'Before & After item added successfully.');
    }

    public function update(Request $request, BeforeAfterItem $beforeAfter): RedirectResponse
    {
        $validated = $request->validate([
            'category' => 'required|in:skin_care,hair_care',
            'title' => 'nullable|string|max:150',
            'before_image' => 'nullable|image|mimes:jpeg,png,webp|max:5120',
            'after_image' => 'nullable|image|mimes:jpeg,png,webp|max:5120',
            'product_image' => 'nullable|image|mimes:jpeg,png,webp|max:5120',
            'product_url' => 'required|string|max:500',
            'sort_order' => 'nullable|integer|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        foreach (['before_image', 'after_image', 'product_image'] as $field) {
            if ($request->hasFile($field)) {
                if ($beforeAfter->{$field}) {
                    Storage::disk('s3')->delete($beforeAfter->{$field});
                }
                $validated[$field] = app(\App\Services\ImageUploadService::class)->storeAsWebp($request->file($field), 'before-after');
            } else {
                unset($validated[$field]);
            }
        }

        $validated['sort_order'] = (int) ($validated['sort_order'] ?? 0);
        $validated['is_active'] = $request->boolean('is_active');

        $beforeAfter->update($validated);

        return back()->with('success', 'Before & After item updated successfully.');
    }

    public function destroy(BeforeAfterItem $beforeAfter): RedirectResponse
    {
        foreach (['before_image', 'after_image', 'product_image'] as $field) {
            if ($beforeAfter->{$field}) {
                Storage::disk('s3')->delete($beforeAfter->{$field});
            }
        }

        $beforeAfter->delete();

        return back()->with('success', 'Before & After item deleted.');
    }
}
