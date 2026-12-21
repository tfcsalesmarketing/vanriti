<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MetaCatalogService
{
    protected string $graphVersion = 'v21.0';

    public function isEnabled(): bool
    {
        return (bool) setting('meta_catalog_sync_enabled', false)
            && $this->catalogId() !== ''
            && $this->accessToken() !== '';
    }

    public function catalogId(): string
    {
        return trim((string) setting('meta_catalog_id', ''));
    }

    public function accessToken(): string
    {
        return trim((string) (setting('meta_catalog_access_token') ?: secret_setting('whatsapp_access_token', '')));
    }

    public function syncProduct(Product $product): array
    {
        if (! $this->isEnabled()) {
            return ['ok' => false, 'skipped' => true, 'message' => 'Meta Catalog sync is disabled or not configured.'];
        }

        if ($product->status !== 'active') {
            return $this->deleteProduct($product);
        }

        return $this->sendBatch([
            [
                'method' => 'UPDATE',
                'retailer_id' => $this->retailerId($product),
                'data' => $this->formatProductData($product),
            ],
        ]);
    }

    public function deleteProduct(Product $product): array
    {
        if (! $this->isEnabled()) {
            return ['ok' => false, 'skipped' => true];
        }

        return $this->sendBatch([
            [
                'method' => 'DELETE',
                'retailer_id' => $this->retailerId($product),
            ],
        ]);
    }

    public function syncAllActive(): array
    {
        if ($this->catalogId() === '' || $this->accessToken() === '') {
            return ['ok' => false, 'message' => 'Meta Catalog ID and Access Token are required in Settings.'];
        }

        $products = Product::where('status', 'active')->with(['images', 'categories'])->get();
        $totalSynced = 0;

        foreach ($products->chunk(50) as $chunk) {
            $requests = [];
            foreach ($chunk as $product) {
                $requests[] = [
                    'method' => 'UPDATE',
                    'retailer_id' => $this->retailerId($product),
                    'data' => $this->formatProductData($product),
                ];
            }
            $res = $this->sendBatch($requests);
            if (! $res['ok']) {
                return $res;
            }
            $totalSynced += count($requests);
        }

        $this->syncCategorySets();

        return ['ok' => true, 'count' => $totalSynced];
    }

    public function syncCategorySets(): void
    {
        if ($this->catalogId() === '' || $this->accessToken() === '') {
            return;
        }

        try {
            $existingRes = Http::withToken($this->accessToken())
                ->timeout(20)
                ->get("https://graph.facebook.com/{$this->graphVersion}/{$this->catalogId()}/product_sets?fields=id,name&limit=100");
            $existingNames = collect($existingRes->json('data') ?? [])->pluck('name')->map(fn ($n) => strtolower((string) $n))->all();

            $categories = \App\Models\Category::where('status', 'active')->whereHas('products', fn ($q) => $q->where('status', 'active'))->get();
            foreach ($categories as $cat) {
                if (in_array(strtolower($cat->name), $existingNames, true)) {
                    continue;
                }
                Http::withToken($this->accessToken())
                    ->timeout(20)
                    ->post("https://graph.facebook.com/{$this->graphVersion}/{$this->catalogId()}/product_sets", [
                        'name' => $cat->name,
                        'filter' => json_encode(['product_type' => ['contains' => $cat->name]]),
                    ]);
            }
        } catch (\Throwable $e) {
            Log::warning('Meta Catalog product sets sync failed', ['error' => $e->getMessage()]);
        }
    }

    protected function retailerId(Product $product): string
    {
        return trim((string) ($product->sku ?: 'VAN-' . $product->id));
    }

    protected function formatProductData(Product $product): array
    {
        $mainImg = $product->images->firstWhere('type', 'main') ?? $product->images->first();
        $resolveMetaImg = function ($img) use ($product) {
            return str_ends_with(strtolower($img->image_path), '.webp')
                ? route('meta.catalog.image', [$product->id, $img->id])
                : image_url($img->image_path);
        };
        $imageUrl = $mainImg ? $resolveMetaImg($mainImg) : url('/images/logo.png');
        $additionalImages = $product->images
            ->filter(fn ($img) => ! $mainImg || $img->id !== $mainImg->id)
            ->take(20)
            ->map($resolveMetaImg)
            ->values()
            ->all();
        $price = number_format((float) ($product->selling_price ?: $product->mrp ?: 0), 2, '.', '');
        $inStock = (int) $product->stock > 0;

        $payload = [
            'id' => $this->retailerId($product),
            'title' => mb_substr((string) $product->name, 0, 150),
            'description' => mb_substr(strip_tags((string) ($product->short_description ?: $product->description ?: $product->name)), 0, 5000),
            'availability' => $inStock ? 'in stock' : 'out of stock',
            'condition' => 'new',
            'price' => $price . ' INR',
            'link' => route('product.show', $product->slug),
            'image_link' => $imageUrl,
            'brand' => store_name(),
        ];

        if ($additionalImages !== []) {
            $payload['additional_image_link'] = $additionalImages;
        }
        $catNames = $product->categories->pluck('name')->filter()->implode(' > ');
        if ($catNames !== '') {
            $payload['product_type'] = $catNames;
        }
        $videoRaw = trim((string) ($product->video_path ?: $product->video_url ?: ''));
        if ($videoRaw !== '') {
            $videoUrl = (str_starts_with($videoRaw, 'http://') || str_starts_with($videoRaw, 'https://'))
                ? $videoRaw
                : image_url($videoRaw);
            $payload['video'] = [['url' => $videoUrl]];
        }

        return $payload;
    }

    protected function sendBatch(array $requests): array
    {
        try {
            $url = "https://graph.facebook.com/{$this->graphVersion}/{$this->catalogId()}/items_batch";
            $res = Http::withToken($this->accessToken())->timeout(25)->post($url, [
                'item_type' => 'PRODUCT_ITEM',
                'requests' => $requests,
            ]);

            $json = $res->json() ?? [];
            if ($res->successful()) {
                $firstErr = $json['validation_status'][0]['errors'][0]['message'] ?? null;
                if ($firstErr) {
                    Log::warning('Meta Catalog batch validation error', ['catalog_id' => $this->catalogId(), 'error' => $firstErr, 'body' => $json]);
                    return ['ok' => false, 'message' => $firstErr];
                }
                return ['ok' => true, 'response' => $json];
            }

            Log::warning('Meta Catalog sync failed', ['status' => $res->status(), 'body' => $json]);

            return [
                'ok' => false,
                'message' => $json['error']['message'] ?? ('HTTP ' . $res->status()),
            ];
        } catch (\Throwable $e) {
            Log::error('Meta Catalog sync exception', ['error' => $e->getMessage()]);
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }
}
