<?php

namespace App\Jobs;

use App\Models\Category;
use App\Models\Product;
use App\Services\ShiprocketCheckoutService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class PushFastCheckoutCatalogItem implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    public function __construct(
        public string $itemType,
        public int $itemId
    ) {}

    public function handle(ShiprocketCheckoutService $fastCheckout): void
    {
        if (! $fastCheckout->isEnabled() || ! (bool) setting('fast_checkout_catalog_sync_enabled', true)) {
            return;
        }

        try {
            if ($this->itemType === 'product') {
                $product = Product::find($this->itemId);
                if ($product) {
                    $fastCheckout->pushProductWebhook($product);
                }
            } elseif ($this->itemType === 'category') {
                $category = Category::find($this->itemId);
                if ($category) {
                    $fastCheckout->pushCollectionWebhook($category);
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Fast Checkout catalog webhook sync skipped/failed', [
                'type' => $this->itemType,
                'id' => $this->itemId,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
