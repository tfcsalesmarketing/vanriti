<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InstagramReel;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class InstagramReelController extends Controller
{
    public function index(Request $request): View
    {
        $query = InstagramReel::query()->with(['product']);

        if ($search = trim((string) $request->input('search'))) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('instagram_url', 'like', "%{$search}%")
                    ->orWhereHas('product', fn ($pq) => $pq->where('name', 'like', "%{$search}%"));
            });
        }

        if ($request->filled('status')) {
            $query->where('is_active', $request->input('status') === 'active');
        }

        if ($request->input('tagged') === 'yes') {
            $query->whereNotNull('product_id');
        } elseif ($request->input('tagged') === 'no') {
            $query->whereNull('product_id');
        }

        $reels = $query->orderBy('sort_order')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $totalCount = InstagramReel::count();
        $activeCount = InstagramReel::where('is_active', true)->count();
        $inactiveCount = $totalCount - $activeCount;

        return view('admin.marketing.reels.index', compact('reels', 'totalCount', 'activeCount', 'inactiveCount'));
    }

    public function create(): View
    {
        $products = Product::query()
            ->active()
            ->orderBy('name')
            ->get(['id', 'name', 'sku', 'selling_price']);

        return view('admin.marketing.reels.create', compact('products'));
    }

    public function uploadVideo(Request $request): JsonResponse
    {
        $request->validate([
            'video_file' => 'required|file|mimes:mp4,mov,webm,m4v,ogg|max:40960',
        ]);

        $file = $request->file('video_file');
        $path = $file->store('reels', 's3');
        $videoUrl = $path;

        return response()->json([
            'success' => true,
            'message' => 'Video uploaded successfully!',
            'video_url' => $videoUrl,
            'full_url' => image_url($videoUrl),
            'filename' => $file->getClientOriginalName(),
            'size_formatted' => round($file->getSize() / (1024 * 1024), 2) . ' MB',
        ]);
    }

    public function store(Request $request): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'title' => 'nullable|string|max:255',
            'caption' => 'nullable|string|max:1000',
            'video_file' => 'nullable|file|mimes:mp4,mov,webm,m4v,ogg|max:40960', // 100MB
            'video_url' => 'nullable|string|max:500',
            'instagram_url' => 'nullable|url|max:500',
            'thumbnail_url' => 'nullable|url|max:500',
            'thumbnail_file' => 'nullable|image|mimes:jpeg,png,webp,jpg|max:8192',
            'product_id' => 'nullable|exists:products,id',
            'product_sku' => 'nullable|string|max:100|exists:products,sku',
            'views_count' => 'nullable|string|max:50',
            'likes_count' => 'nullable|integer|min:0',
            'shares_count' => 'nullable|integer|min:0',
            'sort_order' => 'nullable|integer',
            'is_active' => 'nullable|boolean',
        ]);

        $validated['is_active'] = $request->boolean('is_active');
        $validated['sort_order'] = (int) ($validated['sort_order'] ?? 0);

        if (array_key_exists('product_sku', $validated)) {
            $sku = trim((string) ($validated['product_sku'] ?? ''));
            $validated['product_id'] = $sku !== ''
                ? \App\Models\Product::where('sku', $sku)->value('id')
                : null;
            unset($validated['product_sku']);
        }

        if (! empty($validated['product_sku'])) {
            $validated['product_id'] = \App\Models\Product::where('sku', trim($validated['product_sku']))->value('id');
        }
        unset($validated['product_sku']);

        if (! empty($validated['instagram_url'])) {
            $validated['instagram_shortcode'] = InstagramReel::extractShortcode($validated['instagram_url']);
        }

        // Handle uploaded video file
        if ($request->hasFile('video_file')) {
            $validated['video_url'] = $request->file('video_file')->store('reels', 's3');
        }

        // Handle uploaded thumbnail cover image
        if ($request->hasFile('thumbnail_file')) {
            $validated['thumbnail_url'] = app(\App\Services\ImageUploadService::class)->storeAsWebp($request->file('thumbnail_file'), 'reels/thumbnails');
        }

        $reel = InstagramReel::create($validated);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Video reel added successfully.',
                'redirect_url' => route('admin.reels.index'),
                'reel_id' => $reel->id,
            ]);
        }

        return redirect()->route('admin.reels.index')->with('success', 'Video reel added successfully.');
    }

    public function edit(InstagramReel $reel): View
    {
        $products = Product::query()
            ->active()
            ->orderBy('name')
            ->get(['id', 'name', 'sku', 'selling_price']);

        return view('admin.marketing.reels.edit', compact('reel', 'products'));
    }

    public function update(Request $request, InstagramReel $reel): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'title' => 'nullable|string|max:255',
            'caption' => 'nullable|string|max:1000',
            'video_file' => 'nullable|file|mimes:mp4,mov,webm,m4v,ogg|max:40960',
            'video_url' => 'nullable|string|max:500',
            'instagram_url' => 'nullable|url|max:500',
            'thumbnail_url' => 'nullable|url|max:500',
            'thumbnail_file' => 'nullable|image|mimes:jpeg,png,webp,jpg|max:8192',
            'product_id' => 'nullable|exists:products,id',
            'product_sku' => 'nullable|string|max:100|exists:products,sku',
            'views_count' => 'nullable|string|max:50',
            'likes_count' => 'nullable|integer|min:0',
            'shares_count' => 'nullable|integer|min:0',
            'sort_order' => 'nullable|integer',
            'is_active' => 'nullable|boolean',
        ]);

        $validated['is_active'] = $request->boolean('is_active');
        $validated['sort_order'] = (int) ($validated['sort_order'] ?? 0);

        if (array_key_exists('product_sku', $validated)) {
            $sku = trim((string) ($validated['product_sku'] ?? ''));
            $validated['product_id'] = $sku !== ''
                ? \App\Models\Product::where('sku', $sku)->value('id')
                : null;
            unset($validated['product_sku']);
        }

        if (! empty($validated['product_sku'])) {
            $validated['product_id'] = \App\Models\Product::where('sku', trim($validated['product_sku']))->value('id');
        }
        unset($validated['product_sku']);

        if (! empty($validated['instagram_url'])) {
            $validated['instagram_shortcode'] = InstagramReel::extractShortcode($validated['instagram_url']);
        } else {
            $validated['instagram_shortcode'] = null;
        }

        // Handle video replacement
        if ($request->hasFile('video_file')) {
            if ($reel->video_url && ! str_starts_with($reel->video_url, 'http')) {
                if (str_starts_with($reel->video_url, 'storage/reels/')) {
                    Storage::disk('public')->delete(str_replace('storage/', '', $reel->video_url));
                } else {
                    Storage::disk('s3')->delete($reel->video_url);
                }
            }
            $validated['video_url'] = $request->file('video_file')->store('reels', 's3');
        } elseif (! empty($validated['video_url'])) {
            // Updated to a direct URL
        }

        // Handle thumbnail replacement
        if ($request->hasFile('thumbnail_file')) {
            if ($reel->thumbnail_url && ! str_starts_with($reel->thumbnail_url, 'http')) {
                if (str_starts_with($reel->thumbnail_url, 'storage/reels/')) {
                    Storage::disk('public')->delete(str_replace('storage/', '', $reel->thumbnail_url));
                } else {
                    Storage::disk('s3')->delete($reel->thumbnail_url);
                }
            }
            $validated['thumbnail_url'] = app(\App\Services\ImageUploadService::class)->storeAsWebp($request->file('thumbnail_file'), 'reels/thumbnails');
        }

        $reel->update($validated);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Instagram reel updated successfully.',
                'redirect_url' => route('admin.reels.index'),
                'reel_id' => $reel->id,
            ]);
        }

        return redirect()->route('admin.reels.index')->with('success', 'Instagram reel updated successfully.');
    }

    public function destroy(InstagramReel $reel): RedirectResponse
    {
        if ($reel->video_url && str_starts_with($reel->video_url, 'storage/reels/')) {
            Storage::disk('public')->delete(str_replace('storage/', '', $reel->video_url));
        }

        if ($reel->thumbnail_url && str_starts_with($reel->thumbnail_url, 'storage/reels/')) {
            Storage::disk('public')->delete(str_replace('storage/', '', $reel->thumbnail_url));
        }

        $reel->delete();

        return redirect()->route('admin.reels.index')->with('success', 'Reel removed successfully.');
    }

    public function toggleActive(InstagramReel $reel): JsonResponse|RedirectResponse
    {
        $reel->update(['is_active' => ! $reel->is_active]);

        if (request()->expectsJson()) {
            return response()->json([
                'success' => true,
                'is_active' => (bool) $reel->is_active,
                'message' => $reel->is_active ? 'Reel is now active on website.' : 'Reel is hidden from website.',
            ]);
        }

        return back()->with('success', $reel->is_active ? 'Reel published to website.' : 'Reel hidden from website.');
    }
}

