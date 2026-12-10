<?php

namespace Tests\Feature;

use App\Jobs\PushOrderToDelhivery;
use App\Models\Admin;
use App\Models\Cart;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\User;
use App\Services\ShiprocketCheckoutService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class FastCheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected string $apiKey = 'sr_test_key_123';

    protected string $apiSecret = 'sr_test_secret_456';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SettingsSeeder::class);
        $this->seed(RolesAndPermissionsSeeder::class);
        Notification::fake();
    }

    protected function enableFastCheckout(string $env = 'staging', bool $syncToDelhivery = true): void
    {
        Setting::where('key', 'fast_checkout_enabled')->update(['value' => '1']);
        Setting::where('key', 'fast_checkout_environment')->update(['value' => $env]);
        Setting::where('key', 'fast_checkout_api_key')->update(['value' => $this->apiKey]);
        Setting::where('key', 'fast_checkout_api_secret')->update(['value' => Crypt::encryptString($this->apiSecret)]);
        Setting::where('key', 'fast_checkout_sync_to_delhivery')->update(['value' => $syncToDelhivery ? '1' : '0']);
    }

    public function test_product_card_renders_buy_now_button_with_add_to_cart_button(): void
    {
        $mainCategory = Category::factory()->active()->create(['name' => 'Hair Care']);
        $subCategory = Category::factory()->active()->create(['name' => 'Hair Oils', 'parent_id' => $mainCategory->id]);
        $product = Product::factory()->active()->create([
            'name' => 'Amla Hair Elixir for Deep Root Nourishment',
            'stock' => 25,
        ]);
        $product->categories()->attach($subCategory->id, ['is_primary' => true]);

        $response = $this->get(route('shop.index'));
        $response->assertOk();
        $response->assertSee('Amla Hair Elixir for Deep Root Nourishment');
        $response->assertSee('Hair Care | Hair Oils');
        $response->assertSee('vr-card-top-actions', false);
        $response->assertSee('vr-wish-btn', false);
        $response->assertSee('vr-card-cart-btn js-add-cart', false);
        $response->assertSee('Buy Now');
        $response->assertSee('js-card-buy-now', false);
        $response->assertSee('data-product-id="'.$product->id.'"', false);
    }

    public function test_storefront_layout_loads_shiprocket_ui_assets_only_when_enabled(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('checkout-ui.shiprocket.com/assets/js/channels/shopify.js', false);

        $this->enableFastCheckout('production');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('https://checkout-ui.shiprocket.com/assets/styles/shopify.css', false)
            ->assertSee('https://checkout-ui.shiprocket.com/assets/js/channels/shopify.js', false);
    }

    public function test_create_session_signs_payload_with_base64_hmac_and_includes_catalog_data_and_coupon(): void
    {
        $this->enableFastCheckout('staging');

        $user = User::factory()->create();
        $product = Product::factory()->active()->create([
            'name' => 'Neem Face Wash',
            'selling_price' => 450.00,
            'stock' => 20,
        ]);

        $this->actingAs($user, 'web')->post(route('cart.add', $product), ['quantity' => 2]);

        Http::fake([
            'https://fastrr-api-dev.pickrr.com/api/v1/access-token/checkout' => Http::response([
                'ok' => true,
                'result' => [
                    'token' => 'tok_sr_cart_123',
                    'expires_at' => '2026-12-08T18:00:00Z',
                    'data' => [
                        'order_id' => '686233cd1ff136306c2bf499',
                    ],
                ],
            ], 200),
        ]);

        $res = $this->actingAs($user, 'web')
            ->postJson(route('fast-checkout.session'), ['mode' => 'cart']);

        $this->assertSame(200, $res->status(), (string) $res->getContent());
        $res->assertOk()
            ->assertJson([
                'success' => true,
                'enabled' => true,
                'token' => 'tok_sr_cart_123',
                'order_id' => '686233cd1ff136306c2bf499',
            ]);

        Http::assertSent(function ($request) use ($product) {
            $body = $request->body();
            $expectedHmac = base64_encode(hash_hmac('sha256', $body, $this->apiSecret, true));
            $decoded = json_decode($body, true);

            $expectedVariantId = (string) (ShiprocketCheckoutService::SIMPLE_PRODUCT_VARIANT_OFFSET + $product->id);

            return $request->url() === 'https://fastrr-api-dev.pickrr.com/api/v1/access-token/checkout'
                && $request->header('X-Api-Key')[0] === $this->apiKey
                && $request->header('X-Api-HMAC-SHA256')[0] === $expectedHmac
                && ($decoded['cart_data']['items'][0]['variant_id'] ?? null) === $expectedVariantId
                && (int) ($decoded['cart_data']['items'][0]['quantity'] ?? 0) === 2
                && (float) ($decoded['cart_data']['items'][0]['catalog_data']['price'] ?? 0) === 450.0
                && ! isset($decoded['cart_data']['cart_discount']);
        });
    }

    public function test_buy_now_session_and_fallback_work_for_variant_and_simple_products(): void
    {
        $this->enableFastCheckout('production');

        $product = Product::factory()->active()->create(['selling_price' => 300, 'stock' => 10]);
        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'name' => '200ml',
            'sku' => 'VR-TEST-200',
            'mrp' => 399,
            'selling_price' => 299,
            'stock' => 8,
            'status' => 'active',
            'is_default' => true,
        ]);

        Http::fake([
            'https://checkout-api.shiprocket.com/api/v1/access-token/checkout' => Http::response([
                'ok' => true,
                'result' => [
                    'token' => 'tok_buy_now_var',
                    'expires_at' => '2026-12-08T18:00:00Z',
                    'data' => ['order_id' => '686233cd1ff136306c2bf777'],
                ],
            ], 200),
        ]);

        $this->postJson(route('fast-checkout.session'), [
            'mode' => 'buy_now',
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 1,
        ])->assertOk()->assertJson(['success' => true, 'token' => 'tok_buy_now_var']);

        // Fallback URL adds the product/variant to cart cleanly and redirects to cart
        $this->get(route('fast-checkout.fallback', [
            'product_id' => $product->id,
            'variant_id' => $variant->id,
            'quantity' => 2,
        ]))->assertRedirect(route('cart.index'));

        $this->assertDatabaseHas('cart_items', [
            'product_id' => $product->id,
            'product_variant_id' => $variant->id,
            'quantity' => 2,
        ]);
    }

    public function test_webhook_creates_order_deducts_stock_clears_cart_and_dispatches_delhivery_idempotently(): void
    {
        Bus::fake([PushOrderToDelhivery::class]);
        $this->enableFastCheckout('production', true);
        Setting::where('key', 'delhivery_enabled')->update(['value' => '1']);
        Setting::where('key', 'delhivery_api_token')->update(['value' => Crypt::encryptString('dlv_tok_test')]);

        $user = User::factory()->create(['phone' => '9876543210']);
        $product = Product::factory()->active()->create([
            'name' => 'Kumkumadi Night Serum',
            'selling_price' => 599.00,
            'mrp' => 799.00,
            'gst_rate' => 12,
            'stock' => 15,
        ]);

        $this->actingAs($user, 'web')->post(route('cart.add', $product), ['quantity' => 2]);
        $cart = Cart::where('owner_type', User::class)->where('owner_id', $user->id)->firstOrFail();

        $srOrderId = '686233cd1ff136306c2bf410';
        $payload = [
            'order_id' => $srOrderId,
            'cart_data' => [
                'items' => [
                    [
                        'variant_id' => (string) (ShiprocketCheckoutService::SIMPLE_PRODUCT_VARIANT_OFFSET + $product->id),
                        'quantity' => 2,
                    ],
                ],
            ],
            'status' => 'SUCCESS',
            'source' => 'm-web',
            'phone' => '9876543210',
            'email' => $user->email,
            'shipping_plan' => 'Express',
            'shipping_address' => [
                'first_name' => 'Priya',
                'last_name' => 'Sharma',
                'phone' => '9876543210',
                'line1' => '42 MG Road',
                'line2' => 'Indiranagar',
                'city' => 'Bengaluru',
                'pincode' => '560038',
                'state' => 'Karnataka',
                'country' => 'India',
                'email' => $user->email,
            ],
            'shipping_charges' => 0,
            'rto_prediction' => 'low',
            'edd' => '2026-12-12',
            'payment_type' => 'PREPAID',
            'payment_status' => 'Success',
            'payments' => [
                [
                    'txn_id' => 'pay_sr_998877',
                    'payment_status' => 'Success',
                    'gateway' => 'Razorpay',
                    'payment_method' => 'UPI',
                    'amount' => 1148.00,
                ],
            ],
            'coupon_codes' => ['SAVE50'],
            'coupon_discount' => 50.00,
            'prepaid_discount' => 0,
            'total_discount' => 50.00,
            'cod_charges' => 0,
            'subtotal_price' => 1198.00,
            'total_amount_payable' => 1148.00,
            'fastrr_order_id' => '113535525',
            'cart_id' => '686233ce4b87c76957f1108d',
            'custom_attributes' => [
                'vanriti_cart_id' => (string) $cart->id,
            ],
        ];

        $raw = json_encode($payload);
        $validHmac = base64_encode(hash_hmac('sha256', $raw, $this->apiSecret, true));

        // 1. Tampered signature rejected
        $this->call('POST', route('fast-checkout.webhook'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_API_HMAC_SHA256' => 'invalid-hmac-sig',
        ], $raw)->assertStatus(401);

        // 2. Valid signed webhook creates order cleanly
        $this->call('POST', route('fast-checkout.webhook'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_API_HMAC_SHA256' => $validHmac,
        ], $raw)
            ->assertOk()
            ->assertJson(['ok' => true, 'status' => 'created']);

        $order = Order::where('fast_checkout_order_id', $srOrderId)->firstOrFail();
        $this->assertSame('shiprocket_fast_checkout', $order->checkout_source);
        $this->assertSame('shiprocket', $order->fast_checkout_provider);
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('confirmed', $order->order_status);
        $this->assertSame('prepaid', $order->payment_method);
        $this->assertEquals(1148.00, (float) $order->grand_total);
        $this->assertEquals(0.0, (float) $order->amount_due);
        $this->assertEquals(1148.00, (float) $order->amount_paid);
        $this->assertSame(1, $order->items()->count());
        $this->assertSame(13, (int) $product->fresh()->stock);
        $this->assertSame(0, $cart->fresh()->items()->count());

        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'payment_reference' => 'pay_sr_998877',
            'status' => 'paid',
        ]);

        Bus::assertDispatched(PushOrderToDelhivery::class, fn ($job) => $job->order->id === $order->id);

        // 3. Replaying duplicate webhook is strictly idempotent
        $this->call('POST', route('fast-checkout.webhook'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_API_HMAC_SHA256' => $validHmac,
        ], $raw)
            ->assertOk()
            ->assertJson(['ok' => true, 'status' => 'duplicate', 'order_number' => $order->order_number]);

        $this->assertSame(1, Order::where('fast_checkout_order_id', $srOrderId)->count());
        $this->assertSame(13, (int) $product->fresh()->stock);
    }

    public function test_unsigned_webhook_verifies_via_shiprocket_order_details_api(): void
    {
        $this->enableFastCheckout('production', false);

        $product = Product::factory()->active()->create([
            'name' => 'Triphala Churna',
            'selling_price' => 250.00,
            'stock' => 20,
        ]);

        $srOrderId = '686233cd1ff136306c2bf555';

        Http::fake([
            'https://checkout-api.shiprocket.com/api/v1/custom-platform-order/details' => Http::response([
                'ok' => true,
                'result' => [
                    'order_id' => $srOrderId,
                    'status' => 'SUCCESS',
                    'phone' => '9811122233',
                    'email' => 'buyer@example.com',
                    'shipping_address' => [
                        'first_name' => 'Rohan',
                        'last_name' => 'Verma',
                        'phone' => '9811122233',
                        'line1' => '15 Sector 14',
                        'city' => 'Gurugram',
                        'state' => 'Haryana',
                        'pincode' => '122001',
                        'country' => 'India',
                    ],
                    'cart_data' => [
                        'items' => [
                            [
                                'variant_id' => (string) (ShiprocketCheckoutService::SIMPLE_PRODUCT_VARIANT_OFFSET + $product->id),
                                'quantity' => 1,
                            ],
                        ],
                    ],
                    'payment_type' => 'CASH_ON_DELIVERY',
                    'payment_status' => 'Pending',
                    'shipping_charges' => 49,
                    'subtotal_price' => 250,
                    'total_amount_payable' => 299,
                ],
            ], 200),
        ]);

        $this->postJson(route('fast-checkout.webhook'), [
            'order_id' => $srOrderId,
            'status' => 'SUCCESS',
        ])->assertOk()->assertJson(['ok' => true, 'status' => 'created']);

        $order = Order::where('fast_checkout_order_id', $srOrderId)->firstOrFail();
        $this->assertSame('cod', $order->payment_method);
        $this->assertSame('pending', $order->payment_status);
        $this->assertEquals(299.00, (float) $order->grand_total);
    }

    public function test_complete_redirect_reconciles_order_and_allows_guest_receipt_view(): void
    {
        $this->enableFastCheckout('staging', false);
        $product = Product::factory()->active()->create(['selling_price' => 400, 'stock' => 10]);

        $srOrderId = '686233cd1ff136306c2bf888';

        Http::fake([
            'https://fastrr-api-dev.pickrr.com/api/v1/access-token/checkout' => Http::response([
                'ok' => true,
                'result' => [
                    'token' => 'tok_guest_1',
                    'expires_at' => '2026-12-08T18:00:00Z',
                    'data' => ['order_id' => $srOrderId],
                ],
            ], 200),
            'https://fastrr-api-dev.pickrr.com/api/v1/custom-platform-order/details' => Http::response([
                'ok' => true,
                'result' => [
                    'order_id' => $srOrderId,
                    'status' => 'SUCCESS',
                    'phone' => '9988776655',
                    'email' => 'guest@example.com',
                    'shipping_address' => [
                        'first_name' => 'Ananya',
                        'last_name' => 'Roy',
                        'phone' => '9988776655',
                        'line1' => '88 Park Street',
                        'city' => 'Kolkata',
                        'state' => 'West Bengal',
                        'pincode' => '700016',
                        'country' => 'India',
                    ],
                    'cart_data' => [
                        'items' => [
                            [
                                'variant_id' => (string) (ShiprocketCheckoutService::SIMPLE_PRODUCT_VARIANT_OFFSET + $product->id),
                                'quantity' => 1,
                            ],
                        ],
                    ],
                    'payment_type' => 'PREPAID',
                    'payment_status' => 'Success',
                    'shipping_charges' => 0,
                    'subtotal_price' => 400,
                    'total_amount_payable' => 400,
                ],
            ], 200),
        ]);

        // Initiate Buy Now in this session so pending order ID is tracked
        $sessionRes = $this->postJson(route('fast-checkout.session'), [
            'mode' => 'buy_now',
            'product_id' => $product->id,
            'quantity' => 1,
        ]);
        $this->assertSame(200, $sessionRes->status(), (string) $sessionRes->getContent());
        $sessionRes->assertOk();

        $redirectRes = $this->get(route('fast-checkout.complete', [
            'oid' => $srOrderId,
            'ost' => 'SUCCESS',
        ]));

        $order = Order::where('fast_checkout_order_id', $srOrderId)->firstOrFail();
        $redirectRes->assertRedirect(route('fast-checkout.receipt', $order));

        $this->get(route('fast-checkout.receipt', $order))
            ->assertOk()
            ->assertSee($order->order_number);
    }

    public function test_catalog_pull_endpoints_return_postman_spec_structure(): void
    {
        $this->enableFastCheckout('production');

        $category = Category::factory()->active()->create(['name' => 'Skin Care']);
        $product = Product::factory()->active()->create([
            'name' => 'Saffron Glow Cream',
            'selling_price' => 699,
            'mrp' => 899,
            'stock' => 30,
        ]);
        $product->categories()->attach($category->id, ['is_primary' => true]);

        $this->getJson(route('fast-checkout.catalog.products', ['page' => 1, 'limit' => 50]))
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.products.0.id', $product->id)
            ->assertJsonPath('data.products.0.title', 'Saffron Glow Cream')
            ->assertJsonPath('data.products.0.variants.0.id', ShiprocketCheckoutService::SIMPLE_PRODUCT_VARIANT_OFFSET + $product->id)
            ->assertJsonPath('data.products.0.variants.0.price', '699.00');

        $this->getJson(route('fast-checkout.catalog.collections', ['page' => 1, 'limit' => 50]))
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.collections.0.id', $category->id)
            ->assertJsonPath('data.collections.0.title', 'Skin Care');

        $this->getJson(route('fast-checkout.catalog.collection-products', ['collection_id' => $category->id]))
            ->assertOk()
            ->assertJsonPath('data.total', 1)
            ->assertJsonPath('data.products.0.id', $product->id);
    }

    public function test_admin_fast_checkout_ping_and_sync_catalog_work(): void
    {
        $this->enableFastCheckout('staging');

        $admin = Admin::factory()->create();
        $superRole = \App\Models\Role::where('slug', 'super-admin')->firstOrFail();
        $admin->roles()->attach($superRole);

        Category::factory()->active()->create(['name' => 'Hair Care']);
        Product::factory()->active()->create(['name' => 'Bhringraj Oil', 'stock' => 12]);

        Http::fake([
            'https://fastrr-api-dev.pickrr.com/api/v1/custom-platform-order/details/list' => Http::response([
                'ok' => true,
                'result' => ['total' => 0, 'data' => []],
            ], 200),
            'https://fastrr-api-dev.pickrr.com/wh/v1/custom/collection' => Http::response([
                'ok' => true,
                'result' => true,
            ], 200),
            'https://fastrr-api-dev.pickrr.com/wh/v1/custom/product' => Http::response([
                'ok' => true,
                'result' => true,
            ], 200),
        ]);

        $this->actingAs($admin, 'admin')
            ->getJson(route('admin.fast-checkout.ping'))
            ->assertOk()
            ->assertJson(['success' => true]);

        $this->actingAs($admin, 'admin')
            ->postJson(route('admin.fast-checkout.sync-catalog'))
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('summary.collections', 1)
            ->assertJsonPath('summary.products', 1)
            ->assertJsonPath('summary.failed', 0);
    }

    public function test_shiprocket_511_invalid_credentials_result_string_is_surfaced_cleanly(): void
    {
        $this->enableFastCheckout('staging');

        $product = Product::factory()->active()->create([
            'name' => 'Rose Water Mist',
            'selling_price' => 399,
            'stock' => 10,
        ]);

        Http::fake([
            'https://fastrr-api-dev.pickrr.com/api/v1/access-token/checkout' => Http::response([
                'ok' => false,
                'code' => '511 NETWORK_AUTHENTICATION_REQUIRED',
                'result' => 'Invalid credentials',
            ], 511),
            'https://fastrr-api-dev.pickrr.com/api/v1/custom-platform-order/details/list' => Http::response([
                'ok' => false,
                'code' => '511 NETWORK_AUTHENTICATION_REQUIRED',
                'result' => 'Invalid credentials',
            ], 511),
        ]);

        $this->postJson(route('fast-checkout.session'), [
            'mode' => 'buy_now',
            'product_id' => $product->id,
            'quantity' => 1,
        ])
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Invalid credentials');

        $admin = Admin::factory()->create();
        $superRole = \App\Models\Role::where('slug', 'super-admin')->firstOrFail();
        $admin->roles()->attach($superRole);

        $this->actingAs($admin, 'admin')
            ->getJson(route('admin.fast-checkout.ping'))
            ->assertStatus(422)
            ->assertJsonPath('success', false)
            ->assertJsonPath('message', 'Invalid credentials');
    }

    public function test_partial_cod_webhook_splits_paid_advance_and_cod_due_pushes_cod_balance_to_delhivery_and_settles_in_admin(): void
    {
        Bus::fake([PushOrderToDelhivery::class]);
        $this->enableFastCheckout('production', true);
        Setting::updateOrCreate(['key' => 'delhivery_enabled'], ['value' => '1']);
        Setting::updateOrCreate(['key' => 'delhivery_environment'], ['value' => 'production']);
        Setting::updateOrCreate(['key' => 'delhivery_api_token'], ['value' => Crypt::encryptString('dlv_tok_test')]);
        Setting::updateOrCreate(['key' => 'delhivery_pickup_location'], ['value' => 'VANRITI_WH']);

        $product = Product::factory()->active()->create([
            'name' => 'Kesar Brightening Cream',
            'selling_price' => 1499.00,
            'mrp' => 1699.00,
            'gst_rate' => 12,
            'stock' => 10,
        ]);

        $srOrderId = '686233cd1ff136306c2bf999';
        $payload = [
            'order_id' => $srOrderId,
            'cart_data' => [
                'items' => [
                    [
                        'variant_id' => (string) (ShiprocketCheckoutService::SIMPLE_PRODUCT_VARIANT_OFFSET + $product->id),
                        'quantity' => 1,
                    ],
                ],
            ],
            'status' => 'SUCCESS',
            'phone' => '9876543210',
            'email' => 'partial@example.com',
            'shipping_address' => [
                'first_name' => 'Riya',
                'last_name' => 'Kapoor',
                'phone' => '9876543210',
                'line1' => '18 Park Street',
                'city' => 'Mumbai',
                'pincode' => '400001',
                'state' => 'Maharashtra',
                'country' => 'India',
                'email' => 'partial@example.com',
            ],
            'payment_type' => 'PARTIAL_COD',
            'payment_status' => 'Success',
            'payments' => [
                [
                    'txn_id' => 'pay_adv_299',
                    'payment_status' => 'Success',
                    'gateway' => 'Razorpay',
                    'payment_method' => 'UPI',
                    'amount' => 299.00,
                ],
            ],
            'subtotal_price' => 1499.00,
            'total_amount_payable' => 1499.00,
            'shipping_charges' => 0,
            'cod_charges' => 0,
        ];

        $raw = json_encode($payload);
        $hmac = base64_encode(hash_hmac('sha256', $raw, $this->apiSecret, true));

        $this->call('POST', route('fast-checkout.webhook'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_API_HMAC_SHA256' => $hmac,
        ], $raw)->assertOk()->assertJson(['ok' => true]);

        $order = Order::where('fast_checkout_order_id', $srOrderId)->firstOrFail();

        $this->assertSame('partial_cod', $order->payment_method);
        $this->assertSame('partially_paid', $order->payment_status);
        $this->assertSame('confirmed', $order->order_status);
        $this->assertEqualsWithDelta(1499.00, (float) $order->grand_total, 0.01);
        $this->assertEqualsWithDelta(299.00, (float) $order->amount_paid, 0.01);
        $this->assertEqualsWithDelta(1200.00, (float) $order->amount_due, 0.01);
        $this->assertEqualsWithDelta(1200.00, $order->codCollectibleAmount(), 0.01);

        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'payment_reference' => 'pay_adv_299',
            'amount' => 299.00,
            'status' => 'paid',
        ]);
        $this->assertDatabaseHas('payments', [
            'order_id' => $order->id,
            'payment_reference' => $srOrderId.'-COD',
            'method' => 'cod',
            'amount' => 1200.00,
            'status' => 'pending',
        ]);

        Bus::assertDispatched(PushOrderToDelhivery::class, fn ($job) => $job->order->is($order));

        // Admin sees Partial COD order on Pending tab before Delhivery manifest, with filters
        $admin = Admin::factory()->create();
        $admin->roles()->attach(\App\Models\Role::where('slug', 'super-admin')->firstOrFail());

        $this->actingAs($admin, 'admin')
            ->get(route('admin.orders.index', ['tab' => 'pending', 'payment_method' => 'partial_cod', 'payment_status' => 'partially_paid']))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Partial COD');

        // Delhivery manifest push MUST declare COD with only the ₹1,200 balance due, not ₹1,499
        Http::fake([
            'track.delhivery.com/api/cmu/create.json' => Http::response([
                'success' => true,
                'packages' => [['status' => 'Success', 'waybill' => 'DLV-PCOD-1001']],
            ], 200),
        ]);

        $dlvRes = app(\App\Services\DelhiveryService::class)->pushOrder($order->fresh(['items', 'shipments']));
        $this->assertTrue((bool) ($dlvRes['success'] ?? false));

        Http::assertSent(function ($request) {
            if (! str_contains($request->url(), '/api/cmu/create.json')) {
                return false;
            }
            $data = json_decode((string) $request['data'], true);
            $shipment = $data['shipments'][0] ?? [];

            return ($shipment['payment_mode'] ?? '') === 'COD'
                && abs((float) ($shipment['cod_amount'] ?? 0) - 1200.0) < 0.01
                && abs((float) ($shipment['total_amount'] ?? 0) - 1499.0) < 0.01;
        });

        // After manifest push, order moves to Ready to Ship tab with Partial COD filters working
        $this->actingAs($admin, 'admin')
            ->get(route('admin.orders.index', ['tab' => 'ready_to_ship', 'payment_method' => 'partial_cod', 'payment_status' => 'partially_paid']))
            ->assertOk()
            ->assertSee($order->order_number)
            ->assertSee('Partial COD');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.orders.show', $order))
            ->assertOk()
            ->assertSee('Partial COD Order');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.orders.edit', $order))
            ->assertOk()
            ->assertSee('Partially Paid');

        // Mark balance collected -> sum of paid legs = 299 + 1200 = 1499
        $this->actingAs($admin, 'admin')
            ->post(route('admin.orders.payment-status', $order), [
                'payment_status' => 'paid',
                'reason' => 'COD balance collected by Delhivery rider',
            ])
            ->assertRedirect();

        $settled = $order->fresh();
        $this->assertSame('paid', $settled->payment_status);
        $this->assertEqualsWithDelta(1499.00, (float) $settled->amount_paid, 0.01);
        $this->assertEqualsWithDelta(0.00, (float) $settled->amount_due, 0.01);
        $this->assertEqualsWithDelta(0.00, $settled->codCollectibleAmount(), 0.01);
        $this->assertEqualsWithDelta(1499.00, (float) $settled->payments()->where('status', 'paid')->sum('amount'), 0.01);
    }

    public function test_partial_cod_detects_split_from_advance_amount_key_fallback(): void
    {
        $this->enableFastCheckout('production', false);

        $product = Product::factory()->active()->create([
            'selling_price' => 1000.00,
            'gst_rate' => 18,
            'stock' => 10,
        ]);

        $srOrderId = '686233cd1ff136306c2bfa01';
        $res = app(ShiprocketCheckoutService::class)->reconcileOrder([
            'order_id' => $srOrderId,
            'status' => 'SUCCESS',
            'phone' => '9876543210',
            'email' => 'split@example.com',
            'shipping_address' => [
                'first_name' => 'Meera',
                'last_name' => 'Nair',
                'line1' => '10 MG Road',
                'city' => 'Bengaluru',
                'pincode' => '560001',
                'state' => 'Karnataka',
                'country' => 'India',
            ],
            'cart_data' => [
                'items' => [
                    [
                        'variant_id' => (string) (ShiprocketCheckoutService::SIMPLE_PRODUCT_VARIANT_OFFSET + $product->id),
                        'quantity' => 1,
                    ],
                ],
            ],
            'payment_type' => 'PREPAID',
            'payment_status' => 'Success',
            'prepaid_amount_paid' => 200.00,
            'subtotal_price' => 1000.00,
            'total_amount_payable' => 1000.00,
        ], 'webhook');

        $this->assertSame('created', $res['status']);
        /** @var Order $order */
        $order = $res['order'];
        $this->assertSame('partial_cod', $order->payment_method);
        $this->assertSame('partially_paid', $order->payment_status);
        $this->assertEqualsWithDelta(200.00, (float) $order->amount_paid, 0.01);
        $this->assertEqualsWithDelta(800.00, (float) $order->amount_due, 0.01);
    }

    public function test_abandoned_webhook_records_dropoff_reason_and_marks_recovered_when_order_completes(): void
    {
        $this->enableFastCheckout('production', false);

        $user = User::factory()->create(['name' => 'Kavya Rao', 'phone' => '9876501234', 'email' => 'kavya@example.com']);
        $product = Product::factory()->active()->create([
            'name' => 'Ashwagandha Elixir',
            'selling_price' => 799.00,
            'gst_rate' => 12,
            'stock' => 15,
        ]);

        // Unsigned request without token or HMAC must be rejected
        $this->postJson(route('fast-checkout.webhook.abandoned'), [
            'cart_id' => 'cart_unauth_1',
            'dropoff_reason' => 'Shipping charges too high',
        ])->assertStatus(401);

        // Authenticated via ?token= matching webhook secret
        $abandonPayload = [
            'event' => 'abandon_cart',
            'data' => [
                'cart_id' => 'cart_fastrr_drop_01',
                'checkout_id' => 'chk_drop_01',
                'checkout_stage' => 'shipping_selected',
                'dropoff_reason' => 'Shipping charges too high',
                'checkout_url' => 'https://vanriti.com/cart',
                'customer' => [
                    'first_name' => 'Kavya',
                    'last_name' => 'Rao',
                    'phone' => '+919876501234',
                    'email' => 'kavya@example.com',
                ],
                'items' => [
                    [
                        'variant_id' => (string) (ShiprocketCheckoutService::SIMPLE_PRODUCT_VARIANT_OFFSET + $product->id),
                        'quantity' => 2,
                    ],
                ],
                'pricing' => [
                    'total' => 1598.00,
                ],
            ],
        ];

        $this->postJson(route('fast-checkout.webhook.abandoned', ['token' => $this->apiSecret]), $abandonPayload)
            ->assertOk()
            ->assertJson([
                'ok' => true,
                'status' => 'dropoff_recorded',
                'dropoff_reason' => 'Shipping charges too high',
            ]);

        $this->assertDatabaseHas('fast_checkout_dropoffs', [
            'fastrr_cart_id' => 'cart_fastrr_drop_01',
            'user_id' => $user->id,
            'customer_phone' => '9876501234',
            'checkout_stage' => 'shipping_selected',
            'dropoff_reason' => 'Shipping charges too high',
            'items_count' => 2,
            'is_recovered' => false,
        ]);

        // Repeated retry with same cart_id updates existing row instead of duplicating
        $abandonPayload['data']['checkout_stage'] = 'payment_initiated';
        $rawRetry = json_encode($abandonPayload);
        $hmacRetry = base64_encode(hash_hmac('sha256', $rawRetry, $this->apiSecret, true));

        $this->call('POST', route('fast-checkout.webhook.abandoned'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_API_HMAC_SHA256' => $hmacRetry,
        ], $rawRetry)->assertOk();

        $this->assertSame(1, \App\Models\FastCheckoutDropoff::where('fastrr_cart_id', 'cart_fastrr_drop_01')->count());
        $dropoff = \App\Models\FastCheckoutDropoff::where('fastrr_cart_id', 'cart_fastrr_drop_01')->firstOrFail();
        $this->assertSame('payment_initiated', $dropoff->checkout_stage);

        // Admin Checkout Drop-offs page displays reason, stats, and filters cleanly
        $admin = Admin::factory()->create();
        $admin->roles()->attach(\App\Models\Role::where('slug', 'super-admin')->firstOrFail());

        $this->actingAs($admin, 'admin')
            ->get(route('admin.orders.dropoffs.index', ['reason' => 'Shipping charges too high', 'status' => 'unrecovered']))
            ->assertOk()
            ->assertSee('Shipping charges too high')
            ->assertSee('9876501234')
            ->assertSee('Ashwagandha Elixir');

        // Completing the order in Fastrr automatically marks the drop-off as recovered
        $completePayload = [
            'order_id' => '686233cd1ff136306c2bfdrop',
            'cart_id' => 'cart_fastrr_drop_01',
            'status' => 'SUCCESS',
            'phone' => '9876501234',
            'email' => 'kavya@example.com',
            'shipping_address' => [
                'first_name' => 'Kavya',
                'last_name' => 'Rao',
                'line1' => '12 Hill Road',
                'city' => 'Pune',
                'pincode' => '411001',
                'state' => 'Maharashtra',
                'country' => 'India',
            ],
            'cart_data' => [
                'items' => [
                    [
                        'variant_id' => (string) (ShiprocketCheckoutService::SIMPLE_PRODUCT_VARIANT_OFFSET + $product->id),
                        'quantity' => 2,
                    ],
                ],
            ],
            'payment_type' => 'PREPAID',
            'payment_status' => 'Success',
            'subtotal_price' => 1598.00,
            'total_amount_payable' => 1598.00,
        ];

        $this->postJson(route('fast-checkout.webhook', ['token' => $this->apiSecret]), $completePayload)
            ->assertOk()
            ->assertJson(['ok' => true, 'status' => 'created']);

        $dropoff->refresh();
        $this->assertTrue($dropoff->is_recovered);
        $this->assertNotNull($dropoff->recovered_at);
        $this->assertNotNull($dropoff->order_id);
    }

    public function test_main_webhook_records_non_success_dropoff_reason(): void
    {
        $this->enableFastCheckout('production', false);

        $payload = [
            'order_id' => 'sr_failed_chk_101',
            'status' => 'FAILED',
            'phone' => '9811199988',
            'dropoff_reason' => 'UPI PIN entry timed out',
            'subtotal_price' => 650.00,
        ];
        $raw = json_encode($payload);
        $hmac = base64_encode(hash_hmac('sha256', $raw, $this->apiSecret, true));

        $this->call('POST', route('fast-checkout.webhook'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_API_HMAC_SHA256' => $hmac,
        ], $raw)->assertOk()->assertJson([
            'ok' => true,
            'status' => 'dropoff_recorded',
            'dropoff_reason' => 'UPI PIN entry timed out',
        ]);

        $this->assertDatabaseHas('fast_checkout_dropoffs', [
            'fastrr_order_id' => 'sr_failed_chk_101',
            'status' => 'FAILED',
            'dropoff_reason' => 'UPI PIN entry timed out',
            'customer_phone' => '9811199988',
        ]);
    }

    public function test_cod_order_from_fastrr_stays_on_hold_sends_whatsapp_prompt_and_confirms_or_cancels_with_5_reasons(): void
    {
        Bus::fake([PushOrderToDelhivery::class]);
        $this->enableFastCheckout('production', true);
        Setting::updateOrCreate(['key' => 'auto_confirm_orders'], ['value' => '1']);
        Setting::updateOrCreate(['key' => 'delhivery_enabled'], ['value' => '1']);
        Setting::updateOrCreate(['key' => 'delhivery_api_token'], ['value' => Crypt::encryptString('dlv_tok_test')]);
        Setting::updateOrCreate(['key' => 'whatsapp_phone_number_id'], ['value' => '9988776655']);
        Setting::updateOrCreate(['key' => 'whatsapp_access_token'], ['value' => Crypt::encryptString('wa_tok_test')]);
        Setting::updateOrCreate(['key' => 'whatsapp_app_secret'], ['value' => Crypt::encryptString('wa_app_secret')]);

        Http::fake([
            'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.test_cod_1']]], 200),
        ]);

        $product = Product::factory()->active()->create([
            'name' => 'Triphala Scalp Tonic',
            'selling_price' => 499.00,
            'gst_rate' => 12,
            'stock' => 20,
        ]);

        // 1. Place COD order via Fastrr webhook
        $codPayload1 = [
            'order_id' => 'sr_cod_hold_01',
            'status' => 'SUCCESS',
            'payment_type' => 'CASH_ON_DELIVERY',
            'payment_status' => 'Pending',
            'phone' => '9876543210',
            'email' => 'codbuyer1@example.com',
            'shipping_address' => [
                'first_name' => 'Aarav',
                'last_name' => 'Sen',
                'phone' => '9876543210',
                'line1' => '12 Lake Road',
                'city' => 'Kolkata',
                'pincode' => '700029',
                'state' => 'West Bengal',
                'country' => 'India',
            ],
            'cart_data' => [
                'items' => [
                    [
                        'variant_id' => (string) (ShiprocketCheckoutService::SIMPLE_PRODUCT_VARIANT_OFFSET + $product->id),
                        'quantity' => 1,
                    ],
                ],
            ],
            'subtotal_price' => 499.00,
            'total_amount_payable' => 499.00,
        ];

        $raw1 = json_encode($codPayload1);
        $hmac1 = base64_encode(hash_hmac('sha256', $raw1, $this->apiSecret, true));

        $this->call('POST', route('fast-checkout.webhook'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_API_HMAC_SHA256' => $hmac1,
        ], $raw1)->assertOk()->assertJson(['ok' => true, 'status' => 'created']);

        $order1 = Order::where('fast_checkout_order_id', 'sr_cod_hold_01')->firstOrFail();

        // COD order MUST stay pending (hold) and MUST NOT auto-push to Delhivery yet
        $this->assertSame('cod', $order1->payment_method);
        $this->assertSame('pending', $order1->order_status);
        Bus::assertNotDispatched(PushOrderToDelhivery::class);

        // COD confirmation WhatsApp prompt MUST be sent immediately
        Http::assertSent(function ($request) use ($order1) {
            if (! str_contains($request->url(), 'graph.facebook.com')) {
                return false;
            }
            $data = $request->data();
            $buttons = $data['interactive']['action']['buttons'] ?? [];

            return ($data['interactive']['type'] ?? '') === 'button'
                && ($buttons[0]['reply']['id'] ?? '') === 'COD_CONFIRM_'.$order1->order_number
                && ($buttons[1]['reply']['id'] ?? '') === 'COD_CANCEL_'.$order1->order_number;
        });

        // 2. Customer taps Confirm Order via WhatsApp webhook -> moves to confirmed & dispatches Delhivery
        $waConfirmBody = json_encode([
            'entry' => [[
                'changes' => [[
                    'value' => [
                        'contacts' => [['wa_id' => '919876543210', 'profile' => ['name' => 'Aarav Sen']]],
                        'messages' => [[
                            'id' => 'wamid.in_confirm_1',
                            'from' => '919876543210',
                            'type' => 'interactive',
                            'interactive' => [
                                'type' => 'button_reply',
                                'button_reply' => [
                                    'id' => 'COD_CONFIRM_'.$order1->order_number,
                                    'title' => 'Confirm Order',
                                ],
                            ],
                        ]],
                    ],
                ]],
            ]],
        ]);
        $waConfirmSig = 'sha256='.hash_hmac('sha256', $waConfirmBody, 'wa_app_secret');

        $this->call('POST', '/whatsapp/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => $waConfirmSig,
        ], $waConfirmBody)->assertOk();

        $this->assertSame('confirmed', $order1->fresh()->order_status);
        Bus::assertDispatched(PushOrderToDelhivery::class, fn ($job) => $job->order->is($order1));

        // 3. Place second COD order and test WhatsApp Cancel -> 5-option interactive reason list -> Reason saved
        $codPayload2 = $codPayload1;
        $codPayload2['order_id'] = 'sr_cod_hold_02';
        $raw2 = json_encode($codPayload2);
        $hmac2 = base64_encode(hash_hmac('sha256', $raw2, $this->apiSecret, true));

        $this->call('POST', route('fast-checkout.webhook'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_API_HMAC_SHA256' => $hmac2,
        ], $raw2)->assertOk();

        $order2 = Order::where('fast_checkout_order_id', 'sr_cod_hold_02')->firstOrFail();
        $this->assertSame('pending', $order2->order_status);
        $this->assertSame(18, (int) $product->fresh()->stock);

        $waCancelBody = json_encode([
            'entry' => [[
                'changes' => [[
                    'value' => [
                        'contacts' => [['wa_id' => '919876543210', 'profile' => ['name' => 'Aarav Sen']]],
                        'messages' => [[
                            'id' => 'wamid.in_cancel_2',
                            'from' => '919876543210',
                            'type' => 'interactive',
                            'interactive' => [
                                'type' => 'button_reply',
                                'button_reply' => [
                                    'id' => 'COD_CANCEL_'.$order2->order_number,
                                    'title' => 'Cancel Order',
                                ],
                            ],
                        ]],
                    ],
                ]],
            ]],
        ]);
        $waCancelSig = 'sha256='.hash_hmac('sha256', $waCancelBody, 'wa_app_secret');

        $this->call('POST', '/whatsapp/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => $waCancelSig,
        ], $waCancelBody)->assertOk();

        $this->assertSame('cancelled', $order2->fresh()->order_status);
        $this->assertSame(19, (int) $product->fresh()->stock); // Stock restored

        // Verify WhatsApp Interactive List with all 5 cancellation reasons was sent
        Http::assertSent(function ($request) use ($order2) {
            if (! str_contains($request->url(), 'graph.facebook.com')) {
                return false;
            }
            $data = $request->data();
            if (($data['interactive']['type'] ?? '') !== 'list') {
                return false;
            }
            $rows = $data['interactive']['action']['sections'][0]['rows'] ?? [];
            $ids = array_column($rows, 'id');

            return count($rows) === 5
                && in_array('COD_CANCEL_REASON_changed_my_mind_'.$order2->order_number, $ids, true)
                && in_array('COD_CANCEL_REASON_dont_need_anymore_'.$order2->order_number, $ids, true)
                && in_array('COD_CANCEL_REASON_bought_elsewhere_'.$order2->order_number, $ids, true)
                && in_array('COD_CANCEL_REASON_placed_by_mistake_'.$order2->order_number, $ids, true)
                && in_array('COD_CANCEL_REASON_too_expensive_'.$order2->order_number, $ids, true);
        });

        // 4. Customer picks option 3 from the 5-reason WhatsApp list
        $waReasonBody = json_encode([
            'entry' => [[
                'changes' => [[
                    'value' => [
                        'contacts' => [['wa_id' => '919876543210', 'profile' => ['name' => 'Aarav Sen']]],
                        'messages' => [[
                            'id' => 'wamid.in_reason_2',
                            'from' => '919876543210',
                            'type' => 'interactive',
                            'interactive' => [
                                'type' => 'list_reply',
                                'list_reply' => [
                                    'id' => 'COD_CANCEL_REASON_bought_elsewhere_'.$order2->order_number,
                                    'title' => 'Bought somewhere else',
                                ],
                            ],
                        ]],
                    ],
                ]],
            ]],
        ]);
        $waReasonSig = 'sha256='.hash_hmac('sha256', $waReasonBody, 'wa_app_secret');

        $this->call('POST', '/whatsapp/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_HUB_SIGNATURE_256' => $waReasonSig,
        ], $waReasonBody)->assertOk();

        $this->assertSame('Bought from somewhere else', $order2->fresh()->cancellation_reason);
    }
}
