<?php

namespace App\Services;

use App\Jobs\PushOrderToEkart;
use App\Jobs\SendOpenAiCapiOrder;
use App\Models\Address;
use App\Models\Cart;
use App\Models\Category;
use App\Models\FastCheckoutDropoff;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Analytics\ConversionService;
use App\Services\Analytics\EcommerceDataService;
use App\Services\Analytics\MetaCapiService;
use App\Services\Analytics\OpenAiCapiService;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ShiprocketCheckoutService
{
    /**
     * Offset added to product IDs without variants so every item sent to Shiprocket
     * has a unique positive numeric variant_id of long integer type.
     */
    public const SIMPLE_PRODUCT_VARIANT_OFFSET = 1000000000;

    protected string $productionApiUrl = 'https://checkout-api.shiprocket.com';

    protected string $stagingApiUrl = 'https://fastrr-api-dev.pickrr.com';

    protected string $productionUiCss = 'https://checkout-ui.shiprocket.com/assets/styles/shopify.css';

    protected string $productionUiJs = 'https://checkout-ui.shiprocket.com/assets/js/channels/shopify.js';

    protected string $stagingUiCss = 'https://customcheckoutfastrr.netlify.app/assets/styles/shopify.css';

    protected string $stagingUiJs = 'https://customcheckoutfastrr.netlify.app/assets/js/channels/shopify.js';

    public function __construct(
        protected InventoryService $inventoryService,
        protected GstService $gstService,
        protected EcommerceDataService $ecommerceDataService,
        protected ConversionService $conversionService,
        protected MetaCapiService $metaCapiService,
    ) {}

    public function environment(?string $override = null): string
    {
        $env = strtolower(trim((string) ($override ?: setting('fast_checkout_environment', 'production'))));

        return $env === 'staging' ? 'staging' : 'production';
    }

    public function apiBaseUrl(?string $environment = null): string
    {
        return $this->environment($environment) === 'staging'
            ? $this->stagingApiUrl
            : $this->productionApiUrl;
    }

    public function uiStyleUrl(?string $environment = null): string
    {
        return $this->environment($environment) === 'staging'
            ? $this->stagingUiCss
            : $this->productionUiCss;
    }

    public function uiScriptUrl(?string $environment = null): string
    {
        return $this->environment($environment) === 'staging'
            ? $this->stagingUiJs
            : $this->productionUiJs;
    }

    public function apiKey(?string $override = null): string
    {
        if ($override !== null && trim($override) !== '') {
            return trim($override);
        }

        return trim((string) secret_setting('fast_checkout_api_key', ''));
    }

    public function apiSecret(?string $override = null): string
    {
        if ($override !== null && trim($override) !== '') {
            return trim($override);
        }

        return trim((string) secret_setting('fast_checkout_api_secret', ''));
    }

    public function webhookSecret(): string
    {
        $override = trim((string) secret_setting('fast_checkout_webhook_secret', ''));

        return $override !== '' ? $override : $this->apiSecret();
    }

    public function isEnabled(): bool
    {
        return (bool) setting('fast_checkout_enabled', false)
            && $this->apiKey() !== ''
            && $this->apiSecret() !== '';
    }

    /**
     * Calculate base64-encoded HMAC-SHA256 signature as specified by Shiprocket Checkout APIs.
     */
    public function signPayload(string $rawJson, ?string $secret = null): string
    {
        $key = $secret ?? $this->apiSecret();

        return base64_encode(hash_hmac('sha256', $rawJson, $key, true));
    }

    public function verifyHmac(string $rawBody, ?string $providedHmac, ?string $secret = null): bool
    {
        $resolvedSecret = $secret ?? $this->webhookSecret();
        $signature = trim((string) $providedHmac);

        if ($resolvedSecret === '' || $signature === '') {
            return false;
        }

        $expected = $this->signPayload($rawBody, $resolvedSecret);

        return hash_equals($expected, $signature);
    }

    /**
     * Deterministic numeric Shiprocket variant ID for variants and simple products alike.
     */
    public function toShiprocketVariantId(Product $product, ?ProductVariant $variant = null): string
    {
        if ($variant) {
            return (string) $variant->id;
        }

        return (string) (self::SIMPLE_PRODUCT_VARIANT_OFFSET + (int) $product->id);
    }

    /**
     * Resolve a Shiprocket variant_id back to [Product, ?ProductVariant].
     *
     * @return array{0: Product|null, 1: ProductVariant|null}
     */
    public function resolveItemIds(string|int $shiprocketVariantId): array
    {
        $raw = trim((string) $shiprocketVariantId);
        if ($raw === '') {
            return [null, null];
        }

        if (ctype_digit($raw)) {
            $numeric = (int) $raw;

            if ($numeric > self::SIMPLE_PRODUCT_VARIANT_OFFSET) {
                $productId = $numeric - self::SIMPLE_PRODUCT_VARIANT_OFFSET;
                $product = Product::with(['images', 'categories'])->find($productId);

                return [$product, null];
            }

            $variant = ProductVariant::with(['product.images', 'product.categories'])->find($numeric);
            if ($variant && $variant->product) {
                return [$variant->product, $variant];
            }

            $product = Product::with(['images', 'categories'])->find($numeric);

            return [$product, null];
        }

        $variant = ProductVariant::with(['product.images', 'product.categories'])
            ->where('sku', $raw)
            ->first();

        if ($variant && $variant->product) {
            return [$variant->product, $variant];
        }

        $product = Product::with(['images', 'categories'])->where('sku', $raw)->first();

        return [$product, null];
    }

    /**
     * Generate a Shiprocket Headless Checkout access token for either explicit items (Buy Now)
     * or the current cart. Uses inline `catalog_data` for authoritative Vanriti pricing.
     *
     * @param  array<int, array{product_id: int, product_variant_id?: int|null, quantity: int}>  $requestedItems
     */
    public function createCheckoutSession(
        array $requestedItems,
        ?Cart $cart = null,
        ?array $cartDiscount = null,
        array $customAttributes = []
    ): array {
        if (! $this->isEnabled()) {
            throw new \RuntimeException('Shiprocket Fast Checkout is not configured or enabled.');
        }

        $srItems = [];
        foreach ($requestedItems as $item) {
            $product = Product::with(['images', 'variants.images'])
                ->whereKey((int) ($item['product_id'] ?? 0))
                ->first();

            if (! $product || $product->status !== 'active') {
                throw new \RuntimeException('One or more selected products are unavailable.');
            }

            $variant = null;
            if (! empty($item['product_variant_id'])) {
                $variant = $product->variants->firstWhere('id', (int) $item['product_variant_id'])
                    ?? ProductVariant::find((int) $item['product_variant_id']);
                if (! $variant || $variant->product_id !== $product->id || $variant->status !== 'active') {
                    throw new \RuntimeException("Selected option for {$product->name} is unavailable.");
                }
            } elseif ($product->activeVariants()->exists()) {
                $activeVariants = $product->activeVariants()->with('images')->get();
                $variant = $activeVariants->firstWhere('is_default', true) ?? $activeVariants->first();
            }

            $qty = max(1, (int) ($item['quantity'] ?? 1));
            $stock = $variant ? (int) $variant->stock : (int) $product->stock;

            if ($stock <= 0) {
                throw new \RuntimeException("{$product->name} is currently out of stock.");
            }
            if ($qty > $stock) {
                throw new \RuntimeException("Only {$stock} unit(s) of {$product->name} are available right now.");
            }

            $unitPrice = round((float) ($variant ? $variant->selling_price : $product->selling_price), 2);
            $title = $variant ? ($product->name.' - '.$variant->name) : $product->name;

            $srItems[] = [
                'variant_id' => $this->toShiprocketVariantId($product, $variant),
                'quantity' => $qty,
                'catalog_data' => [
                    'price' => $unitPrice,
                    'name' => Str::limit($title, 180, ''),
                    'image_url' => $this->resolveProductImageUrl($product, $variant),
                ],
            ];
        }

        if ($srItems === []) {
            throw new \RuntimeException('Your checkout bag is empty.');
        }

        $cartData = [
            'items' => $srItems,
            'mobile_app' => false,
        ];

        if ($cartDiscount && ! empty($cartDiscount['coupon_code']) && (float) ($cartDiscount['amount'] ?? 0) > 0) {
            $cartData['cart_discount'] = [
                'coupon_code' => strtoupper(trim((string) $cartDiscount['coupon_code'])),
                'amount' => round((float) $cartDiscount['amount'], 2),
            ];
        }

        $attrs = array_filter([
            'vanriti_cart_id' => $cart?->id ? (string) $cart->id : null,
            'vanriti_user_id' => auth('web')->id() ? (string) auth('web')->id() : null,
            ...$customAttributes,
        ], fn ($v) => $v !== null && $v !== '');

        if ($attrs !== []) {
            $cartData['custom_attributes'] = $attrs;
        }

        $payload = [
            'cart_data' => $cartData,
            'redirect_url' => route('fast-checkout.complete'),
            'timestamp' => now('UTC')->toIso8601ZuluString(),
        ];

        $response = $this->postSigned('/api/v1/access-token/checkout', $payload);

        $token = is_array($response['result'] ?? null) ? ($response['result']['token'] ?? null) : null;
        if (! ($response['ok'] ?? false) || ! is_string($token) || $token === '') {
            $errorMsg = $this->extractErrorMessage($response, 'Unable to initiate Shiprocket Fast Checkout session.');
            throw new \RuntimeException($errorMsg);
        }

        return [
            'ok' => true,
            'token' => $token,
            'expires_at' => $response['result']['expires_at'] ?? null,
            'order_id' => $response['result']['data']['order_id'] ?? null,
        ];
    }

    /**
     * Fetch authoritative order details from Shiprocket Checkout.
     */
    public function fetchOrderDetails(string $shiprocketOrderId): array
    {
        return $this->postSigned('/api/v1/custom-platform-order/details', [
            'order_id' => trim($shiprocketOrderId),
            'timestamp' => now('UTC')->toIso8601ZuluString(),
        ]);
    }

    /**
     * Fetch recent Shiprocket Checkout orders list (used by connection check & failsafe cron).
     */
    public function fetchOrderList(
        Carbon $startDate,
        Carbon $endDate,
        string $status = 'SUCCESS',
        int $limit = 100,
        int $page = 1,
        ?string $apiKey = null,
        ?string $apiSecret = null,
        ?string $environment = null
    ): array {
        return $this->postSigned('/api/v1/custom-platform-order/details/list', [
            'startDate' => $startDate->copy()->utc()->format('Y-m-d\TH:i:s\Z'),
            'endDate' => $endDate->copy()->utc()->format('Y-m-d\TH:i:s\Z'),
            'timestamp' => now('UTC')->format('Y-m-d\TH:i:s.000\Z'),
            'status' => $status,
            'limit' => max(1, min(250, $limit)),
            'page' => max(0, $page),
        ], $apiKey, $apiSecret, $environment);
    }

    /**
     * Admin connection check using either unsaved form credentials or stored credentials.
     */
    public function pingConnection(?string $apiKey = null, ?string $apiSecret = null, ?string $environment = null): array
    {
        $resolvedKey = $this->apiKey($apiKey);
        $resolvedSecret = $this->apiSecret($apiSecret);

        if ($resolvedKey === '' || $resolvedSecret === '') {
            return [
                'success' => false,
                'message' => 'Both Shiprocket Checkout API Key and API Secret are required.',
            ];
        }

        try {
            $now = now('UTC');
            $data = $this->fetchOrderList(
                $now->copy()->subDay(),
                $now,
                'SUCCESS',
                1,
                0,
                $resolvedKey,
                $resolvedSecret,
                $environment
            );

            if (($data['ok'] ?? false) === true && isset($data['result'])) {
                return [
                    'success' => true,
                    'message' => 'Connected to Shiprocket Fast Checkout ('
                        .strtoupper($this->environment($environment))
                        .') successfully!',
                ];
            }

            return [
                'success' => false,
                'message' => $this->extractErrorMessage($data, 'Authentication or endpoint check failed.'),
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'message' => $e->getMessage(),
            ];
        }
    }

    /**
     * Format a Vanriti Product into Shiprocket's Custom Platform Catalog JSON structure.
     */
    public function formatProduct(Product $product): array
    {
        $product->loadMissing(['categories', 'images', 'variants.images']);
        $variants = $product->variants;
        $productImage = $this->resolveProductImageUrl($product, null);

        $formattedVariants = [];
        if ($variants->isNotEmpty()) {
            foreach ($variants as $variant) {
                $grams = (int) max(100, round((float) ($variant->weight ?: $product->weight ?: 500)));
                $formattedVariants[] = [
                    'id' => (int) $this->toShiprocketVariantId($product, $variant),
                    'title' => (string) $variant->name,
                    'price' => number_format((float) $variant->selling_price, 2, '.', ''),
                    'compare_at_price' => number_format((float) ($variant->mrp ?: $variant->selling_price), 2, '.', ''),
                    'sku' => (string) ($variant->sku ?: $product->sku ?: 'VR-'.$product->id.'-'.$variant->id),
                    'quantity' => max(0, (int) $variant->stock),
                    'created_at' => optional($variant->created_at ?? $product->created_at)->toIso8601String(),
                    'updated_at' => optional($variant->updated_at ?? $product->updated_at)->toIso8601String(),
                    'taxable' => (float) ($variant->gst_rate ?? $product->gst_rate ?? 0) > 0,
                    'option_values' => [
                        'Variant' => (string) $variant->name,
                    ],
                    'grams' => $grams,
                    'weight' => round($grams / 1000, 3),
                    'weight_unit' => 'kg',
                    'image' => [
                        'src' => $this->resolveProductImageUrl($product, $variant),
                    ],
                ];
            }
        } else {
            $grams = (int) max(100, round((float) ($product->weight ?: 500)));
            $formattedVariants[] = [
                'id' => (int) $this->toShiprocketVariantId($product, null),
                'title' => 'Default',
                'price' => number_format((float) $product->selling_price, 2, '.', ''),
                'compare_at_price' => number_format((float) ($product->mrp ?: $product->selling_price), 2, '.', ''),
                'sku' => (string) ($product->sku ?: 'VR-'.$product->id),
                'quantity' => max(0, (int) $product->stock),
                'created_at' => optional($product->created_at)->toIso8601String(),
                'updated_at' => optional($product->updated_at)->toIso8601String(),
                'taxable' => (float) ($product->gst_rate ?? 0) > 0,
                'option_values' => [
                    'Size' => (string) ($product->unit ?: 'Standard'),
                ],
                'grams' => $grams,
                'weight' => round($grams / 1000, 3),
                'weight_unit' => 'kg',
                'image' => [
                    'src' => $productImage,
                ],
            ];
        }

        $options = $variants->isNotEmpty()
            ? [['name' => 'Variant', 'values' => $variants->pluck('name')->values()->all()]]
            : [['name' => 'Size', 'values' => [(string) ($product->unit ?: 'Standard')]]];

        return [
            'id' => (int) $product->id,
            'title' => (string) $product->name,
            'body_html' => (string) ($product->short_description ?: strip_tags((string) $product->description) ?: $product->name),
            'vendor' => store_name(),
            'product_type' => (string) ($product->primaryCategory()?->name ?: 'Ayurvedic Wellness'),
            'created_at' => optional($product->created_at)->toIso8601String(),
            'handle' => (string) $product->slug,
            'updated_at' => optional($product->updated_at)->toIso8601String(),
            'tags' => (string) ($product->search_keywords ?: ''),
            'status' => $product->status === 'active' ? 'active' : 'draft',
            'variants' => $formattedVariants,
            'image' => ['src' => $productImage],
            'options' => $options,
        ];
    }

    /**
     * Format a Category into Shiprocket's Collection JSON structure.
     */
    public function formatCollection(Category $category): array
    {
        return [
            'id' => (int) $category->id,
            'updated_at' => optional($category->updated_at)->toIso8601String(),
            'body_html' => (string) ($category->description ?: $category->name),
            'handle' => (string) $category->slug,
            'image' => [
                'src' => image_url($category->image ?: brand_logo_path()),
            ],
            'title' => (string) $category->name,
            'created_at' => optional($category->created_at)->toIso8601String(),
        ];
    }

    public function pushProductWebhook(Product $product): array
    {
        if (! $this->isEnabled() || ! (bool) setting('fast_checkout_catalog_sync_enabled', true)) {
            return ['ok' => false, 'skipped' => true];
        }

        return $this->postSigned('/wh/v1/custom/product', $this->formatProduct($product));
    }

    public function pushCollectionWebhook(Category $category): array
    {
        if (! $this->isEnabled() || ! (bool) setting('fast_checkout_catalog_sync_enabled', true)) {
            return ['ok' => false, 'skipped' => true];
        }

        return $this->postSigned('/wh/v1/custom/collection', $this->formatCollection($category));
    }

    /**
     * Bulk push active categories and products via Shiprocket Catalog Webhooks.
     *
     * @return array{collections: int, products: int, failed: int}
     */
    public function syncAllCatalog(): array
    {
        if (! $this->isEnabled()) {
            throw new \RuntimeException('Shiprocket Fast Checkout must be enabled with valid API credentials first.');
        }

        $collectionsSynced = 0;
        $productsSynced = 0;
        $failed = 0;

        foreach (Category::where('status', 'active')->orderBy('id')->cursor() as $category) {
            try {
                $res = $this->postSigned('/wh/v1/custom/collection', $this->formatCollection($category));
                if (($res['ok'] ?? false) || ($res['result'] ?? false)) {
                    $collectionsSynced++;
                } else {
                    $failed++;
                }
            } catch (\Throwable $e) {
                $failed++;
                Log::warning('Shiprocket Fast Checkout collection sync failed', [
                    'category_id' => $category->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        foreach (Product::query()->with(['categories', 'images', 'variants.images'])->orderBy('id')->cursor() as $product) {
            try {
                $res = $this->postSigned('/wh/v1/custom/product', $this->formatProduct($product));
                if (($res['ok'] ?? false) || ($res['result'] ?? false)) {
                    $productsSynced++;
                } else {
                    $failed++;
                }
            } catch (\Throwable $e) {
                $failed++;
                Log::warning('Shiprocket Fast Checkout product sync failed', [
                    'product_id' => $product->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return [
            'collections' => $collectionsSynced,
            'products' => $productsSynced,
            'failed' => $failed,
        ];
    }

    /**
     * Idempotently convert a Shiprocket Fast Checkout webhook/details payload into a local Order + Payment.
     *
     * @return array{status: string, order: ?Order, message?: string}
     */
    public function reconcileOrder(array $payload, string $sourceContext = 'webhook'): array
    {
        $rawOrderId = trim((string) ($payload['order_id'] ?? ''));
        $rawFastrrId = trim((string) ($payload['fastrr_order_id'] ?? ''));
        $rawId = trim((string) ($payload['id'] ?? ''));
        $rawCheckoutId = trim((string) ($payload['checkout_id'] ?? ''));
        $rawCartId = trim((string) ($payload['cart_id'] ?? $payload['fastrr_cart_id'] ?? ''));

        $candidateIds = array_values(array_unique(array_filter([
            $rawOrderId,
            $rawFastrrId,
            $rawId,
            $rawCheckoutId,
        ], fn (string $v) => $v !== '')));

        $srOrderId = $rawOrderId !== '' ? $rawOrderId : ($rawId !== '' ? $rawId : ($rawFastrrId !== '' ? $rawFastrrId : $rawCheckoutId));
        $srStatus = strtoupper(trim((string) ($payload['status'] ?? '')));

        if ($srOrderId === '') {
            return ['status' => 'invalid', 'order' => null, 'message' => 'Missing Shiprocket order_id.'];
        }

        // Helper closure: finds an existing order regardless of order_status (so CANCELLED orders are NEVER re-created!)
        $findExistingOrder = function (bool $lock = false) use ($candidateIds, $rawCartId, $rawFastrrId): ?Order {
            $query = Order::query()->where(function ($q) use ($candidateIds, $rawCartId, $rawFastrrId) {
                if ($candidateIds !== []) {
                    $q->whereIn('fast_checkout_order_id', $candidateIds);
                }
                if ($rawCartId !== '') {
                    $q->orWhere('fast_checkout_cart_id', $rawCartId);
                }
                if ($rawFastrrId !== '') {
                    $q->orWhere('internal_notes', 'like', '%Fastrr Order #'.$rawFastrrId.'%');
                }
                if ($candidateIds !== []) {
                    $q->orWhereHas('payments', function ($pq) use ($candidateIds) {
                        $pq->whereIn('payment_reference', $candidateIds);
                    });
                }
            });

            if ($lock) {
                $query->lockForUpdate();
            }

            return $query->latest('id')->first();
        };

        if ($srStatus !== 'SUCCESS') {
            try {
                $this->recordDropoff($payload, $sourceContext);
            } catch (\Throwable $e) {
                Log::warning('Fast Checkout drop-off capture failed', ['order_id' => $srOrderId, 'error' => $e->getMessage()]);
            }

            return [
                'status' => 'ignored',
                'order' => $findExistingOrder(false),
                'message' => "Ignoring non-SUCCESS status ({$srStatus}).",
            ];
        }

        // Helper closure: permanent marker check (survives deleting rows from `orders` table!)
        $registryKeys = array_values(array_unique(array_filter(array_merge(
            array_map(fn (string $id) => 'fc_ord_'.$id, $candidateIds),
            $rawCartId !== '' ? ['fc_cart_'.$rawCartId] : []
        ))));

        $wasEverImported = function () use ($registryKeys): bool {
            if ($registryKeys === []) {
                return false;
            }
            try {
                return \App\Models\WhatsAppWebhookLog::whereIn('message_id', $registryKeys)
                    ->where('event_type', 'fc_order_imported')
                    ->exists();
            } catch (\Throwable) {
                return false;
            }
        };

        // Short-circuit duplicate webhooks / cron syncs BEFORE locking or hitting DB writes
        if ($existingFast = $findExistingOrder(false)) {
            Log::info('Fast Checkout: duplicate/existing order skipped (never re-created)', [
                'order_number' => $existingFast->order_number,
                'order_status' => $existingFast->order_status,
                'source' => $sourceContext,
                'candidate_ids' => $candidateIds,
                'cart_id' => $rawCartId,
            ]);

            return ['status' => 'duplicate', 'order' => $existingFast, 'created' => false];
        }

        if ($wasEverImported()) {
            Log::info('Fast Checkout: previously imported order (deleted or archived) skipped forever', [
                'source' => $sourceContext,
                'candidate_ids' => $candidateIds,
                'cart_id' => $rawCartId,
            ]);

            return ['status' => 'duplicate', 'order' => null, 'created' => false];
        }

        // Atomic cross-request lock so simultaneous redirect + webhook CANNOT create 2 orders
        $lockKey = 'fc_reconcile_'.md5(implode('|', $candidateIds ?: [$rawCartId]));
        $lock = \Illuminate\Support\Facades\Cache::lock($lockKey, 20);
        if (! $lock->get()) {
            usleep(400000);
            if ($existingAfterWait = $findExistingOrder(false)) {
                return ['status' => 'duplicate', 'order' => $existingAfterWait, 'created' => false];
            }

            return ['status' => 'duplicate', 'order' => null, 'created' => false];
        }

        try {
            $result = DB::transaction(function () use ($payload, $srOrderId, $sourceContext, $findExistingOrder, $registryKeys, $wasEverImported) {
                $existing = $findExistingOrder(true);

                if ($existing) {
                    return ['status' => 'duplicate', 'order' => $existing, 'created' => false];
                }

                if ($wasEverImported()) {
                    return ['status' => 'duplicate', 'order' => null, 'created' => false];
                }

            $shipAddr = is_array($payload['shipping_address'] ?? null) ? $payload['shipping_address'] : [];
            $billAddr = is_array($payload['billing_address'] ?? null) ? $payload['billing_address'] : $shipAddr;

            $rawPhone = (string) ($payload['phone'] ?? ($shipAddr['phone'] ?? ''));
            $cleanPhone = $this->normalizeIndianPhone($rawPhone);
            $email = $this->cleanEmail($payload['email'] ?? ($shipAddr['email'] ?? null));

            $shipName = $this->combineName(
                $shipAddr['first_name'] ?? null,
                $shipAddr['last_name'] ?? null,
                'Customer'
            );
            $billName = $this->combineName(
                $billAddr['first_name'] ?? null,
                $billAddr['last_name'] ?? null,
                $shipName
            );

            $user = $this->findOrCreateCustomer($shipName, $cleanPhone, $email);
            $this->saveAddressForUser($user, $shipAddr, $shipName, $cleanPhone);

            $incomingItems = $payload['cart_data']['items'] ?? [];
            if (! is_array($incomingItems) || $incomingItems === []) {
                throw new \RuntimeException("Shiprocket order {$srOrderId} contains no line items.");
            }

            $rows = [];
            $computedSubtotal = 0.0;
            $itemDiscountTotal = 0.0;

            foreach ($incomingItems as $item) {
                $variantKey = $item['variant_id'] ?? $item['product_id'] ?? '';
                [$product, $variant] = $this->resolveItemIds($variantKey);

                if (! $product) {
                    throw new \RuntimeException("Unknown Shiprocket variant_id '{$variantKey}' in order {$srOrderId}.");
                }

                $qty = max(1, (int) ($item['quantity'] ?? 1));
                $unitPrice = isset($item['price']) && is_numeric($item['price']) && (float) $item['price'] >= 0
                    ? round((float) $item['price'], 2)
                    : round((float) ($variant ? $variant->selling_price : $product->selling_price), 2);
                $mrp = round((float) ($variant ? ($variant->mrp ?: $unitPrice) : ($product->mrp ?: $unitPrice)), 2);
                $lineTotal = round($unitPrice * $qty, 2);
                $lineDiscount = round(max(0, ($mrp - $unitPrice) * $qty), 2);
                $gstRate = (float) ($variant?->gst_rate ?? $product->gst_rate ?? setting('default_gst_rate', 18));

                $computedSubtotal += $lineTotal;
                $itemDiscountTotal += $lineDiscount;

                $rows[] = [
                    'product' => $product,
                    'variant' => $variant,
                    'product_id' => $product->id,
                    'product_variant_id' => $variant?->id,
                    'product_name' => $product->name,
                    'variant_name' => $variant?->name,
                    'sku' => $variant?->sku ?? $product->sku,
                    'image' => $product->getPrimaryImage()?->image_path,
                    'category_name' => $product->primaryCategory()?->name,
                    'quantity' => $qty,
                    'mrp' => $mrp,
                    'unit_price' => $unitPrice,
                    'discount' => $lineDiscount,
                    'gst_rate' => $gstRate,
                    'total_price' => $lineTotal,
                ];
            }

            $subtotal = isset($payload['subtotal_price']) && is_numeric($payload['subtotal_price']) && (float) $payload['subtotal_price'] > 0
                ? round((float) $payload['subtotal_price'], 2)
                : round($computedSubtotal, 2);

            $couponDiscount = round(max(0, (float) ($payload['coupon_discount'] ?? 0)), 2);
            $prepaidDiscount = round(max(0, (float) ($payload['prepaid_discount'] ?? 0)), 2);
            $rawShipping = $payload['shipping_charges']
                ?? $payload['shipping_charge']
                ?? $payload['shipping_amount']
                ?? ($payload['pricing']['shipping_charges'] ?? 0);
            $shippingCharge = round(max(0, (float) $rawShipping) + max(0, (float) ($payload['cod_charges'] ?? 0)), 2);
            $totalOrderDiscount = min($subtotal, round($couponDiscount + $prepaidDiscount, 2));

            // Allocate coupon + prepaid discount proportionally so per-line taxable + GST reconciles.
            $netTarget = max(0.0, round($subtotal - $totalOrderDiscount, 2));
            if ($computedSubtotal > 0 && $totalOrderDiscount > 0) {
                $factor = max(0.0, ($computedSubtotal - $totalOrderDiscount) / $computedSubtotal);
                foreach ($rows as &$row) {
                    $row['net'] = round($row['total_price'] * $factor, 2);
                }
                unset($row);

                $drift = round($netTarget - array_sum(array_column($rows, 'net')), 2);
                if ($drift != 0.0 && $rows !== []) {
                    $largestKey = collect($rows)->sortByDesc('total_price')->keys()->first();
                    $rows[$largestKey]['net'] = round($rows[$largestKey]['net'] + $drift, 2);
                }
            } else {
                foreach ($rows as &$row) {
                    $row['net'] = $row['total_price'];
                }
                unset($row);
            }

            $taxableAmount = 0.0;
            $taxAmount = 0.0;
            foreach ($rows as &$row) {
                $row['taxable_amount'] = $this->gstService->taxableAmount($row['net'], $row['gst_rate']);
                $row['tax_amount'] = $this->gstService->taxAmount($row['net'], $row['gst_rate']);
                $taxableAmount += $row['taxable_amount'];
                $taxAmount += $row['tax_amount'];
            }
            unset($row);

            $taxableAmount = round($taxableAmount, 2);
            $taxAmount = round($taxAmount, 2);

            $grandTotal = isset($payload['total_amount_payable']) && is_numeric($payload['total_amount_payable']) && (float) $payload['total_amount_payable'] > 0
                ? round((float) $payload['total_amount_payable'], 2)
                : round(max(0, $subtotal + $shippingCharge - $totalOrderDiscount), 2);

            $paymentInfo = $this->resolveFastCheckoutPaymentBreakdown($payload, $grandTotal);
            $paymentMethod = $paymentInfo['payment_method'];
            $paymentStatus = $paymentInfo['payment_status'];
            $amountPaid = $paymentInfo['amount_paid'];
            $amountDue = $paymentInfo['amount_due'];
            $isPaid = $paymentInfo['is_paid'];
            $isPartialCod = $paymentInfo['is_partial_cod'];
            $isCod = $paymentInfo['is_cod'];

            $couponCodes = $payload['coupon_codes'] ?? [];
            $primaryCoupon = is_array($couponCodes) && $couponCodes !== []
                ? strtoupper(trim((string) $couponCodes[0]))
                : null;

            $intraState = $this->gstService->isIntraState((string) ($shipAddr['state'] ?? ($billAddr['state'] ?? '')));
            $taxSplit = $this->gstService->splitTax($taxAmount, $intraState);

            $shipLine2 = trim((string) ($shipAddr['line2'] ?? ''));
            $billLine2 = trim((string) ($billAddr['line2'] ?? ''));
            $fastrrOrderId = trim((string) ($payload['fastrr_order_id'] ?? ''));
            $cartId = trim((string) ($payload['cart_id'] ?? ''));

            $order = Order::create([
                'order_number' => 'TMP-'.Str::upper(Str::random(16)),
                'user_id' => $user->id,
                'billing_name' => $billName,
                'billing_mobile' => $this->normalizeIndianPhone((string) ($billAddr['phone'] ?? $cleanPhone)) ?: $cleanPhone,
                'billing_address_line1' => trim((string) ($billAddr['line1'] ?? ($shipAddr['line1'] ?? ''))),
                'billing_address_line2' => $billLine2 !== '' ? $billLine2 : null,
                'billing_landmark' => ! empty($billAddr['landmark']) ? trim((string) $billAddr['landmark']) : null,
                'billing_city' => trim((string) ($billAddr['city'] ?? ($shipAddr['city'] ?? ''))),
                'billing_state' => trim((string) ($billAddr['state'] ?? ($shipAddr['state'] ?? ''))),
                'billing_pincode' => trim((string) ($billAddr['pincode'] ?? ($shipAddr['pincode'] ?? ''))),
                'billing_country' => trim((string) ($billAddr['country'] ?? 'India')) ?: 'India',
                'shipping_name' => $shipName,
                'shipping_mobile' => $this->normalizeIndianPhone((string) ($shipAddr['phone'] ?? $cleanPhone)) ?: $cleanPhone,
                'shipping_address_line1' => trim((string) ($shipAddr['line1'] ?? '')),
                'shipping_address_line2' => $shipLine2 !== '' ? $shipLine2 : null,
                'shipping_landmark' => ! empty($shipAddr['landmark']) ? trim((string) $shipAddr['landmark']) : null,
                'shipping_city' => trim((string) ($shipAddr['city'] ?? '')),
                'shipping_state' => trim((string) ($shipAddr['state'] ?? '')),
                'shipping_pincode' => trim((string) ($shipAddr['pincode'] ?? '')),
                'shipping_country' => trim((string) ($shipAddr['country'] ?? 'India')) ?: 'India',
                'is_billing_same' => trim((string) ($billAddr['line1'] ?? '')) === trim((string) ($shipAddr['line1'] ?? '')),
                'subtotal' => $subtotal,
                'taxable_amount' => $taxableAmount,
                'discount_amount' => round($itemDiscountTotal, 2),
                'coupon_discount' => $couponDiscount,
                'prepaid_discount' => $prepaidDiscount,
                'coupon_code' => $primaryCoupon,
                'shipping_charge' => $shippingCharge,
                'shipping_method' => $this->resolveFastCheckoutShippingMethod($payload),
                'tax_amount' => $taxAmount,
                'cgst_amount' => $taxSplit['cgst'],
                'sgst_amount' => $taxSplit['sgst'],
                'igst_amount' => $taxSplit['igst'],
                'grand_total' => $grandTotal,
                'amount_due' => $amountDue,
                'amount_paid' => $amountPaid,
                'payment_method' => $paymentMethod,
                'payment_status' => $paymentStatus,
                'checkout_source' => 'shiprocket_fast_checkout',
                'fast_checkout_provider' => 'shiprocket',
                'fast_checkout_order_id' => $srOrderId,
                'fast_checkout_cart_id' => $cartId !== '' ? $cartId : null,
                // Prepaid & Partial COD confirm automatically; pure COD waits on hold for WhatsApp confirmation
                'order_status' => (! $isCod && ($isPaid || ($isPartialCod && $amountPaid > 0) || (bool) setting('auto_confirm_orders', true))) ? 'confirmed' : 'pending',
                'internal_notes' => trim(implode(' | ', array_filter([
                    'Shiprocket Fast Checkout ('.$sourceContext.')',
                    $fastrrOrderId !== '' ? 'Fastrr Order #'.$fastrrOrderId : null,
                    ! empty($payload['rto_prediction']) ? 'RTO Risk: '.strtoupper((string) $payload['rto_prediction']) : null,
                    ! empty($payload['edd']) ? 'EDD: '.$payload['edd'] : null,
                ]))),
            ]);

            $order->update(['order_number' => generate_order_number($order->id)]);

            foreach ($rows as $row) {
                /** @var Product $product */
                $product = $row['product'];
                /** @var ?ProductVariant $variant */
                $variant = $row['variant'];

                unset($row['product'], $row['variant'], $row['net']);
                OrderItem::create([...$row, 'order_id' => $order->id]);

                $stockable = $variant ?? $product;
                $this->inventoryService->withReference(
                    'sale',
                    $stockable,
                    $order,
                    -$row['quantity'],
                    "Fast Checkout Order {$order->order_number}"
                );
            }

            $firstPayment = $paymentInfo['first_online_payment'];

            if ($isPartialCod) {
                if ($amountPaid > 0) {
                    Payment::create([
                        'order_id' => $order->id,
                        'payment_reference' => $firstPayment['txn_id'] ?? $firstPayment['pg_transaction_id'] ?? $srOrderId,
                        'gateway' => strtolower((string) ($firstPayment['gateway'] ?? 'shiprocket_checkout')),
                        'method' => strtolower((string) ($firstPayment['payment_method'] ?? 'prepaid')),
                        'amount' => $amountPaid,
                        'status' => 'paid',
                        'gateway_response' => $payload,
                        'paid_at' => now(),
                    ]);
                }

                if ($amountDue > 0) {
                    Payment::create([
                        'order_id' => $order->id,
                        'payment_reference' => $srOrderId.'-COD',
                        'gateway' => 'cod',
                        'method' => 'cod',
                        'amount' => $amountDue,
                        'status' => 'pending',
                        'gateway_response' => ['partial_cod_balance' => true, 'fastrr_order_id' => $srOrderId],
                    ]);
                }
            } else {
                Payment::create([
                    'order_id' => $order->id,
                    'payment_reference' => $firstPayment['txn_id'] ?? $firstPayment['pg_transaction_id'] ?? $srOrderId,
                    'gateway' => strtolower((string) ($firstPayment['gateway'] ?? 'shiprocket_checkout')),
                    'method' => $isCod ? 'cod' : strtolower((string) ($firstPayment['payment_method'] ?? 'prepaid')),
                    'amount' => $grandTotal,
                    'status' => $isPaid ? 'paid' : 'pending',
                    'gateway_response' => $payload,
                    'paid_at' => $isPaid ? now() : null,
                ]);
            }

            $historyPaymentLabel = $isPartialCod
                ? 'Partial COD: ₹'.number_format($amountPaid, 2).' Paid Online, ₹'.number_format($amountDue, 2).' COD Due'
                : ($isPaid ? 'Prepaid Verified' : 'COD — On Hold awaiting WhatsApp confirmation');

            OrderStatusHistory::create([
                'order_id' => $order->id,
                'status' => $order->order_status,
                'old_status' => null,
                'description' => "Order received via Shiprocket Fast Checkout ({$historyPaymentLabel}).",
            ]);

            // Clear user's cart so checked-out items don't linger in bag
            $this->clearCustomerCart($user, $payload);

            // Permanently record every ID for this Fast Checkout order so deleting it
            // from `orders` can NEVER cause webhooks or the 15-min cron to re-create it.
            try {
                foreach ($registryKeys as $rKey) {
                    \App\Models\WhatsAppWebhookLog::firstOrCreate(
                        ['message_id' => $rKey],
                        [
                            'from_phone' => (string) ($cleanPhone ?: 'system'),
                            'event_type' => 'fc_order_imported',
                            'payload' => ['order_number' => $order->order_number, 'source' => $sourceContext],
                            'processed' => true,
                        ]
                    );
                }
            } catch (\Throwable $e) {
                Log::warning('Fast Checkout registry log failed', ['error' => $e->getMessage()]);
            }

            return ['status' => 'created', 'order' => $order->fresh(['items', 'user']), 'created' => true];
            });
        } finally {
            optional($lock)->release();
        }

        /** @var Order $order */
        $order = $result['order'];
        if (! ($result['created'] ?? false) || ! $order) {
            return $result;
        }

        // Post-commit side effects: notifications, conversion ledgers, COD confirmation prompt, and Ekart fulfillment.
        try {
            $notify = app(NotificationService::class);
            if ($order->payment_method === 'cod') {
                // Keep COD on hold; notify via email/DB as pending and send 1-Tap WhatsApp COD confirmation
                $notify->orderStatusChanged($order, 'pending');
                app(CodConfirmationService::class)->dispatchPrompt($order);
            } elseif ($order->payment_status === 'paid') {
                $notify->paymentSuccessful($order);
            } else {
                $notify->orderPlaced($order);
            }
        } catch (\Throwable $e) {
            Log::warning('Fast Checkout notification error', ['order' => $order->order_number, 'error' => $e->getMessage()]);
        }

        try {
            if ($this->ecommerceDataService->purchaseEligible($order)) {
                $this->conversionService->recordPurchase($order);
                $this->conversionService->recordOpenAiOrderCreated($order);

                if (trim((string) setting('meta_capi_access_token', '')) !== '') {
                    $this->metaCapiService->deliver($order, [
                        'event_source_url' => route('checkout.success', $order),
                    ]);
                }

                $openai = app(OpenAiCapiService::class);
                if ($openai->isConfigured()) {
                    SendOpenAiCapiOrder::dispatch($order, $order->oppref, null, true);
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Fast Checkout analytics dispatch error', ['order' => $order->order_number, 'error' => $e->getMessage()]);
        }

        if (! $order->isCodLike() || $order->isPartialCod()) {
            if ((bool) setting('fast_checkout_sync_to_ekart', true) && (bool) setting('ekart_enabled', false)) {
                if (in_array($order->payment_status, ['paid', 'partially_paid'], true) || $order->order_status === 'confirmed') {
                    PushOrderToEkart::dispatch($order);
                }
            }
        }

        try {
            $this->markMatchingDropoffsRecovered($order);
        } catch (\Throwable) {
            // Best-effort tracking link
        }

        return ['status' => 'created', 'order' => $order];
    }

    /**
     * Persist an abandoned / dropped-off Shiprocket Fastrr checkout session
     * along with the customer's exit feedback reason, stage, items, and raw payload.
     *
     * @param  array<string, mixed>  $payload
     */
    public function recordDropoff(array $payload, string $source = 'webhook'): FastCheckoutDropoff
    {
        $nested = is_array($payload['data'] ?? null) ? $payload['data'] : [];
        $data = $nested !== [] ? array_merge($payload, $nested) : $payload;

        $customer = is_array($data['customer'] ?? null) ? $data['customer'] : [];
        $shipAddr = is_array($data['shipping_address'] ?? null) ? $data['shipping_address'] : [];
        $pricing = is_array($data['pricing'] ?? null) ? $data['pricing'] : [];

        $srOrderId = trim((string) ($data['order_id'] ?? $data['fastrr_order_id'] ?? $data['checkout_id'] ?? ''));
        $srCartId = trim((string) ($data['cart_id'] ?? $data['fastrr_cart_id'] ?? $data['cart_token'] ?? ''));

        $eventType = Str::limit(
            strtolower(trim((string) ($data['event'] ?? $data['event_type'] ?? $data['webhook_event'] ?? 'abandoned'))),
            60,
            ''
        ) ?: 'abandoned';

        $status = Str::limit(
            strtoupper(trim((string) ($data['status'] ?? $data['payment_status'] ?? $data['checkout_status'] ?? 'ABANDONED'))),
            60,
            ''
        ) ?: 'ABANDONED';

        $stage = $this->firstNonEmptyString([
            $data['checkout_stage'] ?? null,
            $data['stage'] ?? null,
            $data['last_step'] ?? null,
            $data['step'] ?? null,
            $data['abandon_stage'] ?? null,
            $data['checkout_status'] ?? null,
            $data['status'] ?? null,
        ], 80);

        $firstPayment = is_array($data['payments'] ?? null) && ! empty($data['payments']) && is_array($data['payments'][0])
            ? $data['payments'][0]
            : [];
        $exitFeedback = is_array($data['exit_feedback'] ?? null) ? $data['exit_feedback'] : [];
        $feedbackObj = is_array($data['feedback'] ?? null) ? $data['feedback'] : [];

        $reason = $this->firstNonEmptyString([
            $data['dropoff_reason'] ?? null,
            $data['drop_off_reason'] ?? null,
            $data['abandon_reason'] ?? null,
            $data['abandonment_reason'] ?? null,
            $data['exit_reason'] ?? null,
            $data['cancellation_reason'] ?? null,
            $data['cancel_reason'] ?? null,
            $data['feedback_reason'] ?? null,
            $data['customer_reason'] ?? null,
            $exitFeedback['reason'] ?? null,
            $exitFeedback['comment'] ?? null,
            $feedbackObj['reason'] ?? null,
            $feedbackObj['message'] ?? null,
            $feedbackObj['comment'] ?? null,
            $data['reason'] ?? null,
            $data['feedback'] ?? null,
            $data['comment'] ?? null,
            $data['comments'] ?? null,
            $data['exit_comment'] ?? null,
            $data['dropoff_note'] ?? null,
            $data['note'] ?? null,
            $data['notes'] ?? null,
            $data['failure_reason'] ?? null,
            $data['error_message'] ?? null,
            $firstPayment['error_description'] ?? null,
            $firstPayment['failure_reason'] ?? null,
        ], 255);

        $rawPhone = (string) ($data['phone'] ?? $customer['phone'] ?? $shipAddr['phone'] ?? '');
        $cleanPhone = $this->normalizeIndianPhone($rawPhone);
        $email = $this->cleanEmail($data['email'] ?? $customer['email'] ?? $shipAddr['email'] ?? null);

        $name = $this->firstNonEmptyString([
            $this->combineName(
                $customer['first_name'] ?? ($shipAddr['first_name'] ?? null),
                $customer['last_name'] ?? ($shipAddr['last_name'] ?? null),
                ''
            ),
            $customer['name'] ?? null,
            $data['name'] ?? null,
        ], 120);

        $userId = null;
        if ($cleanPhone !== '' || $email !== null) {
            $user = User::query()
                ->when($cleanPhone !== '', fn ($q) => $q->where('phone', $cleanPhone)->orWhere('phone', '91'.$cleanPhone)->orWhere('phone', '+91'.$cleanPhone))
                ->when($email !== null, fn ($q) => $cleanPhone !== '' ? $q->orWhere('email', $email) : $q->where('email', $email))
                ->first();
            $userId = $user?->id;
        }

        $incomingItems = $data['cart_data']['items'] ?? $data['items'] ?? $data['line_items'] ?? [];
        $parsedItems = [];
        $computedTotal = 0.0;
        $itemsCount = 0;

        if (is_array($incomingItems)) {
            foreach ($incomingItems as $item) {
                if (! is_array($item)) {
                    continue;
                }

                $variantKey = $item['variant_id'] ?? $item['product_id'] ?? '';
                [$product, $variant] = $variantKey !== '' ? $this->resolveItemIds($variantKey) : [null, null];

                $qty = max(1, (int) ($item['quantity'] ?? 1));
                $price = isset($item['price']) && is_numeric($item['price'])
                    ? round((float) $item['price'], 2)
                    : round((float) ($variant?->selling_price ?? $product?->selling_price ?? 0), 2);

                $itemName = $product
                    ? ($product->name.($variant ? ' - '.$variant->name : ''))
                    : ($item['name'] ?? $item['title'] ?? 'Product');

                $parsedItems[] = [
                    'product_id' => $product?->id,
                    'product_variant_id' => $variant?->id,
                    'sku' => $variant?->sku ?? $product?->sku ?? ($item['sku'] ?? null),
                    'name' => $itemName,
                    'quantity' => $qty,
                    'price' => $price,
                    'image_url' => $product ? $this->resolveProductImageUrl($product, $variant) : ($item['image_url'] ?? null),
                ];

                $computedTotal += round($price * $qty, 2);
                $itemsCount += $qty;
            }
        }

        $totalCandidate = $data['total_amount_payable']
            ?? $pricing['total']
            ?? $data['subtotal_price']
            ?? $data['total']
            ?? $data['cart_total']
            ?? $data['amount']
            ?? null;
        $cartTotal = is_numeric($totalCandidate) && (float) $totalCandidate > 0
            ? round((float) $totalCandidate, 2)
            : round($computedTotal, 2);

        $checkoutUrl = $this->firstNonEmptyString([
            $data['checkout_url'] ?? null,
            $data['abandoned_checkout_url'] ?? null,
            $data['recovery_url'] ?? null,
            $data['resume_url'] ?? null,
        ], 1000);

        $existing = null;
        if ($srCartId !== '') {
            $existing = FastCheckoutDropoff::where('fastrr_cart_id', $srCartId)->latest('id')->first();
        }
        if (! $existing && $srOrderId !== '') {
            $existing = FastCheckoutDropoff::where('fastrr_order_id', $srOrderId)->latest('id')->first();
        }

        $attributes = [
            'user_id' => $userId ?? $existing?->user_id,
            'fastrr_order_id' => $srOrderId !== '' ? $srOrderId : $existing?->fastrr_order_id,
            'fastrr_cart_id' => $srCartId !== '' ? $srCartId : $existing?->fastrr_cart_id,
            'event_type' => $eventType,
            'status' => $status,
            'checkout_stage' => $stage ?: $existing?->checkout_stage,
            'dropoff_reason' => $reason ?: $existing?->dropoff_reason,
            'customer_name' => $name ?: $existing?->customer_name,
            'customer_phone' => $cleanPhone !== '' ? $cleanPhone : $existing?->customer_phone,
            'customer_email' => $email ?: $existing?->customer_email,
            'cart_total' => $cartTotal > 0 ? $cartTotal : ($existing?->cart_total ?? 0),
            'items_count' => $itemsCount > 0 ? $itemsCount : ($existing?->items_count ?? 0),
            'items' => $parsedItems !== [] ? $parsedItems : ($existing?->items ?? []),
            'checkout_url' => $checkoutUrl ?: $existing?->checkout_url,
            'source' => $source,
            'raw_payload' => $payload,
            'dropped_at' => $existing?->dropped_at ?? now(),
        ];

        if ($existing) {
            $existing->update($attributes);

            return $existing->fresh();
        }

        return FastCheckoutDropoff::create($attributes);
    }

    protected function markMatchingDropoffsRecovered(Order $order): void
    {
        $srOrderId = trim((string) ($order->fast_checkout_order_id ?? ''));
        $srCartId = trim((string) ($order->fast_checkout_cart_id ?? ''));
        $phone = $this->normalizeIndianPhone((string) ($order->shipping_mobile ?? ''));

        if ($srOrderId === '' && $srCartId === '' && $phone === '') {
            return;
        }

        FastCheckoutDropoff::query()
            ->where('is_recovered', false)
            ->where(function ($q) use ($srOrderId, $srCartId, $phone) {
                $hasClause = false;
                if ($srOrderId !== '') {
                    $q->where('fastrr_order_id', $srOrderId);
                    $hasClause = true;
                }
                if ($srCartId !== '') {
                    $hasClause ? $q->orWhere('fastrr_cart_id', $srCartId) : $q->where('fastrr_cart_id', $srCartId);
                    $hasClause = true;
                }
                if ($phone !== '') {
                    $fn = fn ($sub) => $sub->where('customer_phone', $phone)->where('created_at', '>=', now()->subHours(48));
                    $hasClause ? $q->orWhere($fn) : $q->where($fn);
                }
            })
            ->update([
                'is_recovered' => true,
                'recovered_at' => now(),
                'order_id' => $order->id,
            ]);
    }

    /**
     * @param  array<int, mixed>  $candidates
     */
    protected function firstNonEmptyString(array $candidates, int $maxLength = 255): ?string
    {
        foreach ($candidates as $candidate) {
            if (! is_scalar($candidate)) {
                continue;
            }
            $value = trim((string) $candidate);
            if ($value !== '') {
                return Str::limit($value, $maxLength, '');
            }
        }

        return null;
    }

    /**
     * Resolve payment_method, payment_status, amount_paid, and amount_due from a Fastrr payload,
     * supporting Prepaid, COD, and Partial COD (advance online + remaining COD balance).
     *
     * @param  array<string, mixed>  $payload
     * @return array{
     *     payment_method: string,
     *     payment_status: string,
     *     amount_paid: float,
     *     amount_due: float,
     *     is_paid: bool,
     *     is_partial_cod: bool,
     *     is_cod: bool,
     *     first_online_payment: array<string, mixed>
     * }
     */
    protected function resolveFastCheckoutPaymentBreakdown(array $payload, float $grandTotal): array
    {
        $rawType = strtoupper(trim((string) ($payload['payment_type'] ?? 'PREPAID')));
        $normalizedType = str_replace(['-', ' '], '_', $rawType);
        $srPayStatus = strtolower(trim((string) ($payload['payment_status'] ?? '')));

        $paymentsList = is_array($payload['payments'] ?? null) ? $payload['payments'] : [];
        $onlinePaidSum = 0.0;
        $firstOnlinePayment = [];

        foreach ($paymentsList as $entry) {
            if (! is_array($entry)) {
                continue;
            }
            if ($firstOnlinePayment === [] && strtoupper((string) ($entry['payment_method'] ?? '')) !== 'COD') {
                $firstOnlinePayment = $entry;
            }
            $entryStatus = strtolower(trim((string) ($entry['payment_status'] ?? $entry['status'] ?? $srPayStatus)));
            $entryMethod = strtolower(trim((string) ($entry['payment_method'] ?? '')));
            if ($entryMethod !== 'cod' && in_array($entryStatus, ['success', 'paid', 'captured'], true)) {
                $onlinePaidSum += max(0.0, (float) ($entry['amount'] ?? 0));
            }
        }

        if ($firstOnlinePayment === [] && ! empty($paymentsList) && is_array($paymentsList[0])) {
            $firstOnlinePayment = $paymentsList[0];
        }

        $onlinePaidSum = round($onlinePaidSum, 2);

        $explicitAdvance = null;
        foreach (['prepaid_amount_paid', 'advance_amount', 'partial_cod_amount', 'paid_amount'] as $advKey) {
            if (isset($payload[$advKey]) && is_numeric($payload[$advKey])) {
                $explicitAdvance = round(max(0.0, (float) $payload[$advKey]), 2);
                break;
            }
        }

        $explicitCodDue = null;
        foreach (['cod_amount_due', 'cod_amount', 'balance_due'] as $dueKey) {
            if (isset($payload[$dueKey]) && is_numeric($payload[$dueKey])) {
                $explicitCodDue = round(max(0.0, (float) $payload[$dueKey]), 2);
                break;
            }
        }

        $advancePaid = $onlinePaidSum > 0
            ? $onlinePaidSum
            : ($explicitAdvance ?? ($explicitCodDue !== null ? max(0.0, round($grandTotal - $explicitCodDue, 2)) : 0.0));

        $isExplicitCod = in_array($normalizedType, ['CASH_ON_DELIVERY', 'COD'], true);
        $isExplicitPartialCod = in_array($normalizedType, ['PARTIAL_COD', 'PARTIALCOD'], true);
        $isSplitDetected = ! $isExplicitCod && $advancePaid > 0 && $grandTotal > 0 && $advancePaid < ($grandTotal - 0.01);

        if ($isExplicitPartialCod || $isSplitDetected) {
            $amountPaid = min($grandTotal, round($advancePaid, 2));
            $amountDue = max(0.0, round($grandTotal - $amountPaid, 2));
            $status = $amountDue <= 0.0 ? 'paid' : ($amountPaid > 0.0 ? 'partially_paid' : 'pending');

            return [
                'payment_method' => 'partial_cod',
                'payment_status' => $status,
                'amount_paid' => $amountPaid,
                'amount_due' => $amountDue,
                'is_paid' => $status === 'paid',
                'is_partial_cod' => true,
                'is_cod' => false,
                'first_online_payment' => $firstOnlinePayment,
            ];
        }

        if ($isExplicitCod) {
            return [
                'payment_method' => 'cod',
                'payment_status' => 'pending',
                'amount_paid' => 0.0,
                'amount_due' => $grandTotal,
                'is_paid' => false,
                'is_partial_cod' => false,
                'is_cod' => true,
                'first_online_payment' => $firstOnlinePayment,
            ];
        }

        $isPaid = in_array($srPayStatus, ['success', 'paid', 'captured'], true);

        return [
            'payment_method' => 'prepaid',
            'payment_status' => $isPaid ? 'paid' : 'pending',
            'amount_paid' => $isPaid ? $grandTotal : 0.0,
            'amount_due' => $isPaid ? 0.0 : $grandTotal,
            'is_paid' => $isPaid,
            'is_partial_cod' => false,
            'is_cod' => false,
            'first_online_payment' => $firstOnlinePayment,
        ];
    }

    /**
     * Execute a signed POST request against Shiprocket Checkout API.
     */
    protected function postSigned(
        string $path,
        array $payload,
        ?string $apiKey = null,
        ?string $apiSecret = null,
        ?string $environment = null
    ): array {
        $key = $this->apiKey($apiKey);
        $secret = $this->apiSecret($apiSecret);

        if ($key === '' || $secret === '') {
            throw new \RuntimeException('Shiprocket Fast Checkout API Key or Secret is missing.');
        }

        $rawJson = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if (! is_string($rawJson)) {
            throw new \RuntimeException('Failed to encode Shiprocket Fast Checkout payload.');
        }

        $hmac = $this->signPayload($rawJson, $secret);
        $url = $this->apiBaseUrl($environment).$path;

        $response = Http::timeout(20)
            ->withHeaders([
                'X-Api-Key' => $key,
                'X-Api-HMAC-SHA256' => $hmac,
                'Accept' => 'application/json',
            ])
            ->withBody($rawJson, 'application/json')
            ->post($url);

        $json = $response->json();

        if ($response->failed() && ! is_array($json)) {
            throw new \RuntimeException("Shiprocket Checkout API error (HTTP {$response->status()}): ".$response->body());
        }

        return is_array($json) ? $json : ['ok' => false, 'status_code' => $response->status()];
    }

    /**
     * Extract a meaningful error message from Shiprocket Fast Checkout JSON error responses.
     */
    protected function extractErrorMessage(array $response, string $fallback): string
    {
        if (is_array($response['error'] ?? null) && is_string($response['error']['message'] ?? null) && trim($response['error']['message']) !== '') {
            return trim($response['error']['message']);
        }

        foreach (['error', 'message'] as $key) {
            if (is_string($response[$key] ?? null) && trim($response[$key]) !== '') {
                return trim($response[$key]);
            }
        }

        if (($response['ok'] ?? true) === false && is_string($response['result'] ?? null) && trim($response['result']) !== '') {
            return trim($response['result']);
        }

        if (is_string($response['code'] ?? null) && trim($response['code']) !== '') {
            return trim($response['code']);
        }

        return $fallback;
    }

    protected function resolveProductImageUrl(Product $product, ?ProductVariant $variant = null): string
    {
        if ($variant && $variant->images->isNotEmpty()) {
            return image_url($variant->images->first()->image_path);
        }

        $primary = $product->getPrimaryImage();
        if ($primary && ! empty($primary->image_path)) {
            return image_url($primary->image_path);
        }

        return image_url(brand_logo_path());
    }

    protected function normalizeIndianPhone(string $raw): string
    {
        $digits = preg_replace('/\D/', '', $raw) ?: '';

        return strlen($digits) >= 10 ? substr($digits, -10) : $digits;
    }

    protected function cleanEmail(mixed $email): ?string
    {
        $clean = strtolower(trim((string) $email));

        return filter_var($clean, FILTER_VALIDATE_EMAIL) ? $clean : null;
    }

    protected function combineName(?string $first, ?string $last, string $fallback = 'Customer'): string
    {
        $full = trim(trim((string) $first).' '.trim((string) $last));

        return $full !== '' ? $full : $fallback;
    }

    protected function findOrCreateCustomer(string $name, string $phone, ?string $email): User
    {
        $user = null;
        if ($phone !== '') {
            $user = User::where(function ($q) use ($phone) {
                $q->where('phone', $phone)
                    ->orWhere('phone', '+91'.$phone)
                    ->orWhere('phone', '0'.$phone);
            })->first();
        }

        if (! $user && $email !== null) {
            $user = User::where('email', $email)->first();
        }

        if ($user) {
            return $user;
        }

        return User::create([
            'name' => $name,
            'phone' => $phone !== '' ? $phone : null,
            'email' => $email,
            'phone_verified_at' => $phone !== '' ? now() : null,
            'password' => bcrypt(Str::random(24)),
            'status' => 'active',
        ]);
    }

    protected function saveAddressForUser(User $user, array $addr, string $name, string $cleanPhone): void
    {
        $line1 = trim((string) ($addr['line1'] ?? ''));
        $pincode = trim((string) ($addr['pincode'] ?? ''));
        if ($line1 === '' || $pincode === '') {
            return;
        }

        $user->addresses()->firstOrCreate(
            [
                'address_line1' => $line1,
                'pincode' => $pincode,
            ],
            [
                'full_name' => $name,
                'mobile' => $this->normalizeIndianPhone((string) ($addr['phone'] ?? $cleanPhone)) ?: $cleanPhone,
                'address_line2' => ! empty($addr['line2']) ? trim((string) $addr['line2']) : null,
                'landmark' => ! empty($addr['landmark']) ? trim((string) $addr['landmark']) : null,
                'city' => trim((string) ($addr['city'] ?? '')),
                'state' => trim((string) ($addr['state'] ?? '')),
                'country' => trim((string) ($addr['country'] ?? 'India')) ?: 'India',
                'type' => 'home',
                'is_default' => $user->addresses()->count() === 0,
            ]
        );
    }

    protected function clearCustomerCart(User $user, array $payload): void
    {
        $cartId = (int) ($payload['custom_attributes']['vanriti_cart_id'] ?? 0);
        if ($cartId > 0) {
            Cart::find($cartId)?->items()->delete();
        }

        Cart::where('owner_type', User::class)
            ->where('owner_id', $user->id)
            ->get()
            ->each(fn (Cart $cart) => $cart->items()->delete());
    }

    /**
     * Resolve customer-selected delivery option (standard vs express) from Fastrr payload.
     */
    protected function resolveFastCheckoutShippingMethod(array $payload): string
    {
        $raw = strtolower(trim((string) (
            $payload['shipping_plan']
            ?? $payload['shipping_method']
            ?? $payload['delivery_type']
            ?? $payload['shipping_option']
            ?? $payload['shipping_type']
            ?? 'standard'
        )));

        if (str_contains($raw, 'express') || str_contains($raw, 'air')) {
            return 'express';
        }

        return 'standard';
    }
}
