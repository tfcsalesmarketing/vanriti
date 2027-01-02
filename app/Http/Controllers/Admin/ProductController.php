<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Services\ActivityLogger;
use App\Services\InventoryService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(
        protected ActivityLogger $logger,
        protected InventoryService $inventoryService,
    ) {}

    public function index(Request $request): View
    {
        $query = Product::query()
            ->with(['categories', 'images'])
            ->withCount('images');

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%");
            });
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($categoryId = $request->input('category_id')) {
            $query->whereHas('categories', fn ($q) => $q->where('categories.id', $categoryId));
        }

        $products = $query->latest()->paginate(25)->withQueryString();
        $categories = Category::orderBy('name')->get();

        $kpis = [
            'total' => Product::count(),
            'active' => Product::where('status', 'active')->count(),
            'low_stock' => Product::where('status', 'active')->where('stock', '>', 0)->whereColumn('stock', '<=', 'low_stock_threshold')->count(),
            'out_of_stock' => Product::where('status', 'active')->where('stock', '<=', 0)->count(),
            'featured' => Product::where('is_featured', true)->count(),
        ];

        return view('admin.products.index', compact('products', 'categories', 'kpis'));
    }

    public function create(): View
    {
        $categories = Category::orderBy('name')->get();

        return view('admin.products.create', compact('categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|unique:products,slug',
            'sku' => 'required|string|max:255|unique:products,sku',
            'status' => 'required|in:draft,active,inactive',
            'short_description' => 'nullable|string|max:500',
            'description' => 'nullable|string',
            'highlights' => 'nullable|string',
            'ingredients' => 'nullable|string',
            'benefits' => 'nullable|string',
            'how_to_use' => 'nullable|string',
            'directions' => 'nullable|string',
            'warnings' => 'nullable|string',
            'precautions' => 'nullable|string',
            'disclaimer' => 'nullable|string',
            'unit' => 'nullable|string',
            'weight' => 'nullable|numeric|min:0',
            'mrp' => 'required|numeric|gte:selling_price',
            'selling_price' => 'required|numeric|min:0.01',
            'gst_rate' => 'nullable|numeric|min:0|max:100',
            'stock' => 'nullable|integer|min:0',
            'low_stock_threshold' => 'nullable|integer|min:0',
            'hsn_code' => 'nullable|string',
            'manufacturer' => 'nullable|string',
            'manufacturer_address' => 'nullable|string',
            'country_of_origin' => 'nullable|string',
            'shelf_life' => 'nullable|string',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:500',
            'meta_keywords' => 'nullable|string',
            'search_keywords' => 'nullable|string',
            'video_url' => 'nullable|string|max:500',
            'amazon_url' => 'nullable|url|max:1000',
            'flipkart_url' => 'nullable|url|max:1000',
            'has_a_plus' => 'nullable',
            'a_plus_modules' => 'nullable|array',
            'a_plus_hero_file' => 'nullable|image|mimes:jpeg,png,webp|max:8192',
            'a_plus_story_file' => 'nullable|image|mimes:jpeg,png,webp|max:8192',
            'video' => 'nullable|file|mimes:mp4,webm,ogg,ogv,mov,3gp|max:81920',
            'is_featured' => 'nullable',
            'is_bestseller' => 'nullable',
            'is_new_arrival' => 'nullable',
            'bought_last_30_days' => 'nullable|integer|min:0|max:9999999',
            'category_ids' => 'required|array',
            'category_ids.*' => 'exists:categories,id',
            'primary_category_id' => 'nullable|exists:categories,id',
        ]);

        $customSlug = trim((string) ($validated['slug'] ?? ''));
        $validated['slug'] = $customSlug !== ''
            ? Product::uniqueSlugFromName($customSlug)
            : Product::uniqueSlugFromName($validated['name']);
        $validated['discount_percent'] = ($validated['mrp'] > $validated['selling_price'])
            ? round((($validated['mrp'] - $validated['selling_price']) / $validated['mrp']) * 100, 1)
            : 0;
        $validated['is_featured'] = $request->boolean('is_featured');
        $validated['is_bestseller'] = $request->boolean('is_bestseller');
        $validated['is_new_arrival'] = $request->boolean('is_new_arrival');
        $validated['bought_last_30_days'] = (int) ($validated['bought_last_30_days'] ?? 0);
        $validated['has_a_plus'] = $request->boolean('has_a_plus');
        $validated['a_plus_content'] = $this->buildAPlusPayload($request);
        unset($validated['a_plus_modules'], $validated['a_plus_hero_file'], $validated['a_plus_story_file']);
        $validated['video_url'] = $this->resolveVideoUrl($request, $validated['video_url'] ?? null);
        unset($validated['video']);

        $categoryIds = $validated['category_ids'];
        $primaryCategoryId = $validated['primary_category_id'] ?? $categoryIds[0];
        unset($validated['category_ids'], $validated['primary_category_id']);

        $product = Product::create($validated);
        $product->ingredients()->sync($request->input('ingredient_ids', []));
        $product->problems()->sync($request->input('problem_ids', []));
        app(\App\Services\MetaCatalogService::class)->syncProduct($product->load('images'));

        foreach ($categoryIds as $catId) {
            DB::table('product_category')->insert([
                'product_id' => $product->id,
                'category_id' => $catId,
                'is_primary' => ($catId == $primaryCategoryId),
            ]);
        }

        $this->logger->productCreated(auth('admin')->user(), $product);

        return redirect()->route('admin.products.index')->with('success', 'Product created.');
    }

    public function show(Product $product): View
    {
        $product->load(['categories', 'images', 'variants']);
        $inventory = DB::table('inventories')
            ->where('stockable_type', Product::class)
            ->where('stockable_id', $product->id)
            ->first();

        return view('admin.products.show', compact('product', 'inventory'));
    }

    public function edit(Product $product): View
    {
        $product->load('categories');
        $categories = Category::orderBy('name')->get();

        return view('admin.products.edit', compact('product', 'categories'));
    }

    public function update(Request $request, Product $product)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'slug' => 'nullable|unique:products,slug,'.$product->id,
            'sku' => 'required|string|max:255|unique:products,sku,'.$product->id,
            'status' => 'required|in:draft,active,inactive',
            'short_description' => 'nullable|string|max:500',
            'description' => 'nullable|string',
            'highlights' => 'nullable|string',
            'ingredients' => 'nullable|string',
            'benefits' => 'nullable|string',
            'how_to_use' => 'nullable|string',
            'directions' => 'nullable|string',
            'warnings' => 'nullable|string',
            'precautions' => 'nullable|string',
            'disclaimer' => 'nullable|string',
            'unit' => 'nullable|string',
            'weight' => 'nullable|numeric|min:0',
            'mrp' => 'required|numeric|gte:selling_price',
            'selling_price' => 'required|numeric|min:0.01',
            'gst_rate' => 'nullable|numeric|min:0|max:100',
            'stock' => 'nullable|integer|min:0',
            'low_stock_threshold' => 'nullable|integer|min:0',
            'hsn_code' => 'nullable|string',
            'manufacturer' => 'nullable|string',
            'manufacturer_address' => 'nullable|string',
            'country_of_origin' => 'nullable|string',
            'shelf_life' => 'nullable|string',
            'meta_title' => 'nullable|string|max:255',
            'meta_description' => 'nullable|string|max:500',
            'meta_keywords' => 'nullable|string',
            'search_keywords' => 'nullable|string',
            'video_url' => 'nullable|string|max:500',
            'amazon_url' => 'nullable|url|max:1000',
            'flipkart_url' => 'nullable|url|max:1000',
            'has_a_plus' => 'nullable',
            'a_plus_modules' => 'nullable|array',
            'a_plus_hero_file' => 'nullable|image|mimes:jpeg,png,webp|max:8192',
            'a_plus_story_file' => 'nullable|image|mimes:jpeg,png,webp|max:8192',
            'video' => 'nullable|file|mimes:mp4,webm,ogg,ogv,mov,3gp|max:81920',
            'is_featured' => 'nullable',
            'is_bestseller' => 'nullable',
            'is_new_arrival' => 'nullable',
            'bought_last_30_days' => 'nullable|integer|min:0|max:9999999',
            'category_ids' => 'required|array',
            'category_ids.*' => 'exists:categories,id',
            'primary_category_id' => 'nullable|exists:categories,id',
        ]);

        $old = $product->only([
            'name', 'slug', 'sku', 'status',
            'mrp', 'selling_price', 'discount_percent', 'gst_rate', 'stock',
            'is_featured', 'is_bestseller', 'is_new_arrival', 'bought_last_30_days',
        ]);

        $customSlug = trim((string) ($validated['slug'] ?? ''));
        $validated['slug'] = $customSlug !== ''
            ? Product::uniqueSlugFromName($customSlug, $product->id)
            : Product::uniqueSlugFromName($validated['name'], $product->id);
        $validated['discount_percent'] = ($validated['mrp'] > $validated['selling_price'])
            ? round((($validated['mrp'] - $validated['selling_price']) / $validated['mrp']) * 100, 1)
            : 0;
        $validated['is_featured'] = $request->boolean('is_featured');
        $validated['is_bestseller'] = $request->boolean('is_bestseller');
        $validated['is_new_arrival'] = $request->boolean('is_new_arrival');
        $validated['bought_last_30_days'] = (int) ($validated['bought_last_30_days'] ?? 0);
        $validated['has_a_plus'] = $request->boolean('has_a_plus');
        $validated['a_plus_content'] = $this->buildAPlusPayload($request);
        unset($validated['a_plus_modules'], $validated['a_plus_hero_file'], $validated['a_plus_story_file']);

        $categoryIds = $validated['category_ids'];
        $primaryCategoryId = $validated['primary_category_id'] ?? $categoryIds[0];
        unset($validated['category_ids'], $validated['primary_category_id']);

        $previousVideo = $product->video_url;
        $validated['video_url'] = $this->resolveVideoUrl($request, $validated['video_url'] ?? null);
        unset($validated['video']);
        if ($validated['video_url'] !== $previousVideo) {
            $this->deleteStoredVideo($previousVideo);
        }

        $product->update($validated);
        $product->ingredients()->sync($request->input('ingredient_ids', []));
        $product->problems()->sync($request->input('problem_ids', []));
        app(\App\Services\MetaCatalogService::class)->syncProduct($product->load('images'));

        DB::table('product_category')->where('product_id', $product->id)->delete();
        foreach ($categoryIds as $catId) {
            DB::table('product_category')->insert([
                'product_id' => $product->id,
                'category_id' => $catId,
                'is_primary' => ($catId == $primaryCategoryId),
            ]);
        }

        $new = $product->only(array_keys($old));
        $this->logger->productUpdated(auth('admin')->user(), $product, $old, $new);

        $returnUrl = (string) $request->input('return_url', '');
        $productsIndexUrl = route('admin.products.index');
        if ($returnUrl !== '' && (str_starts_with($returnUrl, $productsIndexUrl) || str_starts_with($returnUrl, '/admin/products'))) {
            return redirect()->to($returnUrl)->with('success', 'Product updated.');
        }

        return redirect()->route('admin.products.index')->with('success', 'Product updated.');
    }

    public function destroy(Product $product)
    {
        $this->logger->productDeleted(auth('admin')->user(), $product);
        $product->delete();

        return redirect()->route('admin.products.index')->with('success', 'Product deleted.');
    }

    /**
     * Decide the stored video reference: an uploaded file wins over a pasted
     * link, the remove flag clears everything, otherwise the link is kept.
     */
    private function resolveVideoUrl(Request $request, ?string $link): ?string
    {
        if ($request->hasFile('video')) {
            $stored = $request->file('video')->store('products/videos', 's3');

            return $stored !== false ? $stored : null;
        }

        if ($request->boolean('remove_video')) {
            return null;
        }

        $link = trim((string) $link);

        return $link === '' ? null : $link;
    }

    private function deleteStoredVideo(?string $path): void
    {
        if (blank($path) || str_starts_with($path, 'http') || str_starts_with($path, 'storage/')) {
            return;
        }

        if (Storage::disk('s3')->exists($path)) {
            Storage::disk('s3')->delete($path);
        }
    }

    /**
     * Assemble structured A+ modules payload from submitted form inputs and file uploads.
     *
     * @param  array<string, mixed>|null  $existing
     * @return array<string, mixed>|null
     */
    protected function buildAPlusPayload(Request $request, ?array $existing = null): ?array
    {
        $rawModules = $request->input('a_plus_modules');
        $rawBlocks = $request->input('a_plus_blocks');
        if (! is_array($rawModules) && ! is_array($rawBlocks)) {
            return $existing;
        }

        $existingModules = collect($existing['modules'] ?? [])->keyBy('type');
        $modules = [];
        $sortOrder = 1;

        // Dynamic Custom A+ Blocks (Banner, Cards, Slider, Paragraph)
        if (is_array($rawBlocks)) {
            foreach ($rawBlocks as $blockIdx => $block) {
                if (! is_array($block) || empty($block['type'])) {
                    continue;
                }
                $type = (string) $block['type'];
                if ($type === 'custom_banner') {
                    $img = trim((string) ($block['image'] ?? ''));
                    if ($request->hasFile("a_plus_block_files.{$blockIdx}.image")) {
                        $img = $request->file("a_plus_block_files.{$blockIdx}.image")->store('a-plus', 's3');
                    }
                    if ($img !== '' || ! empty($block['title']) || ! empty($block['subtitle'])) {
                        $modules[] = [
                            'type' => 'custom_banner',
                            'sort_order' => $sortOrder++,
                            'image' => $img ?: null,
                            'title' => trim((string) ($block['title'] ?? '')),
                            'subtitle' => trim((string) ($block['subtitle'] ?? '')),
                            'link_text' => trim((string) ($block['link_text'] ?? '')),
                            'link_url' => trim((string) ($block['link_url'] ?? '')),
                        ];
                    }
                } elseif ($type === 'custom_paragraph') {
                    $heading = trim((string) ($block['heading'] ?? ''));
                    $body = trim((string) ($block['body'] ?? ''));
                    if ($heading !== '' || $body !== '') {
                        $modules[] = [
                            'type' => 'custom_paragraph',
                            'sort_order' => $sortOrder++,
                            'heading' => $heading,
                            'body' => $body,
                            'align' => in_array($block['align'] ?? 'left', ['left', 'center'], true) ? $block['align'] : 'left',
                        ];
                    }
                } elseif ($type === 'custom_cards') {
                    $cards = [];
                    foreach ((array) ($block['cards'] ?? []) as $cIdx => $card) {
                        $cImg = trim((string) ($card['image'] ?? ''));
                        if ($request->hasFile("a_plus_block_files.{$blockIdx}.cards.{$cIdx}.image")) {
                            $cImg = $request->file("a_plus_block_files.{$blockIdx}.cards.{$cIdx}.image")->store('a-plus', 's3');
                        }
                        if ($cImg !== '' || ! empty($card['title']) || ! empty($card['text'])) {
                            $cards[] = [
                                'image' => $cImg ?: null,
                                'title' => trim((string) ($card['title'] ?? '')),
                                'text' => trim((string) ($card['text'] ?? '')),
                            ];
                        }
                    }
                    if (! empty($cards)) {
                        $modules[] = [
                            'type' => 'custom_cards',
                            'sort_order' => $sortOrder++,
                            'heading' => trim((string) ($block['heading'] ?? '')),
                            'columns' => in_array((int) ($block['columns'] ?? 3), [2, 3, 4], true) ? (int) $block['columns'] : 3,
                            'cards' => $cards,
                        ];
                    }
                } elseif ($type === 'custom_slider') {
                    $slides = [];
                    foreach ((array) ($block['slides'] ?? []) as $sIdx => $slide) {
                        $sImg = trim((string) ($slide['image'] ?? ''));
                        if ($request->hasFile("a_plus_block_files.{$blockIdx}.slides.{$sIdx}.image")) {
                            $sImg = $request->file("a_plus_block_files.{$blockIdx}.slides.{$sIdx}.image")->store('a-plus', 's3');
                        }
                        if ($sImg !== '') {
                            $slides[] = [
                                'image' => $sImg,
                                'title' => trim((string) ($slide['title'] ?? '')),
                                'caption' => trim((string) ($slide['caption'] ?? '')),
                            ];
                        }
                    }
                    if (! empty($slides)) {
                        $modules[] = [
                            'type' => 'custom_slider',
                            'sort_order' => $sortOrder++,
                            'heading' => trim((string) ($block['heading'] ?? '')),
                            'slides' => $slides,
                        ];
                    }
                }
            }
        }

        if (! is_array($rawModules)) {
            return ['version' => 2, 'modules' => $modules];
        }

        // 1. Hero Banner
        if (isset($rawModules['hero_banner'])) {
            $hero = $rawModules['hero_banner'];
            $heroImage = $hero['image'] ?? ($existingModules['hero_banner']['image'] ?? null);

            if ($request->hasFile('a_plus_hero_file')) {
                try {
                    $heroImage = $request->file('a_plus_hero_file')->store('a-plus', 's3');
                } catch (\Throwable $e) {
                    report($e);
                    $heroImage = $request->file('a_plus_hero_file')->store('a-plus', 'public');
                }
            }

            if (! empty($hero['title']) || ! empty($heroImage)) {
                $modules[] = [
                    'type' => 'hero_banner',
                    'sort_order' => $sortOrder++,
                    'eyebrow' => $hero['eyebrow'] ?? 'Ayurvedic Formulations',
                    'title' => $hero['title'] ?? '',
                    'description' => $hero['description'] ?? '',
                    'image' => $heroImage,
                ];
            }
        }

        // 2. Features Grid (4 Value Pillars)
        if (isset($rawModules['features_grid'])) {
            $feat = $rawModules['features_grid'];
            $items = array_values(array_filter($feat['items'] ?? [], fn ($i) => ! empty($i['title']) || ! empty($i['description'])));
            if (! empty($items)) {
                $modules[] = [
                    'type' => 'features_grid',
                    'sort_order' => $sortOrder++,
                    'title' => $feat['title'] ?? 'The Vanriti Purity Promise',
                    'subtitle' => $feat['subtitle'] ?? '',
                    'items' => $items,
                ];
            }
        }

        // 3. Split Story (Zig-Zag)
        if (isset($rawModules['split_story'])) {
            $story = $rawModules['split_story'];
            $storyImage = $story['image'] ?? ($existingModules['split_story']['image'] ?? null);

            if ($request->hasFile('a_plus_story_file')) {
                try {
                    $storyImage = $request->file('a_plus_story_file')->store('a-plus', 's3');
                } catch (\Throwable $e) {
                    report($e);
                    $storyImage = $request->file('a_plus_story_file')->store('a-plus', 'public');
                }
            }

            $bulletsRaw = $story['bullets_raw'] ?? '';
            $bullets = array_values(array_filter(array_map('trim', explode("\n", (string) $bulletsRaw))));

            if (! empty($story['title']) || ! empty($story['content']) || ! empty($storyImage)) {
                $modules[] = [
                    'type' => 'split_story',
                    'sort_order' => $sortOrder++,
                    'title' => $story['title'] ?? '',
                    'subtitle' => $story['subtitle'] ?? '',
                    'content' => $story['content'] ?? '',
                    'image' => $storyImage,
                    'bullets' => $bullets,
                    'reverse' => false,
                ];
            }
        }

        // 4. Ingredients Spotlight
        if (isset($rawModules['ingredients_spotlight'])) {
            $ing = $rawModules['ingredients_spotlight'];
            $items = array_values(array_filter($ing['items'] ?? [], fn ($h) => ! empty($h['name'])));
            if (! empty($items) || ! empty($ing['title'])) {
                $modules[] = [
                    'type' => 'ingredients_spotlight',
                    'sort_order' => $sortOrder++,
                    'title' => $ing['title'] ?? 'Key Botanical Actives',
                    'subtitle' => $ing['subtitle'] ?? '',
                    'items' => $items,
                ];
            }
        }

        // 5. Daily Ritual (How to Use)
        if (isset($rawModules['how_to_use_ritual'])) {
            $rit = $rawModules['how_to_use_ritual'];
            $steps = array_values(array_filter($rit['steps'] ?? [], fn ($s) => ! empty($s['title']) || ! empty($s['desc'])));
            if (! empty($steps) || ! empty($rit['title'])) {
                $modules[] = [
                    'type' => 'how_to_use_ritual',
                    'sort_order' => $sortOrder++,
                    'title' => $rit['title'] ?? 'The Ayurvedic Daily Ritual',
                    'subtitle' => $rit['subtitle'] ?? '',
                    'tip' => $rit['tip'] ?? '',
                    'steps' => $steps,
                ];
            }
        }

        // 6. Clinical Stats
        if (isset($rawModules['clinical_stats'])) {
            $statsMod = $rawModules['clinical_stats'];
            $stats = array_values(array_filter($statsMod['stats'] ?? [], fn ($st) => ! empty($st['number'])));
            if (! empty($stats)) {
                $modules[] = [
                    'type' => 'clinical_stats',
                    'sort_order' => $sortOrder++,
                    'title' => $statsMod['title'] ?? 'Real Formulations, Real Results',
                    'subtitle' => $statsMod['subtitle'] ?? '',
                    'stats' => $stats,
                ];
            }
        }

        return [
            'status' => 'published',
            'modules' => $modules,
        ];
    }

    public function storeImage(Request $request, Product $product)
    {
        $validated = $request->validate([
            'image' => 'nullable|image|mimes:jpeg,png,webp|max:8192',
            'images' => 'nullable|array',
            'images.*' => 'image|mimes:jpeg,png,webp|max:8192',
            'alt_text' => 'nullable|string|max:255',
            'type' => 'nullable|in:main,gallery,thumbnail,whatsapp',
        ]);

        $files = $request->file('images', []);
        if ($request->hasFile('image')) {
            $files[] = $request->file('image');
        }
        if (empty($files)) {
            return back()->withErrors(['images' => 'Please select at least one image to upload.']);
        }

        $type = $validated['type'] ?? 'gallery';
        $folder = match ($type) {
            'main' => 'products/main',
            'whatsapp' => 'products/whatsapp',
            'thumbnail' => 'products/thumbnails',
            default => 'products/gallery',
        };
        $webp = app(\App\Services\ImageUploadService::class);
        $maxSort = (int) ProductImage::where('product_id', $product->id)->max('sort_order');

        foreach ($files as $idx => $file) {
            $path = $webp->storeAsWebp($file, $folder);
            $imgType = ($idx === 0) ? $type : ($type === 'main' || $type === 'whatsapp' ? 'gallery' : $type);

            if ($imgType === 'main') {
                ProductImage::where('product_id', $product->id)
                    ->where('type', 'main')
                    ->update(['type' => 'gallery']);
            } elseif ($imgType === 'whatsapp') {
                ProductImage::where('product_id', $product->id)
                    ->where('type', 'whatsapp')
                    ->update(['type' => 'gallery']);
            }

            ProductImage::create([
                'product_id' => $product->id,
                'image_path' => $path,
                'alt_text' => $validated['alt_text'] ?? $product->name,
                'type' => $imgType,
                'sort_order' => ++$maxSort,
            ]);
        }

        return back()->with('success', count($files) . ' image(s) uploaded successfully.');

        $maxSort = ProductImage::where('product_id', $product->id)->max('sort_order') ?? 0;

        ProductImage::create([
            'product_id' => $product->id,
            'image_path' => $imagePath,
            'alt_text' => $validated['alt_text'] ?? null,
            'type' => $type,
            'sort_order' => $maxSort + 1,
        ]);

        $this->logger->log('product_image_added', $product, 'Image added to "'.$product->name.'".');

        return redirect()->back()->with('success', 'Image uploaded.');
    }

    public function destroyImage(ProductImage $image)
    {
        $product = $image->product;

        if ($image->image_path && ! str_starts_with($image->image_path, 'http') && Storage::disk('s3')->exists($image->image_path)) {
            Storage::disk('s3')->delete($image->image_path);
        }

        $image->delete();

        return redirect()->back()->with('success', 'Image deleted.');
    }

    public function sortImage(Request $request, ProductImage $image)
    {
        $request->validate([
            'sort_order' => 'required|integer|min:0',
        ]);

        $image->update(['sort_order' => $request->input('sort_order')]);

        return redirect()->back()->with('success', 'Sort order updated.');
    }

    public function storeVariant(Request $request, Product $product)
    {
        $validated = $request->validate([
            'name' => 'nullable|string|max:255',
            'sku' => 'nullable|unique:product_variants,sku',
            'weight' => 'nullable|string|max:50',
            'mrp' => 'required|numeric',
            'selling_price' => 'required|numeric|lte:mrp',
            'stock' => 'nullable|integer|min:0',
            'gst_rate' => 'nullable|numeric|min:0|max:100',
            'status' => 'nullable|in:active,inactive',
        ]);

        $validated['product_id'] = $product->id;
        $validated['stock'] = $validated['stock'] ?? 0;
        $validated['status'] = $validated['status'] ?? 'active';

        ProductVariant::create($validated);

        return redirect()->back()->with('success', 'Variant added.');
    }

    public function updateVariant(Request $request, ProductVariant $variant)
    {
        $validated = $request->validate([
            'name' => 'nullable|string|max:255',
            'sku' => 'nullable|unique:product_variants,sku,'.$variant->id,
            'weight' => 'nullable|string|max:50',
            'mrp' => 'required|numeric',
            'selling_price' => 'required|numeric|lte:mrp',
            'stock' => 'nullable|integer|min:0',
            'gst_rate' => 'nullable|numeric|min:0|max:100',
            'status' => 'nullable|in:active,inactive',
        ]);

        $variant->update($validated);

        return redirect()->back()->with('success', 'Variant updated.');
    }

    public function destroyVariant(ProductVariant $variant)
    {
        $variant->delete();

        return redirect()->back()->with('success', 'Variant deleted.');
    }

    public function import(Request $request)
    {
        $request->validate([
            'import_file' => 'required|file|mimes:csv,txt|max:3072',
        ]);

        $file = $request->file('import_file');
        $imported = 0;

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, file_get_contents($file->getRealPath()));
        rewind($handle);

        $header = fgetcsv($handle);
        $errors = [];
        $line = 1;

        if (! is_array($header) || ! in_array('name', $header, true) || ! in_array('sku', $header, true)) {
            fclose($handle);

            return redirect()->back()->with('error', 'The CSV must include name and sku columns.');
        }

        while (($row = fgetcsv($handle)) !== false) {
            $line++;

            if (count($row) !== count($header)) {
                $errors[] = "Line {$line}: column count does not match the header.";

                continue;
            }

            $data = array_combine($header, $row);

            if (! is_array($data) || trim((string) ($data['name'] ?? '')) === '') {
                $errors[] = "Line {$line}: name is required.";

                continue;
            }

            $sku = strtoupper(trim((string) ($data['sku'] ?? '')));

            if ($sku === '') {
                $errors[] = "Line {$line}: sku is required.";

                continue;
            }

            $status = strtolower(trim((string) ($data['status'] ?? 'draft')));

            if (! in_array($status, ['draft', 'active', 'inactive'], true)) {
                $errors[] = "Line {$line}: status must be draft, active, or inactive.";

                continue;
            }

            foreach (['mrp', 'selling_price', 'gst_rate'] as $money) {
                $raw = trim((string) ($data[$money] ?? '0'));

                if ($raw === '') {
                    $raw = '0';
                }

                if (! is_numeric($raw) || (float) $raw < 0) {
                    $errors[] = "Line {$line}: {$money} must be a number that is zero or greater.";

                    continue 2;
                }

                $data[$money] = $raw;
            }

            $stock = trim((string) ($data['stock'] ?? '0'));

            if ($stock === '') {
                $stock = '0';
            }

            if (! ctype_digit($stock)) {
                $errors[] = "Line {$line}: stock must be a whole number.";

                continue;
            }

            $existing = Product::query()->where('sku', $sku)->first();
            $slug = Product::uniqueSlugFromName((string) $data['name'], $existing?->id);

            if ($slug === '') {
                $errors[] = "Line {$line}: name does not produce a URL slug.";

                continue;
            }

            Product::updateOrCreate(
                ['sku' => $sku],
                [
                    'name' => trim((string) $data['name']),
                    'slug' => $slug,
                    'mrp' => $data['mrp'],
                    'selling_price' => $data['selling_price'],
                    'gst_rate' => $data['gst_rate'],
                    'stock' => (int) $stock,
                    'status' => $status,
                ]
            );

            if (! empty($data['category_slug'])) {
                $category = Category::where('slug', $data['category_slug'])->first();
                if ($category) {
                    $product = Product::where('sku', $sku)->first();
                    if ($product) {
                        $product->categories()->syncWithoutDetaching([$category->id]);
                    }
                }
            }

            $imported++;
        }

        fclose($handle);

        $redirect = redirect()->back()->with('success', $imported.' products imported.');

        if ($errors !== []) {
            $redirect->with('error', implode(' ', array_slice($errors, 0, 8)));
        }

        return $redirect;
    }

    public function export()
    {
        $products = Product::select([
            'name', 'slug', 'sku', 'mrp', 'selling_price', 'gst_rate',
            'stock', 'status', 'is_featured', 'barcode',
        ])->get();

        $filename = 'products_export_'.now()->format('Y-m-d_His').'.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        return response()->streamDownload(function () use ($products) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, ['name', 'slug', 'sku', 'mrp', 'selling_price', 'gst_rate', 'stock', 'status', 'is_featured', 'barcode']);

            foreach ($products as $product) {
                fputcsv($handle, [
                    $product->name,
                    $product->slug,
                    $product->sku,
                    $product->mrp,
                    $product->selling_price,
                    $product->gst_rate,
                    $product->stock,
                    $product->status,
                    $product->is_featured ? '1' : '0',
                    $product->barcode,
                ]);
            }

            fclose($handle);
        }, $filename, $headers);
    }

    public function updateStock(Request $request, Product $product)
    {
        // Support direct stock level adjustment (e.g. from quick inline modal)
        if ($request->has('stock') && ! $request->has('type')) {
            $data = $request->validate([
                'stock' => 'required|integer|min:0',
                'reason' => 'nullable|string|max:255',
            ]);

            $diff = (int) $data['stock'] - (int) $product->stock;
            if ($diff !== 0) {
                $type = $diff > 0 ? 'purchase' : 'adjustment';
                $old = $product->stock;

                $this->inventoryService->adjust(
                    $type,
                    $product,
                    $diff,
                    $data['reason'] ?? 'Manual stock update from catalog',
                    auth('admin')->user()
                );

                $this->logger->stockChanged(auth('admin')->user(), $product, $old, $product->fresh()->stock, $data['reason'] ?? null);
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'stock' => $product->fresh()->stock,
                    'is_out_of_stock' => $product->fresh()->isOutOfStock(),
                    'is_low_stock' => $product->fresh()->isLowStock(),
                ]);
            }

            return redirect()->back()->with('success', "Stock updated to {$product->fresh()->stock}.");
        }

        $validated = $request->validate([
            'type' => 'required|in:sale,purchase,adjustment,return,reversal',
            'quantity' => 'required|integer|min:1',
            'reason' => 'required_if:type,adjustment|nullable|string|max:500',
        ]);

        $change = in_array($validated['type'], ['purchase', 'return', 'reversal'])
            ? $validated['quantity']
            : -$validated['quantity'];

        $old = $product->stock;

        $this->inventoryService->adjust(
            $validated['type'],
            $product,
            $change,
            $validated['reason'] ?? $validated['type'].' adjustment',
            auth('admin')->user(),
        );

        $this->logger->stockChanged(auth('admin')->user(), $product, $old, $product->fresh()->stock, $validated['reason'] ?? null);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'stock' => $product->fresh()->stock,
            ]);
        }

        return redirect()->back()->with('success', 'Stock updated.');
    }

    public function toggleStatus(Product $product)
    {
        $newStatus = match ($product->status) {
            'active' => 'inactive',
            'inactive' => 'active',
            default => 'active',
        };

        $product->update(['status' => $newStatus]);
        app(\App\Services\MetaCatalogService::class)->syncProduct($product->load('images'));

        if (request()->expectsJson()) {
            return response()->json([
                'success' => true,
                'status' => $newStatus,
                'label' => ucfirst($newStatus),
            ]);
        }

        return redirect()->back()->with('success', "Product status changed to {$newStatus}.");
    }

    public function toggleFeatured(Product $product)
    {
        $product->update(['is_featured' => ! $product->is_featured]);

        if (request()->expectsJson()) {
            return response()->json([
                'success' => true,
                'is_featured' => (bool) $product->is_featured,
            ]);
        }

        return redirect()->back()->with('success', 'Featured status updated.');
    }

    public function syncMetaCatalog(\App\Services\MetaCatalogService $metaCatalog)
    {
        $res = $metaCatalog->syncAllActive();
        if (! ($res['ok'] ?? false)) {
            return back()->with('error', 'Meta Catalog sync failed: ' . ($res['message'] ?? 'Unknown error'));
        }

        return back()->with('success', "Synced {$res['count']} active products to Meta Catalog.");
    }
}
