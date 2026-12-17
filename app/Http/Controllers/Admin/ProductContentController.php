<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContentTemplate;
use App\Models\Product;
use App\Models\ProductContentVersion;
use App\Services\ProductContentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProductContentController extends Controller
{
    public function __construct(
        protected ProductContentService $contentService
    ) {}

    public function editor(Product $product): View
    {
        $content = $this->contentService->getOrCreateContent($product);
        $versions = ProductContentVersion::where('product_id', $product->id)
            ->orderByDesc('version_number')
            ->limit(25)
            ->get();
        $templates = ContentTemplate::orderByDesc('id')->get();
        $approvedReviews = $product->approvedReviews()->latest('id')->limit(20)->get();

        $blockTypes = [
            'banner' => ['label' => 'Banner / Hero', 'icon' => 'bi-image', 'category' => 'Media & Hero'],
            'rich_text' => ['label' => 'Heading & Rich Text', 'icon' => 'bi-text-paragraph', 'category' => 'Typography'],
            'image_text' => ['label' => 'Image & Text', 'icon' => 'bi-layout-split', 'category' => 'Layout'],
            'feature_cards' => ['label' => 'Feature Cards', 'icon' => 'bi-grid-3x2-gap', 'category' => 'Cards'],
            'image_slider' => ['label' => 'Image Gallery / Slider', 'icon' => 'bi-images', 'category' => 'Media & Hero'],
            'video' => ['label' => 'Video Section', 'icon' => 'bi-play-btn', 'category' => 'Media & Hero'],
            'ingredients' => ['label' => 'Ingredient Showcase', 'icon' => 'bi-droplet', 'category' => 'Product Info'],
            'how_to_use' => ['label' => 'How to Use', 'icon' => 'bi-list-ol', 'category' => 'Product Info'],
            'comparison_table' => ['label' => 'Comparison Table', 'icon' => 'bi-table', 'category' => 'Product Info'],
            'faq' => ['label' => 'FAQ Accordion', 'icon' => 'bi-question-circle', 'category' => 'Product Info'],
            'testimonials' => ['label' => 'Testimonials', 'icon' => 'bi-chat-quote', 'category' => 'Social Proof'],
            'spacer' => ['label' => 'Spacer / Divider', 'icon' => 'bi-distribute-vertical', 'category' => 'Layout'],
            'custom_html' => ['label' => 'Custom HTML', 'icon' => 'bi-code-slash', 'category' => 'Advanced'],
        ];

        return view('admin.products.a-plus-editor', compact(
            'product',
            'content',
            'versions',
            'templates',
            'approvedReviews',
            'blockTypes'
        ));
    }

    public function saveDraft(Request $request, Product $product): JsonResponse
    {
        $validated = $request->validate([
            'layout_mode' => 'required|in:below_details,full_custom',
            'sections' => 'present|array',
        ]);

        $content = $this->contentService->saveDraft(
            $product,
            $validated['sections'],
            $validated['layout_mode']
        );

        return response()->json([
            'success' => true,
            'message' => 'Draft saved.',
            'status' => $content->status,
            'draft_json' => $content->draft_json,
        ]);
    }

    public function publish(Request $request, Product $product): JsonResponse
    {
        $validated = $request->validate([
            'layout_mode' => 'required|in:below_details,full_custom',
            'sections' => 'present|array',
        ]);

        $content = $this->contentService->publish(
            $product,
            $validated['sections'],
            $validated['layout_mode'],
            auth('admin')->id()
        );

        return response()->json([
            'success' => true,
            'message' => 'A+ Content published live.',
            'status' => $content->status,
            'published_at' => $content->published_at?->format('d M Y, h:i A'),
        ]);
    }

    public function preview(Product $product): View
    {
        $content = $this->contentService->getOrCreateContent($product);
        $sections = collect($content->draft_json['sections'] ?? [])
            ->filter(fn ($s) => empty($s['settings']['hidden']))
            ->values()
            ->all();

        return view('admin.products.a-plus-preview', [
            'product' => $product,
            'sections' => $sections,
            'layoutMode' => $content->layout_mode ?: 'below_details',
        ]);
    }

    public function uploadMedia(Request $request, Product $product): JsonResponse
    {
        $request->validate([
            'file' => 'required|file|mimes:jpeg,jpg,png,webp,mp4,webm|max:40960',
        ]);

        $file = $request->file('file');
        $isImage = str_starts_with((string) $file->getMimeType(), 'image/');
        $path = $isImage
            ? app(\App\Services\ImageUploadService::class)->storeAsWebp($file, 'a-plus/' . $product->id)
            : $file->store('a-plus/' . $product->id, 's3');

        return response()->json([
            'success' => true,
            'path' => $path,
            'url' => image_url($path),
        ]);
    }

    public function restoreVersion(Product $product, ProductContentVersion $version): JsonResponse
    {
        abort_unless((int) $version->product_id === (int) $product->id, 404);

        $content = $this->contentService->restoreVersion($product, $version);

        return response()->json([
            'success' => true,
            'message' => 'Version #' . $version->version_number . ' restored to draft.',
            'draft_json' => $content->draft_json,
        ]);
    }

    public function storeTemplate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'description' => 'nullable|string|max:500',
            'type' => 'required|in:page,section',
            'content_json' => 'required|array',
        ]);

        $template = $this->contentService->saveTemplate(
            $validated['name'],
            $validated['type'],
            $validated['content_json'],
            $validated['description'] ?? null,
            auth('admin')->id()
        );

        return response()->json([
            'success' => true,
            'message' => 'Template saved.',
            'template' => $template,
        ]);
    }

    public function deleteTemplate(ContentTemplate $template): JsonResponse
    {
        $template->delete();

        return response()->json([
            'success' => true,
            'message' => 'Template deleted.',
        ]);
    }
}
