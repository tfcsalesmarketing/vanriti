<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DadiConcern;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DadiConcernController extends Controller
{
    public function index(Request $request): View
    {
        $query = DadiConcern::query();

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%");
            });
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->input('status') === 'active');
        }

        $concerns = $query->orderBy('name')->paginate(20)->withQueryString();

        return view('admin.dadi.concerns.index', compact('concerns'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
        ]);

        $slug = Str::slug($validated['name']);
        $base = $slug ?: 'concern';
        $i = 1;
        while (DadiConcern::where('slug', $slug)->exists()) {
            $slug = $base . '-' . $i++;
        }

        DadiConcern::create([
            'name' => $validated['name'],
            'slug' => $slug,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'Dadi concern added.');
    }

    public function update(Request $request, DadiConcern $concern): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
        ]);

        $concern->update([
            'name' => $validated['name'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'Dadi concern updated.');
    }

    public function destroy(DadiConcern $concern): RedirectResponse
    {
        $concern->delete();
        return back()->with('success', 'Dadi concern deleted.');
    }
}
