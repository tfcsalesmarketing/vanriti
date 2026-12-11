<?php

namespace Tests\Feature;

use App\Models\Inventory;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Models\User;
use App\Models\WhatsAppCheckoutSession;
use App\Models\WhatsAppWebhookLog;
use App\Services\WhatsAppCheckoutService;
use App\Services\WhatsAppShippingService;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class WhatsAppCommerceCheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SettingsSeeder::class);
        Notification::fake();

        // Configure WhatsApp & Razorpay settings
        Setting::updateOrCreate(['key' => 'whatsapp_orders_enabled'], ['value' => '1', 'group' => 'whatsapp', 'type' => 'boolean']);
        Setting::updateOrCreate(['key' => 'whatsapp_phone_number_id'], ['value' => '10987654321', 'group' => 'whatsapp', 'type' => 'text']);
        Setting::updateOrCreate(['key' => 'whatsapp_webhook_verify_token'], ['value' => 'vanriti_verify_token_123', 'group' => 'whatsapp', 'type' => 'text']);
        Setting::updateOrCreate(['key' => 'whatsapp_shipping_charge'], ['value' => '79', 'group' => 'whatsapp', 'type' => 'number']);
        Setting::updateOrCreate(['key' => 'whatsapp_free_shipping_threshold'], ['value' => '499', 'group' => 'whatsapp', 'type' => 'number']);
        Setting::updateOrCreate(['key' => 'whatsapp_access_token'], [
            'value' => Crypt::encryptString('mock_wa_access_token'),
            'group' => 'whatsapp',
            'type' => 'password',
        ]);

        Setting::updateOrCreate(['key' => 'razorpay_enabled'], ['value' => '1']);
        Setting::updateOrCreate(['key' => 'razorpay_key_id'], ['value' => 'rzp_test_key_123']);
        Setting::updateOrCreate(['key' => 'razorpay_key_secret'], ['value' => Crypt::encryptString('rzp_test_secret_123')]);
        Setting::updateOrCreate(['key' => 'razorpay_webhook_secret'], ['value' => Crypt::encryptString('rzp_test_whsec_123')]);

        // Fake Meta Cloud API and Razorpay
        Http::fake([
            'graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.HBgL...']]], 200),
            'api.razorpay.com/v1/orders' => Http::response([
                'id' => 'order_rp_mock_123',
                'amount' => 39900,
                'currency' => 'INR',
                'receipt' => 'VAN-TEST',
            ], 200),
            'api.razorpay.com/v1/payment_links' => Http::response([
                'id' => 'plink_mock_123',
                'short_url' => 'https://rzp.io/l/mock123',
                'status' => 'created',
            ], 200),
            'api.razorpay.com/v1/payments/*' => Http::response([
                'id' => 'pay_rp_mock_123',
                'order_id' => 'order_rp_mock_123',
                'amount' => 39900,
                'status' => 'captured',
            ], 200),
        ]);
    }

    protected function createProduct(array $overrides = []): Product
    {
        $product = Product::factory()->active()->create(array_merge([
            'name' => 'Organic Neem Oil',
            'sku' => 'VAN-NEEM-100',
            'selling_price' => 399.00,
            'mrp' => 499.00,
            'gst_rate' => 18,
            'stock' => 50,
        ], $overrides));

        Inventory::create([
            'stockable_type' => Product::class,
            'stockable_id' => $product->id,
            'stock_on_hand' => (int) $product->stock,
            'low_stock_threshold' => 5,
        ]);

        return $product;
    }

    public function test_whatsapp_webhook_get_verification_challenge_succeeds_with_correct_token(): void
    {
        $response = $this->get('/whatsapp/webhook?' . http_build_query([
            'hub_mode' => 'subscribe',
            'hub_verify_token' => 'vanriti_verify_token_123',
            'hub_challenge' => 'challenge_code_98765',
        ]));

        $response->assertStatus(200);
        $this->assertEquals('challenge_code_98765', $response->getContent());
    }

    public function test_whatsapp_webhook_get_verification_fails_with_invalid_token(): void
    {
        $response = $this->get('/whatsapp/webhook?' . http_build_query([
            'hub_mode' => 'subscribe',
            'hub_verify_token' => 'wrong_token',
            'hub_challenge' => 'challenge_code_98765',
        ]));

        $response->assertStatus(403);
    }

    public function test_shipping_rules_always_zero_delivery_charge(): void
    {
        $shippingService = app(WhatsAppShippingService::class);

        foreach ([99.00, 399.00, 498.99, 499.00, 999.00] as $subtotal) {
            $calc = $shippingService->calculate($subtotal);
            $this->assertEquals(0.0, $calc['charge']);
            $this->assertTrue($calc['eligible_for_free']);
            $this->assertEquals(0, $calc['charge_paise']);
        }
    }

    public function test_incoming_catalogue_cart_resolves_products_and_initializes_session(): void
    {
        $product = $this->createProduct(['selling_price' => 399.00, 'sku' => 'VAN-NEEM-100']);
        $phone = '919876543210';

        $cartWebhookPayload = [
            'object' => 'whatsapp_business_account',
            'entry' => [
                [
                    'changes' => [
                        [
                            'value' => [
                                'messages' => [
                                    [
                                        'id' => 'wamid.msg1001',
                                        'from' => $phone,
                                        'timestamp' => (string) time(),
                                        'type' => 'order',
                                        'order' => [
                                            'catalog_id' => '12345678',
                                            'product_items' => [
                                                [
                                                    'product_retailer_id' => 'VAN-NEEM-100',
                                                    'quantity' => '1',
                                                    'item_price' => '99999.00', // tampered client price
                                                    'currency' => 'INR',
                                                ],
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $res = $this->postJson('/whatsapp/webhook', $cartWebhookPayload);
        $res->assertStatus(200);

        // Check session created with authoritative price
        $session = WhatsAppCheckoutSession::where('phone', $phone)->latest()->first();
        $this->assertNotNull($session);
        $this->assertEquals(WhatsAppCheckoutSession::STATUS_COLLECTING_NAME, $session->status);
        $this->assertEquals(399.00, (float) $session->subtotal); // Authoritative backend price, NOT 99999.00
        $this->assertEquals(0.00, (float) $session->shipping_charge); // Free delivery on all orders
        $this->assertEquals(399.00, (float) $session->grand_total);
    }

    public function test_incoming_cart_rejects_out_of_stock_or_unknown_products(): void
    {
        $product = $this->createProduct(['sku' => 'VAN-OOS-01', 'stock' => 0]);
        $phone = '919876543210';

        $cartWebhookPayload = [
            'object' => 'whatsapp_business_account',
            'entry' => [
                [
                    'changes' => [
                        [
                            'value' => [
                                'messages' => [
                                    [
                                        'id' => 'wamid.msg1002',
                                        'from' => $phone,
                                        'timestamp' => (string) time(),
                                        'type' => 'order',
                                        'order' => [
                                            'product_items' => [
                                                [
                                                    'product_retailer_id' => 'VAN-OOS-01',
                                                    'quantity' => '2',
                                                ],
                                                [
                                                    'product_retailer_id' => 'NON-EXISTENT-SKU',
                                                    'quantity' => '1',
                                                ],
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $res = $this->postJson('/whatsapp/webhook', $cartWebhookPayload);
        $res->assertStatus(200);

        // Session should not advance because all items failed validation
        $session = WhatsAppCheckoutSession::where('phone', $phone)->first();
        $this->assertNull($session);
    }

    public function test_incoming_single_referred_product_message_starts_checkout_and_prompts_for_name(): void
    {
        $product = $this->createProduct(['selling_price' => 299.00, 'sku' => 'VAN-LIPBALM-01']);
        $phone = '919876543210';

        // When a user taps "Message Business" on a product in WhatsApp catalog
        $singleItemPayload = [
            'object' => 'whatsapp_business_account',
            'entry' => [
                [
                    'changes' => [
                        [
                            'value' => [
                                'messages' => [
                                    [
                                        'id' => 'wamid.refprod1001',
                                        'from' => $phone,
                                        'timestamp' => (string) time(),
                                        'type' => 'text',
                                        'text' => [
                                            'body' => 'Hi, I want this item',
                                        ],
                                        'context' => [
                                            'from' => '10987654321',
                                            'referred_product' => [
                                                'catalog_id' => '12345678',
                                                'product_retailer_id' => 'VAN-LIPBALM-01',
                                            ],
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $res = $this->postJson('/whatsapp/webhook', $singleItemPayload);
        $res->assertStatus(200);

        $session = WhatsAppCheckoutSession::where('phone', $phone)->latest()->first();
        $this->assertNotNull($session);
        $this->assertEquals(WhatsAppCheckoutSession::STATUS_COLLECTING_NAME, $session->status);
        $this->assertEquals(299.00, (float) $session->subtotal);
        $this->assertEquals(0.00, (float) $session->shipping_charge);
        $this->assertEquals(299.00, (float) $session->grand_total);
    }

    public function test_conversation_progression_name_pincode_address_confirmation(): void
    {
        $product = $this->createProduct(['selling_price' => 599.00, 'sku' => 'VAN-CREAM-50']); // >= 499 free delivery
        $phone = '919876543210';

        $checkoutService = app(WhatsAppCheckoutService::class);

        // 1. Send Cart
        $checkoutService->handleIncomingCart($phone, $phone, [
            ['product_retailer_id' => 'VAN-CREAM-50', 'quantity' => 1],
        ], 'msg_step1');

        $session = WhatsAppCheckoutSession::where('phone', $phone)->first();
        $this->assertEquals(WhatsAppCheckoutSession::STATUS_COLLECTING_NAME, $session->status);
        $this->assertEquals(0.00, (float) $session->shipping_charge);
        $this->assertEquals(599.00, (float) $session->grand_total);

        // 2. Customer provides invalid name (e.g., numbers only)
        $checkoutService->handleIncomingMessage($phone, '12345', 'msg_invalid_name');
        $session->refresh();
        $this->assertEquals(WhatsAppCheckoutSession::STATUS_COLLECTING_NAME, $session->status);

        // 3. Customer provides valid name
        $checkoutService->handleIncomingMessage($phone, 'Priya Sharma', 'msg_valid_name');
        $session->refresh();
        $this->assertEquals(WhatsAppCheckoutSession::STATUS_COLLECTING_PINCODE, $session->status);
        $this->assertEquals('Priya Sharma', $session->customer_name);

        // 4. Customer provides invalid PIN code
        $checkoutService->handleIncomingMessage($phone, '1234', 'msg_invalid_pin');
        $session->refresh();
        $this->assertEquals(WhatsAppCheckoutSession::STATUS_COLLECTING_PINCODE, $session->status);

        // 5. Customer provides valid 6-digit PIN code
        $checkoutService->handleIncomingMessage($phone, '110001', 'msg_valid_pin');
        $session->refresh();
        $this->assertEquals(WhatsAppCheckoutSession::STATUS_COLLECTING_ADDRESS, $session->status);
        $this->assertEquals('110001', $session->pincode);

        // 6. Customer provides address
        $checkoutService->handleIncomingMessage($phone, 'Flat 402, Sunshine Heights, Barakhamba Road, Connaught Place', 'msg_address');
        $session->refresh();
        $this->assertEquals(WhatsAppCheckoutSession::STATUS_AWAITING_ORDER_CONFIRMATION, $session->status);
        $this->assertNotEmpty($session->address_data['address_line1']);

        // 7. Customer confirms order via text fallback "CONFIRM"
        $checkoutService->handleIncomingMessage($phone, 'CONFIRM', 'msg_confirm');
        $session->refresh();
        $this->assertEquals(WhatsAppCheckoutSession::STATUS_AWAITING_PAYMENT_METHOD, $session->status);
    }

    public function test_customer_can_cancel_checkout(): void
    {
        $product = $this->createProduct(['sku' => 'VAN-CANCEL-01']);
        $phone = '919876543210';

        $checkoutService = app(WhatsAppCheckoutService::class);
        $checkoutService->handleIncomingCart($phone, $phone, [
            ['product_retailer_id' => 'VAN-CANCEL-01', 'quantity' => 1],
        ], 'msg_cancel_start');

        $session = WhatsAppCheckoutSession::where('phone', $phone)->first();
        $this->assertNotNull($session);

        // Send CANCEL
        $checkoutService->handleIncomingMessage($phone, 'CANCEL', 'msg_cancel_cmd');
        $session->refresh();
        $this->assertEquals(WhatsAppCheckoutSession::STATUS_CANCELLED, $session->status);
    }

    public function test_customer_cod_order_placement_creates_order_with_whatsapp_source_and_reserves_stock(): void
    {
        $product = $this->createProduct(['selling_price' => 399.00, 'sku' => 'VAN-COD-01', 'stock' => 10]);
        $phone = '919876543210';

        $checkoutService = app(WhatsAppCheckoutService::class);

        // Fast-forward session to AWAITING_PAYMENT_METHOD
        $session = WhatsAppCheckoutSession::create([
            'session_token' => 'tok_cod_test_123',
            'phone' => $phone,
            'status' => WhatsAppCheckoutSession::STATUS_AWAITING_PAYMENT_METHOD,
            'customer_name' => 'Rahul Verma',
            'pincode' => '110001',
            'cart_data' => [
                'items' => [
                    [
                        'product_id' => $product->id,
                        'name' => $product->name,
                        'sku' => $product->sku,
                        'quantity' => 2,
                        'unit_price' => 399.00,
                        'mrp' => 499.00,
                        'gst_rate' => 18,
                        'line_total' => 798.00,
                    ],
                ],
            ],
            'address_data' => [
                'address_line1' => 'Plot 12, Sector 5',
                'city' => 'New Delhi',
                'state' => 'Delhi',
                'pincode' => '110001',
                'country' => 'India',
            ],
            'subtotal' => 798.00,
            'shipping_charge' => 0.00, // > 499
            'grand_total' => 798.00,
            'expires_at' => now()->addHours(24),
        ]);

        // Customer selects COD first -> receives 10% Prepaid nudge (no order created yet)
        $nudgeRes = $checkoutService->handleIncomingMessage($phone, 'COD', 'msg_cod_select');
        $this->assertTrue($nudgeRes['success']);

        $session->refresh();
        $this->assertEquals(WhatsAppCheckoutSession::STATUS_CONFIRMING_COD_NUDGE, $session->status);
        $this->assertNull($session->order_id);

        // Customer chooses Continue with COD -> COD order is placed
        $result = $checkoutService->handleIncomingMessage($phone, 'CONFIRM_COD_FINAL', 'msg_cod_confirm_final');
        $this->assertTrue($result['success']);

        $session->refresh();
        $this->assertEquals(WhatsAppCheckoutSession::STATUS_ORDER_CONFIRMED, $session->status);
        $this->assertEquals('cod', $session->payment_method);
        $this->assertNotNull($session->order_id);

        $order = Order::find($session->order_id);
        $this->assertNotNull($order);
        $this->assertEquals('whatsapp', $order->checkout_source);
        $this->assertEquals('cod', $order->payment_method);
        $this->assertEquals('pending', $order->payment_status); // COD is unpaid pending delivery
        $this->assertEquals('confirmed', $order->order_status);
        $this->assertEquals(798.00, (float) $order->grand_total);

        // Check stock was deducted
        $product->refresh();
        $this->assertEquals(8, $product->stock); // 10 - 2 = 8

        // Test duplicate COD request is idempotent and does not create second order
        $initialOrderCount = Order::count();
        $checkoutService->handleIncomingMessage($phone, 'COD', 'msg_cod_repeat');
        $this->assertEquals($initialOrderCount, Order::count());
    }

    public function test_customer_online_payment_creates_razorpay_order_and_renders_payment_page(): void
    {
        $product = $this->createProduct(['selling_price' => 399.00, 'sku' => 'VAN-ONLINE-01']);
        $phone = '919876543210';

        $checkoutService = app(WhatsAppCheckoutService::class);

        $session = WhatsAppCheckoutSession::create([
            'session_token' => 'tok_online_test_456',
            'phone' => $phone,
            'status' => WhatsAppCheckoutSession::STATUS_AWAITING_PAYMENT_METHOD,
            'customer_name' => 'Ananya Roy',
            'pincode' => '400001',
            'cart_data' => [
                'items' => [
                    [
                        'product_id' => $product->id,
                        'name' => $product->name,
                        'sku' => $product->sku,
                        'quantity' => 1,
                        'unit_price' => 399.00,
                        'mrp' => 499.00,
                        'gst_rate' => 18,
                        'line_total' => 399.00,
                    ],
                ],
            ],
            'address_data' => [
                'address_line1' => '22 Marine Drive',
                'city' => 'Mumbai',
                'state' => 'Maharashtra',
                'pincode' => '400001',
                'country' => 'India',
            ],
            'subtotal' => 399.00,
            'shipping_charge' => 0.00,
            'grand_total' => 399.00,
            'expires_at' => now()->addHours(24),
        ]);

        // Customer selects ONLINE
        $result = $checkoutService->handleIncomingMessage($phone, 'ONLINE PAYMENT', 'msg_online_select');
        $this->assertTrue($result['success']);

        $session->refresh();
        $this->assertEquals(WhatsAppCheckoutSession::STATUS_PAYMENT_PENDING, $session->status);
        $this->assertEquals('razorpay', $session->payment_method);
        $this->assertNotNull($session->order_id);
        $this->assertNotEmpty($session->razorpay_order_id);

        $order = Order::find($session->order_id);
        $this->assertEquals(399.00, (float) $order->grand_total);
        $this->assertEquals(0.00, (float) $order->shipping_charge);
        $this->assertEquals('pending', $order->payment_status);

        // Customer opens payment page in browser
        $response = $this->get('/checkout/whatsapp-pay/' . $session->session_token);
        $response->assertStatus(200);
        $response->assertSee('Complete Your Payment');
        $response->assertSee('399.00');
    }

    public function test_razorpay_payment_signature_verification_succeeds_and_marks_order_paid(): void
    {
        $product = $this->createProduct(['selling_price' => 399.00]);
        $phone = '919876543210';
        $checkoutService = app(WhatsAppCheckoutService::class);

        $session = WhatsAppCheckoutSession::create([
            'session_token' => 'tok_verify_test_789',
            'phone' => $phone,
            'status' => WhatsAppCheckoutSession::STATUS_AWAITING_PAYMENT_METHOD,
            'customer_name' => 'Meera Nair',
            'pincode' => '600001',
            'cart_data' => [
                'items' => [
                    [
                        'product_id' => $product->id,
                        'name' => $product->name,
                        'sku' => $product->sku,
                        'quantity' => 1,
                        'unit_price' => 399.00,
                        'mrp' => 499.00,
                        'gst_rate' => 18,
                        'line_total' => 399.00,
                    ],
                ],
            ],
            'address_data' => [
                'address_line1' => '10 Anna Salai',
                'city' => 'Chennai',
                'state' => 'Tamil Nadu',
                'pincode' => '600001',
                'country' => 'India',
            ],
            'subtotal' => 399.00,
            'shipping_charge' => 0.00,
            'grand_total' => 399.00,
            'expires_at' => now()->addHours(24),
        ]);

        $checkoutService->handleIncomingMessage($phone, 'ONLINE PAYMENT', 'msg_online_pay');
        $session->refresh();

        $rpOrderId = $session->razorpay_order_id;
        $rpPaymentId = 'pay_rp_mock_123';
        $secret = 'rzp_test_secret_123';
        $validSignature = hash_hmac('sha256', $rpOrderId . '|' . $rpPaymentId, $secret);

        // Post verification callback
        $verifyRes = $this->postJson('/checkout/whatsapp-pay/' . $session->session_token . '/verify', [
            'razorpay_order_id' => $rpOrderId,
            'razorpay_payment_id' => $rpPaymentId,
            'razorpay_signature' => $validSignature,
        ]);

        $verifyRes->assertStatus(200);
        $verifyRes->assertJson(['success' => true]);

        $order = $session->order->fresh();
        $this->assertEquals('paid', $order->payment_status);
        $this->assertEquals('confirmed', $order->order_status);

        $session->refresh();
        $this->assertEquals(WhatsAppCheckoutSession::STATUS_ORDER_CONFIRMED, $session->status);
    }

    public function test_razorpay_payment_invalid_signature_is_rejected(): void
    {
        $product = $this->createProduct(['selling_price' => 399.00]);
        $phone = '919876543210';
        $checkoutService = app(WhatsAppCheckoutService::class);

        $session = WhatsAppCheckoutSession::create([
            'session_token' => 'tok_invalid_sig_123',
            'phone' => $phone,
            'status' => WhatsAppCheckoutSession::STATUS_AWAITING_PAYMENT_METHOD,
            'customer_name' => 'Meera Nair',
            'pincode' => '600001',
            'cart_data' => [
                'items' => [
                    [
                        'product_id' => $product->id,
                        'name' => $product->name,
                        'sku' => $product->sku,
                        'quantity' => 1,
                        'unit_price' => 399.00,
                        'mrp' => 499.00,
                        'gst_rate' => 18,
                        'line_total' => 399.00,
                    ],
                ],
            ],
            'address_data' => [
                'address_line1' => '10 Anna Salai',
                'city' => 'Chennai',
                'state' => 'Tamil Nadu',
                'pincode' => '600001',
                'country' => 'India',
            ],
            'subtotal' => 399.00,
            'shipping_charge' => 0.00,
            'grand_total' => 399.00,
            'expires_at' => now()->addHours(24),
        ]);

        $checkoutService->handleIncomingMessage($phone, 'ONLINE PAYMENT', 'msg_online_pay2');
        $session->refresh();

        $verifyRes = $this->postJson('/checkout/whatsapp-pay/' . $session->session_token . '/verify', [
            'razorpay_order_id' => $session->razorpay_order_id,
            'razorpay_payment_id' => 'pay_rp_mock_123',
            'razorpay_signature' => 'invalid_tampered_signature',
        ]);

        $verifyRes->assertStatus(422);

        $order = $session->order->fresh();
        $this->assertNotEquals('paid', $order->payment_status);
    }

    public function test_webhook_message_deduplication_ignores_repeated_message_ids(): void
    {
        $phone = '919876543210';
        $msgId = 'wamid.dedup_test_999';

        $payload = [
            'object' => 'whatsapp_business_account',
            'entry' => [
                [
                    'changes' => [
                        [
                            'value' => [
                                'messages' => [
                                    [
                                        'id' => $msgId,
                                        'from' => $phone,
                                        'timestamp' => (string) time(),
                                        'type' => 'text',
                                        'text' => ['body' => 'Hello VANRITI'],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        // 1st request
        $res1 = $this->postJson('/whatsapp/webhook', $payload);
        $res1->assertStatus(200);
        $this->assertEquals(1, WhatsAppWebhookLog::where('message_id', $msgId)->count());

        // 2nd replayed request with same message_id
        $res2 = $this->postJson('/whatsapp/webhook', $payload);
        $res2->assertStatus(200);
        $this->assertEquals(1, WhatsAppWebhookLog::where('message_id', $msgId)->count());
    }

    public function test_incoming_cart_replaces_cart_items_so_only_sent_items_are_in_order(): void
    {
        $p1 = $this->createProduct(['sku' => 'VAN-SKU-300', 'selling_price' => 300.00]);
        $p2 = $this->createProduct(['sku' => 'VAN-SKU-250', 'selling_price' => 250.00]);
        $phone = '919876543210';

        $checkoutService = app(WhatsAppCheckoutService::class);

        // 1. Customer sends 1st cart (Product 1 = ₹300.00)
        $res = $checkoutService->handleIncomingCart($phone, $phone, [
            ['product_retailer_id' => 'VAN-SKU-300', 'quantity' => 1],
        ], 'msg_cart_1');
        $this->assertTrue($res['success']);

        $session = WhatsAppCheckoutSession::findActiveForPhone($phone);
        $this->assertNotNull($session);
        $this->assertEquals(300.00, (float) $session->subtotal);
        $this->assertEquals(0.00, (float) $session->shipping_charge);
        $this->assertCount(1, $session->cart_data['items']);

        // 2. Customer provides name, pincode, address
        $checkoutService->handleIncomingMessage($phone, 'Amit Sharma', 'msg_name');
        $checkoutService->handleIncomingMessage($phone, '110001', 'msg_pin');
        $checkoutService->handleIncomingMessage($phone, 'Sector 15, Block B, Flat 101', 'msg_addr');

        $session->refresh();
        $this->assertEquals(WhatsAppCheckoutSession::STATUS_AWAITING_ORDER_CONFIRMATION, $session->status);
        $this->assertEquals(300.00, (float) $session->subtotal);
        $this->assertEquals(0.00, (float) $session->shipping_charge);
        $this->assertEquals(300.00, (float) $session->grand_total);

        // 3. Customer submits 2nd cart with Product 2 only (₹250.00)
        $cart2Res = $checkoutService->handleIncomingCart($phone, $phone, [
            ['product_retailer_id' => 'VAN-SKU-250', 'quantity' => 1],
        ], 'msg_cart_2');
        $this->assertTrue($cart2Res['success']);
        $this->assertEquals('cart_updated', $cart2Res['action']);

        // 4. Verify only Product 2 is in the cart, old Product 1 is NOT retained, address preserved
        $session->refresh();
        $this->assertEquals(WhatsAppCheckoutSession::STATUS_AWAITING_ORDER_CONFIRMATION, $session->status);
        $this->assertEquals('Amit Sharma', $session->customer_name);
        $this->assertEquals('110001', $session->pincode);
        $this->assertCount(1, $session->cart_data['items']);
        $this->assertEquals('VAN-SKU-250', $session->cart_data['items'][0]['sku']);
        $this->assertEquals(250.00, (float) $session->subtotal);
        $this->assertEquals(0.00, (float) $session->shipping_charge);
        $this->assertEquals(250.00, (float) $session->grand_total);

        // 5. Customer confirms order
        $confirmRes = $checkoutService->handleIncomingMessage($phone, 'CONFIRM_ORDER', 'msg_confirm');
        $this->assertTrue($confirmRes['success']);

        // 6. Customer selects COD -> gets 10% Prepaid nudge, then confirms COD again
        $nudgeRes = $checkoutService->handleIncomingMessage($phone, 'PAY_COD', 'msg_cod_nudge');
        $this->assertTrue($nudgeRes['success']);

        $codRes = $checkoutService->handleIncomingMessage($phone, 'CONFIRM_COD_FINAL', 'msg_cod');
        $this->assertTrue($codRes['success']);

        $session->refresh();
        $order = Order::find($session->order_id);
        $this->assertNotNull($order);
        $this->assertEquals(250.00, (float) $order->grand_total);
        $this->assertEquals(0.00, (float) $order->shipping_charge);
        $this->assertCount(1, $order->items);
        $this->assertEquals('VAN-SKU-250', $order->items->first()->sku);
    }

    public function test_multi_item_incoming_cart_contains_only_the_submitted_items(): void
    {
        $p1 = $this->createProduct(['sku' => 'VAN-ITEM-A', 'selling_price' => 300.00]);
        $p2 = $this->createProduct(['sku' => 'VAN-ITEM-B', 'selling_price' => 250.00]);
        $phone = '919876543211';

        $checkoutService = app(WhatsAppCheckoutService::class);

        // Customer sends cart containing both items directly from catalogue
        $res = $checkoutService->handleIncomingCart($phone, $phone, [
            ['product_retailer_id' => 'VAN-ITEM-A', 'quantity' => 1],
            ['product_retailer_id' => 'VAN-ITEM-B', 'quantity' => 1],
        ], 'msg_multi_cart');

        $this->assertTrue($res['success']);
        $session = WhatsAppCheckoutSession::findActiveForPhone($phone);
        $this->assertNotNull($session);
        $this->assertCount(2, $session->cart_data['items']);
        $this->assertEquals(550.00, (float) $session->subtotal);
        $this->assertEquals(0.00, (float) $session->shipping_charge); // >= 499 free shipping
        $this->assertEquals(550.00, (float) $session->grand_total);

        // Complete checkout flow
        $checkoutService->handleIncomingMessage($phone, 'Pooja Singh', 'msg_name_2');
        $checkoutService->handleIncomingMessage($phone, '110001', 'msg_pin_2');
        $checkoutService->handleIncomingMessage($phone, 'Flat 402, Green Valley Apartments', 'msg_addr_2');
        $checkoutService->handleIncomingMessage($phone, 'CONFIRM_ORDER', 'msg_confirm_2');
        $checkoutService->handleIncomingMessage($phone, 'PAY_COD', 'msg_cod_2_nudge');
        $checkoutService->handleIncomingMessage($phone, 'CONFIRM_COD_FINAL', 'msg_cod_2');

        $session->refresh();
        $order = Order::find($session->order_id);
        $this->assertNotNull($order);
        $this->assertCount(2, $order->items);
        $this->assertEquals(550.00, (float) $order->grand_total);
    }

    public function test_whatsapp_payment_redirect_rejects_unsigned_or_mismatched_payment_id(): void
    {
        $product = $this->createProduct(['selling_price' => 399.00]);
        $phone = '919876543210';
        $checkoutService = app(WhatsAppCheckoutService::class);

        $session = WhatsAppCheckoutSession::create([
            'session_token' => 'tok_bypass_test_999',
            'phone' => $phone,
            'status' => WhatsAppCheckoutSession::STATUS_AWAITING_PAYMENT_METHOD,
            'customer_name' => 'Riya Sen',
            'pincode' => '400001',
            'cart_data' => [
                'items' => [
                    [
                        'product_id' => $product->id,
                        'name' => $product->name,
                        'sku' => $product->sku,
                        'quantity' => 1,
                        'unit_price' => 399.00,
                        'mrp' => 499.00,
                        'gst_rate' => 18,
                        'line_total' => 399.00,
                    ],
                ],
            ],
            'address_data' => [
                'address_line1' => '10 Marine Drive',
                'city' => 'Mumbai',
                'state' => 'Maharashtra',
                'pincode' => '400001',
                'country' => 'India',
            ],
            'subtotal' => 399.00,
            'shipping_charge' => 0.00,
            'grand_total' => 399.00,
            'expires_at' => now()->addHours(24),
        ]);

        $checkoutService->handleIncomingMessage($phone, 'ONLINE PAYMENT', 'msg_online_hijack');
        $session->refresh();

        // Crafted redirect with razorpay_payment_id alone (no signature) must NOT mark order paid
        $this->get('/checkout/whatsapp-pay/' . $session->session_token . '?razorpay_payment_id=pay_rp_mock_123')
            ->assertStatus(200);

        $this->assertSame('pending', $session->order->fresh()->payment_status);
    }

    public function test_buy_product_button_replaces_old_cart_items_and_checks_out_only_that_product(): void
    {
        $oldProduct = $this->createProduct(['sku' => 'VAN-OLD-100', 'selling_price' => 300.00]);
        $targetProduct = $this->createProduct(['sku' => 'VAN-DIRECT-499', 'selling_price' => 499.00]);
        $phone = '919876543210';

        $checkoutService = app(WhatsAppCheckoutService::class);

        // Customer had an old cart item in an active session
        $checkoutService->handleIncomingCart($phone, $phone, [
            ['product_retailer_id' => 'VAN-OLD-100', 'quantity' => 2],
        ], 'msg_old_cart');

        // Customer taps "Buy Now" on a single sent product (BUY_PRODUCT:VAN-DIRECT-499)
        $res = $checkoutService->processCustomerInput($phone, 'Buy Now', 'BUY_PRODUCT:VAN-DIRECT-499', 'msg_buy_direct');
        $this->assertTrue($res['success']);
        $this->assertEquals('name_requested', $res['action']);

        $session = WhatsAppCheckoutSession::findActiveForPhone($phone);
        $this->assertNotNull($session);
        $this->assertCount(1, $session->cart_data['items']);
        $this->assertEquals('VAN-DIRECT-499', $session->cart_data['items'][0]['sku']);
        $this->assertEquals(499.00, (float) $session->subtotal);
        $this->assertEquals(0.00, (float) $session->shipping_charge);
        $this->assertEquals(499.00, (float) $session->grand_total);
    }

    public function test_whatsapp_webhook_never_accepts_hardcoded_default_token_or_leaks_diagnostics(): void
    {
        Setting::where('key', 'whatsapp_webhook_verify_token')->delete();

        $this->get('/whatsapp/webhook?' . http_build_query([
            'hub_mode' => 'subscribe',
            'hub_verify_token' => 'vanriti_whatsapp_secret_token',
            'hub_challenge' => 'challenge_123',
        ]))->assertStatus(403);

        $this->get('/whatsapp/webhook?' . http_build_query([
            'diagnostics' => '1',
            'hub_verify_token' => 'vanriti_whatsapp_secret_token',
        ]))->assertStatus(403);
    }

    public function test_customer_who_switches_from_cod_to_prepaid_nudge_gets_10_percent_off_and_cta_payment_button(): void
    {
        Setting::updateOrCreate(['key' => 'prepaid_discount_enabled'], ['value' => '1']);
        Setting::updateOrCreate(['key' => 'prepaid_discount_percentage'], ['value' => '10']);

        $product = $this->createProduct(['selling_price' => 500.00, 'sku' => 'VAN-PREPAID-10']);
        $phone = '919876543210';

        $checkoutService = app(WhatsAppCheckoutService::class);

        $session = WhatsAppCheckoutSession::create([
            'session_token' => 'tok_cod_nudge_10',
            'phone' => $phone,
            'status' => WhatsAppCheckoutSession::STATUS_AWAITING_PAYMENT_METHOD,
            'customer_name' => 'Kavya Rao',
            'pincode' => '560001',
            'cart_data' => [
                'items' => [
                    [
                        'product_id' => $product->id,
                        'name' => $product->name,
                        'sku' => $product->sku,
                        'quantity' => 1,
                        'unit_price' => 500.00,
                        'mrp' => 599.00,
                        'gst_rate' => 18,
                        'line_total' => 500.00,
                    ],
                ],
            ],
            'address_data' => [
                'address_line1' => '12 MG Road',
                'city' => 'Bengaluru',
                'state' => 'Karnataka',
                'pincode' => '560001',
                'country' => 'India',
            ],
            'subtotal' => 500.00,
            'shipping_charge' => 0.00,
            'grand_total' => 500.00,
            'expires_at' => now()->addHours(24),
        ]);

        // 1. Customer initially selects COD -> receives 10% Prepaid nudge (no order yet)
        $nudgeRes = $checkoutService->handleIncomingMessage($phone, 'PAY_COD', 'msg_nudge_1');
        $this->assertTrue($nudgeRes['success']);

        $session->refresh();
        $this->assertEquals(WhatsAppCheckoutSession::STATUS_CONFIRMING_COD_NUDGE, $session->status);
        $this->assertNull($session->order_id);

        Http::assertSent(function ($request) {
            if (!str_contains($request->url(), 'graph.facebook.com')) {
                return false;
            }
            $interactive = $request->data()['interactive'] ?? [];
            $buttons = $interactive['action']['buttons'] ?? [];
            $ids = array_map(fn ($b) => $b['reply']['id'] ?? null, $buttons);
            return ($interactive['type'] ?? null) === 'button'
                && in_array('PAY_PREPAID_10', $ids, true)
                && in_array('CONFIRM_COD_FINAL', $ids, true);
        });

        // 2. Customer changes mind and chooses Prepaid (10% Off)
        $prepaidRes = $checkoutService->handleIncomingMessage($phone, 'PAY_PREPAID_10', 'msg_nudge_2');
        $this->assertTrue($prepaidRes['success']);

        $session->refresh();
        $this->assertEquals(WhatsAppCheckoutSession::STATUS_PAYMENT_PENDING, $session->status);
        $this->assertEquals('razorpay', $session->payment_method);
        $this->assertEquals(50.00, (float) $session->discount_amount);
        $this->assertEquals(0.00, (float) $session->shipping_charge);
        $this->assertEquals(450.00, (float) $session->grand_total);
        $this->assertNotNull($session->order_id);

        $order = Order::find($session->order_id);
        $this->assertNotNull($order);
        $this->assertEquals('razorpay', $order->payment_method);
        $this->assertEquals(0.00, (float) $order->shipping_charge);
        $this->assertEquals(50.00, (float) $order->prepaid_discount);
        $this->assertEquals(450.00, (float) $order->grand_total);
        $this->assertEquals(
            round((float) $order->grand_total, 2),
            round((float) $order->taxable_amount + (float) $order->tax_amount, 2)
        );

        // Verify CTA URL Pay Now button was dispatched with updated totals and order number
        Http::assertSent(function ($request) use ($order, $session) {
            if (!str_contains($request->url(), 'graph.facebook.com')) {
                return false;
            }
            $interactive = $request->data()['interactive'] ?? [];
            if (($interactive['type'] ?? null) !== 'cta_url') {
                return false;
            }
            $bodyText = $interactive['body']['text'] ?? '';
            $action = $interactive['action'] ?? [];
            $params = $action['parameters'] ?? [];

            return ($action['name'] ?? null) === 'cta_url'
                && ($params['display_text'] ?? null) === 'Pay Now'
                && ($params['url'] ?? '') === 'https://rzp.io/l/mock123'
                && str_contains($bodyText, $order->order_number)
                && str_contains($bodyText, '50.00')
                && str_contains($bodyText, '450.00');
        });
    }
}
