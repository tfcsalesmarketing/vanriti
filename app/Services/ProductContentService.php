<?php

namespace App\Services;

use App\Models\ContentTemplate;
use App\Models\Product;
use App\Models\ProductContent;
use App\Models\ProductContentVersion;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ProductContentService
{
    public const BLOCK_TYPES = [
        'banner',
        'rich_text',
        'image_text',
        'feature_cards',
        'image_slider',
        'video',
        'ingredients',
        'how_to_use',
        'comparison_table',
        'faq',
        'testimonials',
        'spacer',
        'custom_html',
    ];

    public function getOrCreateContent(Product $product): ProductContent
    {
        return ProductContent::firstOrCreate(
            ['product_id' => $product->id],
            [
                'layout_mode' => 'below_details',
                'draft_json' => ['sections' => []],
                'published_json' => null,
                'status' => 'draft',
            ]
        );
    }

    public function getPublishedSections(Product $product): array
    {
        return Cache::remember(
            $this->cacheKey($product->id),
            now()->addHours(6),
            function () use ($product) {
                $content = ProductContent::where('product_id', $product->id)
                    ->where('status', 'published')
                    ->first();

                if (! $content || empty($content->published_json['sections'])) {
                    return [
                        'layout_mode' => 'below_details',
                        'sections' => [],
                    ];
                }

                $sections = collect($content->published_json['sections'])
                    ->filter(fn ($s) => empty($s['settings']['hidden']))
                    ->values()
                    ->all();

                return [
                    'layout_mode' => $content->layout_mode ?: 'below_details',
                    'sections' => $sections,
                ];
            }
        );
    }

    public function invalidateCache(int $productId): void
    {
        Cache::forget($this->cacheKey($productId));
    }

    protected function cacheKey(int $productId): string
    {
        return 'product_aplus_published_' . $productId;
    }

    public function sanitizeSections(array $sections): array
    {
        $clean = [];
        foreach ($sections as $section) {
            if (! is_array($section)) {
                continue;
            }
            $type = (string) ($section['type'] ?? '');
            if (! in_array($type, self::BLOCK_TYPES, true)) {
                continue;
            }

            $id = trim((string) ($section['id'] ?? '')) ?: ('sec_' . Str::random(8));
            $data = is_array($section['data'] ?? null) ? $section['data'] : [];
            $settings = is_array($section['settings'] ?? null) ? $section['settings'] : [];

            if ($type === 'custom_html') {
                $data['html'] = $this->sanitizeHtml((string) ($data['html'] ?? ''));
            }
            if ($type === 'rich_text') {
                $data['body'] = $this->sanitizeHtml((string) ($data['body'] ?? ''));
            }
            if ($type === 'image_text') {
                $data['body'] = $this->sanitizeHtml((string) ($data['body'] ?? ''));
            }

            $clean[] = [
                'id' => $id,
                'type' => $type,
                'data' => $data,
                'settings' => [
                    'hidden' => (bool) ($settings['hidden'] ?? false),
                    'locked' => (bool) ($settings['locked'] ?? false),
                    'visibility' => in_array($settings['visibility'] ?? 'all', ['all', 'desktop', 'mobile'], true)
                        ? ($settings['visibility'] ?? 'all')
                        : 'all',
                    'bg_color' => (string) ($settings['bg_color'] ?? ''),
                    'text_color' => (string) ($settings['text_color'] ?? ''),
                    'padding_top' => max(0, min(160, (int) ($settings['padding_top'] ?? 24))),
                    'padding_bottom' => max(0, min(160, (int) ($settings['padding_bottom'] ?? 24))),
                    'margin_top' => max(0, min(120, (int) ($settings['margin_top'] ?? 0))),
                    'margin_bottom' => max(0, min(120, (int) ($settings['margin_bottom'] ?? 16))),
                    'border_radius' => max(0, min(48, (int) ($settings['border_radius'] ?? 12))),
                    'max_width' => in_array($settings['max_width'] ?? 'full', ['full', 'xl', 'lg', 'md'], true)
                        ? ($settings['max_width'] ?? 'full')
                        : 'full',
                ],
            ];
        }

        return $clean;
    }

    public function sanitizeHtml(string $html): string
    {
        if ($html === '') {
            return '';
        }

        // Strip PHP tags and Blade syntax
        $html = preg_replace('/<\?(?:php|=)?[\s\S]*?\?>/i', '', $html) ?? $html;
        $html = str_replace(['{{', '}}', '{!!', '!!}', '@php', '@endphp'], '', $html);

        // Strip script/iframe/object/embed tags
        $html = preg_replace('#<(script|iframe|object|embed|form)[^>]*>.*?</\1>#is', '', $html) ?? $html;
        $html = preg_replace('#<(script|iframe|object|embed)[^>]*/?>#is', '', $html) ?? $html;

        // Strip inline event handlers and javascript: URIs
        $html = preg_replace('/\s+on[a-z]+\s*=\s*(["\']).*?\1/is', '', $html) ?? $html;
        $html = preg_replace('/\s+on[a-z]+\s*=\s*[^\s>]+/is', '', $html) ?? $html;
        $html = preg_replace('/javascript\s*:/i', '', $html) ?? $html;

        return function_exists('clean_html') ? clean_html($html) : strip_tags($html, '<p><br><b><strong><i><em><u><ul><ol><li><a><h1><h2><h3><h4><h5><h6><div><span><img><table><thead><tbody><tr><th><td>');
    }

    public function saveDraft(Product $product, array $sections, string $layoutMode = 'below_details'): ProductContent
    {
        $content = $this->getOrCreateContent($product);
        $cleanSections = $this->sanitizeSections($sections);
        $mode = in_array($layoutMode, ['below_details', 'full_custom'], true) ? $layoutMode : 'below_details';

        $content->update([
            'layout_mode' => $mode,
            'draft_json' => ['sections' => $cleanSections],
        ]);

        return $content->fresh();
    }

    public function publish(Product $product, ?array $sections = null, ?string $layoutMode = null, ?int $adminId = null): ProductContent
    {
        return DB::transaction(function () use ($product, $sections, $layoutMode, $adminId) {
            $content = $this->getOrCreateContent($product);

            if ($sections !== null) {
                $cleanSections = $this->sanitizeSections($sections);
                $content->draft_json = ['sections' => $cleanSections];
            } else {
                $cleanSections = $this->sanitizeSections($content->draft_json['sections'] ?? []);
            }

            if ($layoutMode !== null && in_array($layoutMode, ['below_details', 'full_custom'], true)) {
                $content->layout_mode = $layoutMode;
            }

            $payload = ['sections' => $cleanSections];
            $content->published_json = $payload;
            $content->status = 'published';
            $content->published_at = now();
            $content->save();

            $nextVersion = ((int) ProductContentVersion::where('product_id', $product->id)->max('version_number')) + 1;
            ProductContentVersion::create([
                'product_id' => $product->id,
                'content_json' => $payload,
                'version_number' => $nextVersion,
                'status' => 'published',
                'created_by' => $adminId,
                'created_at' => now(),
            ]);

            $product->update(['has_a_plus' => true]);
            $this->invalidateCache($product->id);

            return $content->fresh();
        });
    }

    public function restoreVersion(Product $product, ProductContentVersion $version): ProductContent
    {
        $content = $this->getOrCreateContent($product);
        $sections = $this->sanitizeSections($version->content_json['sections'] ?? []);

        $content->update([
            'draft_json' => ['sections' => $sections],
        ]);

        return $content->fresh();
    }

    public function saveTemplate(string $name, string $type, array $contentJson, ?string $description = null, ?int $adminId = null): ContentTemplate
    {
        return ContentTemplate::create([
            'name' => $name,
            'description' => $description,
            'type' => in_array($type, ['page', 'section'], true) ? $type : 'page',
            'content_json' => $contentJson,
            'created_by' => $adminId,
        ]);
    }
}
