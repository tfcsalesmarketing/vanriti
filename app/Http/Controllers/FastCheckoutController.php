<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Services\CartService;
use App\Services\CouponService;
use App\Services\ShiprocketCheckoutService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class FastCheckoutController extends Controller
{
    public function __construct(
        protected ShiprocketCheckoutService $fastCheckout,
        protected CartService $cartService,
        protected CouponService $couponService,
    ) {}

    /**
     * Generate a short-lived Shiprocket Headless Checkout token for Buy Now (single item)
     * or Cart Checkout (full bag + active coupon).
     */
    public function createSession(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'mode' => 'nullable|in:cart,buy_now',
            'product_id' => 'nullable|integer|exists:products,id',
            'variant_id' => 'nullable|integer|exists:product_variants,id',
            'quantity' => 'nullable|integer|min:1|max:50',
        ]);

        $mode = $validated['mode'] ?? (! empty($validated['product_id']) ? 'buy_now' : 'cart');

        $fallbackUrl = $mode === 'buy_now' && ! empty($validated['product_id'])
            ? route('fast-checkout.fallback', [
                'product_id' => (int) $validated['product_id'],
                'variant_id' => ! empty($validated['variant_id']) ? (int) $validated['variant_id'] : null,
                'quantity' => (int) ($validated['quantity'] ?? 1),
            ])
            : route('checkout.index');

        if (! $this->fastCheckout->isEnabled()) {
            return response()->json([
                'success' => false,
                'enabled' => false,
                'fallback_url' => $fallbackUrl,
                'message' => 'Shiprocket Fast Checkout is not active.',
            ]);
        }

        try {
            $cart = null;
            $cartDiscount = null;
            $items = [];

            if ($mode === 'buy_now' && ! empty($validated['product_id'])) {
                $items[] = [
                    'product_id' => (int) $validated['product_id'],
                    'product_variant_id' => ! empty($validated['variant_id']) ? (int) $validated['variant_id'] : null,
                    'quantity' => max(1, (int) ($validated['quantity'] ?? 1)),
                ];
            } else {
                $cart = $this->cartService->getCart();
                $cartItems = $cart->items()->with(['product', 'variant'])->get();

                if ($cartItems->isEmpty()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Your cart is empty.',
                        'fallback_url' => route('cart.index'),
                    ], 422);
                }

                foreach ($cartItems as $ci) {
                    $items[] = [
                        'product_id' => (int) $ci->product_id,
                        'product_variant_id' => $ci->product_variant_id ? (int) $ci->product_variant_id : null,
                        'quantity' => (int) $ci->quantity,
                    ];
                }

                $coupon = $this->couponService->syncSessionCoupon($cart, auth('web')->user());
                if (! empty($coupon['code']) && (float) ($coupon['discount'] ?? 0) > 0) {
                    $cartDiscount = [
                        'coupon_code' => $coupon['code'],
                        'amount' => (float) $coupon['discount'],
                    ];
                }
            }

            $session = $this->fastCheckout->createCheckoutSession(
                $items,
                $cart,
                $cartDiscount,
                ['vanriti_mode' => $mode]
            );

            if (! empty($session['order_id'])) {
                $pending = (array) session('fast_checkout_pending', []);
                $pending[(string) $session['order_id']] = now()->timestamp;
                session(['fast_checkout_pending' => array_slice($pending, -20, 20, true)]);
            }

            return response()->json([
                'success' => true,
                'enabled' => true,
                'token' => $session['token'],
                'expires_at' => $session['expires_at'],
                'order_id' => $session['order_id'],
                'fallback_url' => $fallbackUrl,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Shiprocket Fast Checkout token creation failed', [
                'mode' => $mode,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => false,
                'enabled' => true,
                'fallback_url' => $fallbackUrl,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Graceful fallback when Fast Checkout modal is disabled or CDN/API is temporarily unreachable.
     */
    public function fallback(Request $request): RedirectResponse
    {
        $productId = (int) $request->query('product_id', 0);
        if ($productId > 0) {
            $product = Product::find($productId);
            if ($product && $product->status === 'active') {
                $variantId = $request->query('variant_id') ? (int) $request->query('variant_id') : null;
                $variant = $variantId ? \App\Models\ProductVariant::find($variantId) : null;
                $quantity = max(1, min(10, (int) $request->query('quantity', 1)));

                try {
                    $this->cartService->add($product, $quantity, $variant);
                } catch (\Throwable $e) {
                    return redirect()->route('product.show', $product->slug)
                        ->with('error', $e->getMessage());
                }
            }
        }

        return redirect()->route('checkout.index');
    }

    /**
     * Success redirect handler called by Shiprocket Checkout (?oid=...&ost=SUCCESS).
     */
    public function completeRedirect(Request $request): RedirectResponse
    {
        $oid = trim((string) $request->query('oid', ''));
        $ost = strtoupper(trim((string) $request->query('ost', '')));

        if ($oid === '') {
            return redirect()->route('cart.index')->with('error', 'Missing checkout order reference.');
        }

        if ($ost !== '' && $ost !== 'SUCCESS') {
            return redirect()->route('cart.index')->with('error', 'Fast Checkout was not completed.');
        }

        $order = Order::where('fast_checkout_order_id', $oid)->first();

        if (! $order) {
            try {
                $details = $this->fastCheckout->fetchOrderDetails($oid);
                $resultPayload = is_array($details['result'] ?? null) ? $details['result'] : null;

                if ($resultPayload && strtoupper((string) ($resultPayload['status'] ?? '')) === 'SUCCESS') {
                    $reconciled = $this->fastCheckout->reconcileOrder($resultPayload, 'redirect');
                    $order = $reconciled['order'] ?? null;
                }
            } catch (\Throwable $e) {
                Log::error('Shiprocket Fast Checkout redirect reconciliation failed', [
                    'oid' => $oid,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        if (! $order) {
            return redirect()->route('checkout.index')
                ->with('info', 'We are confirming your Fast Checkout order. Please check My Orders or Track Order in a moment.');
        }

        $pendingMap = (array) session('fast_checkout_pending', []);
        $initiatedInSession = array_key_exists($oid, $pendingMap);

        if ($initiatedInSession) {
            unset($pendingMap[$oid]);
            session(['fast_checkout_pending' => $pendingMap]);

            $verified = (array) session('fast_checkout_verified_orders', []);
            if (! in_array($order->id, $verified, true)) {
                $verified[] = $order->id;
            }
            session(['fast_checkout_verified_orders' => array_slice($verified, -20)]);
        }

        if (auth('web')->id() === $order->user_id) {
            return redirect()->route('checkout.success', $order)
                ->with('success', 'Order placed successfully!');
        }

        if ($initiatedInSession) {
            return redirect()->route('fast-checkout.receipt', $order)
                ->with('success', 'Order placed successfully!');
        }

        return redirect()->route('track', ['order' => $order->order_number])
            ->with('success', "Order {$order->order_number} confirmed!");
    }

    /**
     * Render the order confirmation receipt for a guest session that initiated this Fast Checkout order.
     */
    public function receipt(Order $order): \Illuminate\View\View
    {
        $verified = (array) session('fast_checkout_verified_orders', []);
        $authorized = ($order->user_id !== null && $order->user_id === auth('web')->id())
            || in_array($order->id, $verified, true);

        abort_unless($authorized, 403);

        return app(CheckoutController::class)->renderSuccessView($order);
    }

    /**
     * Catalog Pull API: Paginated list of active products formatted for Shiprocket Checkout.
     * GET /fast-checkout/catalog/products?page=1&limit=100
     */
    public function catalogProducts(Request $request): JsonResponse
    {
        if (! $this->authorizeCatalogRequest($request)) {
            return response()->json(['message' => 'Unauthorized catalog key.'], 401);
        }

        $limit = max(1, min(100, (int) $request->query('limit', 100)));
        $page = max(1, (int) $request->query('page', 1));

        $query = Product::vanriti()
            ->active()
            ->with(['categories', 'images', 'variants.images'])
            ->orderBy('id');

        $total = (clone $query)->count();
        $products = $query->forPage($page, $limit)
            ->get()
            ->map(fn (Product $product) => $this->fastCheckout->formatProduct($product))
            ->values()
            ->all();

        return response()->json([
            'data' => [
                'total' => $total,
                'products' => $products,
            ],
        ]);
    }

    /**
     * Catalog Pull API: Paginated list of active collections (categories) for Shiprocket Checkout.
     * GET /fast-checkout/catalog/collections?page=1&limit=100
     */
    public function catalogCollections(Request $request): JsonResponse
    {
        if (! $this->authorizeCatalogRequest($request)) {
            return response()->json(['message' => 'Unauthorized catalog key.'], 401);
        }

        $limit = max(1, min(100, (int) $request->query('limit', 100)));
        $page = max(1, (int) $request->query('page', 1));

        $query = Category::active()->orderBy('sort_order')->orderBy('id');
        $total = (clone $query)->count();

        $collections = $query->forPage($page, $limit)
            ->get()
            ->map(fn (Category $category) => $this->fastCheckout->formatCollection($category))
            ->values()
            ->all();

        return response()->json([
            'data' => [
                'total' => $total,
                'collections' => $collections,
            ],
        ]);
    }

    /**
     * Catalog Pull API: Products belonging to a collection.
     * GET /fast-checkout/catalog/collection-products?collection_id=123&page=1&limit=100
     */
    public function catalogCollectionProducts(Request $request): JsonResponse
    {
        if (! $this->authorizeCatalogRequest($request)) {
            return response()->json(['message' => 'Unauthorized catalog key.'], 401);
        }

        $collectionId = (int) $request->query('collection_id', 0);
        if ($collectionId <= 0) {
            return response()->json([
                'data' => [
                    'total' => 0,
                    'products' => [],
                ],
            ]);
        }

        $limit = max(1, min(100, (int) $request->query('limit', 100)));
        $page = max(1, (int) $request->query('page', 1));

        $query = Product::vanriti()
            ->active()
            ->whereHas('categories', fn ($q) => $q->where('categories.id', $collectionId))
            ->with(['categories', 'images', 'variants.images'])
            ->orderBy('id');

        $total = (clone $query)->count();
        $products = $query->forPage($page, $limit)
            ->get()
            ->map(fn (Product $product) => $this->fastCheckout->formatProduct($product))
            ->values()
            ->all();

        return response()->json([
            'data' => [
                'total' => $total,
                'products' => $products,
            ],
        ]);
    }

    protected function authorizeCatalogRequest(Request $request): bool
    {
        $configuredKey = $this->fastCheckout->apiKey();
        if ($configuredKey === '') {
            return true;
        }

        $providedKey = trim((string) ($request->header('X-Api-Key') ?: $request->query('api_key', '')));
        if ($providedKey === '') {
            return true;
        }

        return hash_equals($configuredKey, $providedKey);
    }
}
