<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderService;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SettingsSeeder::class);
    }

    protected function orderData(): array
    {
        return [
            'billing' => [
                'full_name' => 'Aarav Mehta',
                'mobile' => '9876543210',
                'address_line1' => '42 MG Road',
                'city' => 'Bengaluru',
                'state' => 'Karnataka',
                'pincode' => '560038',
                'country' => 'India',
            ],
            'shipping' => [
                'full_name' => 'Aarav Mehta',
                'mobile' => '9876543210',
                'address_line1' => '42 MG Road',
                'city' => 'Bengaluru',
                'state' => 'Karnataka',
                'pincode' => '560038',
                'country' => 'India',
            ],
            'shipping_method' => 'standard',
            'payment_method' => 'cod',
            'notes' => null,
        ];
    }

    protected function makeCart(User $user, Product $product, int $qty): Cart
    {
        $cart = Cart::create([
            'owner_type' => User::class,
            'owner_id' => $user->id,
        ]);
        $cart->items()->create([
            'product_id' => $product->id,
            'quantity' => $qty,
            'unit_price' => $product->selling_price,
            'mrp' => $product->mrp,
            'gst_rate' => $product->gst_rate,
        ]);

        return $cart->fresh();
    }

    public function test_intra_state_order_records_cgst_and_sgst(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->active()->create([
            'selling_price' => 500.00,
            'mrp' => 500.00,
            'gst_rate' => 5,
            'stock' => 10,
        ]);

        $cart = $this->makeCart($user, $product, 1);
        $data = $this->orderData();
        $data['shipping']['state'] = 'Haryana';
        $data['billing']['state'] = 'Haryana';

        $order = app(OrderService::class)->placeOrder($user, $cart, $data);

        // 500 inclusive of 5% GST -> taxable 476.19, GST 23.81; free shipping (>=499)
        $this->assertTrue($order->isIntraState());
        $this->assertEqualsWithDelta(476.19, (float) $order->taxable_amount, 0.01);
        $this->assertEqualsWithDelta(23.81, (float) $order->tax_amount, 0.01);
        $this->assertEqualsWithDelta(11.91, (float) $order->cgst_amount, 0.01);
        $this->assertEqualsWithDelta(11.90, (float) $order->sgst_amount, 0.01);
        $this->assertEqualsWithDelta(0.00, (float) $order->igst_amount, 0.01);
        $this->assertEqualsWithDelta(500.00, (float) $order->grand_total, 0.01);
        $this->assertEqualsWithDelta(500.00, (float) $order->amount_due, 0.01);
    }

    public function test_place_order_throws_when_insufficient_stock(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->active()->create([
            'selling_price' => 200.00,
            'mrp' => 200.00,
            'gst_rate' => 0,
            'stock' => 3,
        ]);

        $cart = $this->makeCart($user, $product, 10);

        $this->expectException(\RuntimeException::class);
        app(OrderService::class)->placeOrder($user, $cart, $this->orderData());

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_cancel_order_restores_stock(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->active()->create([
            'selling_price' => 300.00,
            'mrp' => 300.00,
            'gst_rate' => 0,
            'stock' => 10,
        ]);

        $cart = $this->makeCart($user, $product, 2);
        $order = app(OrderService::class)->placeOrder($user, $cart, $this->orderData());

        // stock should be 8 after order
        $this->assertSame(8, (int) $product->fresh()->stock);

        $this->actingAs($user, 'web')
            ->post(route('account.order.cancel', $order), ['reason' => 'Changed my mind'])
            ->assertSessionHas('success');

        $order->refresh();
        $this->assertSame('cancelled', $order->order_status);

        // Stock restored
        $this->assertSame(10, (int) $product->fresh()->stock);

        $this->assertDatabaseHas('inventory_transactions', [
            'reference_type' => Order::class,
            'reference_id' => $order->id,
            'type' => 'reversal',
            'quantity_change' => 2,
        ]);
    }

    public function test_order_number_matches_format_after_place_order(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->active()->create([
            'selling_price' => 150.00,
            'mrp' => 150.00,
            'gst_rate' => 0,
            'stock' => 10,
        ]);

        $cart = $this->makeCart($user, $product, 1);
        $order = app(OrderService::class)->placeOrder($user, $cart, $this->orderData());

        $this->assertMatchesRegularExpression('/^VAN-\d{4}-\d{6}$/', $order->order_number);
        $this->assertNotSame('TEMP', $order->order_number);
    }

    public function test_order_service_cart_is_emptied_after_place_order(): void
    {
        $user = User::factory()->create();
        $product = Product::factory()->active()->create([
            'selling_price' => 120.00,
            'mrp' => 120.00,
            'gst_rate' => 0,
            'stock' => 10,
        ]);

        $cart = $this->makeCart($user, $product, 1);
        app(OrderService::class)->placeOrder($user, $cart, $this->orderData());

        $this->assertSame(0, $cart->fresh()->items()->count());
    }
}
