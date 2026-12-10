<?php

namespace Tests\Feature;

use App\Models\OrderItem;
use App\Models\Shipment;
use App\Models\ShipmentTrackingEvent;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesFulfilmentData;
use Tests\TestCase;

class CustomOrderTrackingTest extends TestCase
{
    use RefreshDatabase, CreatesFulfilmentData;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SettingsSeeder::class);
    }

    public function test_track_page_loads_successfully(): void
    {
        $response = $this->get(route('track'));
        $response->assertOk();
        $response->assertSee('Track Your Order');
        $response->assertSee('Order # or AWB Number');
    }

    public function test_customer_can_track_order_with_order_number_and_mobile(): void
    {
        $order = $this->createOrder([
            'order_number' => 'VAN-2026-TEST01',
            'shipping_mobile' => '9876543210',
            'order_status' => 'shipped',
            'grand_total' => 4500,
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_name' => 'Rose Silk Banarasi Dupatta',
            'quantity' => 1,
            'unit_price' => 4500,
            'mrp' => 4500,
            'taxable_amount' => 4285.71,
            'gst_rate' => 5,
        ]);

        $shipment = Shipment::create([
            'order_id' => $order->id,
            'courier' => 'Delhivery Express',
            'awb_number' => 'DEL1234567890',
            'status' => 'shipped',
            'estimated_delivery' => now()->addDays(2)->toDateString(),
        ]);

        ShipmentTrackingEvent::create([
            'shipment_id' => $shipment->id,
            'status' => 'in_transit',
            'description' => 'Bagged and departed Jaipur transit facility',
            'location' => 'Jaipur Sort Center',
            'event_date' => now()->subHours(4),
        ]);

        $response = $this->post(route('track.lookup'), [
            'order_number' => 'VAN-2026-TEST01',
            'mobile' => '9876543210',
        ]);

        $response->assertOk();
        $response->assertSee('VAN-2026-TEST01');
        $response->assertSee('Delhivery Express');
        $response->assertSee('DEL1234567890');
        $response->assertSee('In Transit');
        $response->assertSee('Rose Silk Banarasi Dupatta');
        $response->assertSee('Bagged and departed Jaipur transit facility');
        $response->assertSee('Jaipur Sort Center');
    }

    public function test_customer_can_track_order_using_awb_number(): void
    {
        $order = $this->createOrder([
            'order_number' => 'VAN-2026-AWB01',
            'shipping_mobile' => '9811223344',
            'order_status' => 'shipped',
        ]);

        $shipment = Shipment::create([
            'order_id' => $order->id,
            'courier' => 'Blue Dart Express',
            'awb_number' => 'BLUEDART998877',
            'status' => 'shipped',
        ]);

        $response = $this->post(route('track.lookup'), [
            'order_number' => 'BLUEDART998877', // Lookup by AWB
            'mobile' => '9811223344',
        ]);

        $response->assertOk();
        $response->assertSee('VAN-2026-AWB01');
        $response->assertSee('Blue Dart Express');
        $response->assertSee('BLUEDART998877');
    }

    public function test_signed_tracking_url_renders_custom_branded_page_directly(): void
    {
        $order = $this->createOrder([
            'order_number' => 'VAN-2026-SIGNED',
            'shipping_mobile' => '9877001122',
            'order_status' => 'out_for_delivery',
        ]);

        $signedUrl = $order->trackingUrl();
        $this->assertStringContainsString('/track/VAN-2026-SIGNED', $signedUrl);

        $response = $this->get($signedUrl);
        $response->assertOk();
        $response->assertSee('VAN-2026-SIGNED');
        $response->assertSee('Out for Delivery');
        $response->assertSee('Need Help? Chat on WhatsApp');
    }

    public function test_direct_order_tracking_link_renders_tracking_page(): void
    {
        $order = $this->createOrder([
            'order_number' => 'VAN-2026-DIRECT',
            'shipping_mobile' => '9877001122',
            'order_status' => 'shipped',
        ]);

        // Unauthenticated unsigned access to direct order route is blocked (IDOR prevention)
        $this->get(route('track.order', ['order' => $order->order_number]))
            ->assertForbidden();

        // Signed URL or mobile-verified query string grants access
        $this->get($order->trackingUrl())
            ->assertOk()
            ->assertSee('VAN-2026-DIRECT');

        $queryResponse = $this->get('/track?order=' . $order->order_number . '&mobile=9877001122');
        $queryResponse->assertOk();
        $queryResponse->assertSee('VAN-2026-DIRECT');
    }

    public function test_meta_whatsapp_encoded_template_placeholder_url_redirects_and_renders_tracking(): void
    {
        $order = $this->createOrder([
            'order_number' => 'VAN-2026-METAWAP',
            'shipping_mobile' => '9877001122',
            'order_status' => 'shipped',
        ]);

        $response = $this->get('/%7B%7B1%7D%7Dtrack?order=' . $order->order_number);
        $response->assertRedirect('/track?order=' . $order->order_number);

        // Redirect without mobile shows search form with order pre-filled, never leaking mobile
        $followForm = $this->get('/track?order=' . $order->order_number);
        $followForm->assertOk();
        $followForm->assertDontSee('9877001122');

        // Verifying with mobile renders the tracking details
        $verified = $this->get('/track?order=' . $order->order_number . '&mobile=9877001122');
        $verified->assertOk();
        $verified->assertSee('VAN-2026-METAWAP');
    }

    public function test_meta_whatsapp_double_encoded_url_redirects_and_renders_tracking(): void
    {
        $order = $this->createOrder([
            'order_number' => 'VAN-2026-METAWAP2',
            'shipping_mobile' => '9877001122',
            'order_status' => 'shipped',
        ]);

        // Case: double-encoded question mark with duplicate query string (e.g. from broken Apache redirect)
        $response = $this->get('/track%253Forder=' . $order->order_number . '?order=' . $order->order_number);
        $response->assertRedirect('/track?order=' . $order->order_number);

        // Case: double-encoded question mark standalone
        $response2 = $this->get('/track%253Forder=' . $order->order_number);
        $response2->assertRedirect('/track?order=' . $order->order_number);

        // Case: single-encoded question mark in path
        $response3 = $this->get('/track%3Forder=' . $order->order_number);
        $response3->assertRedirect('/track?order=' . $order->order_number);

        $follow = $this->get('/track?order=' . $order->order_number . '&mobile=9877001122');
        $follow->assertOk();
        $follow->assertSee('VAN-2026-METAWAP2');
    }

    public function test_order_owner_can_access_tracking_page_without_signature(): void
    {
        $user = \App\Models\User::factory()->create();
        $order = $this->createOrder([
            'user_id' => $user->id,
            'order_number' => 'VAN-2026-USEROWNED',
            'shipping_mobile' => '9877001122',
            'order_status' => 'shipped',
        ]);

        $response = $this->actingAs($user, 'web')
            ->get(route('track.order', ['order' => $order->order_number]));

        $response->assertOk();
        $response->assertSee('VAN-2026-USEROWNED');
    }

    public function test_admin_can_access_tracking_page_directly(): void
    {
        $admin = \App\Models\Admin::factory()->create();
        $order = $this->createOrder([
            'order_number' => 'VAN-2026-ADMINVIEW',
            'shipping_mobile' => '9877001122',
            'order_status' => 'shipped',
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->get(route('track.order', ['order' => $order->order_number]));

        $response->assertOk();
        $response->assertSee('VAN-2026-ADMINVIEW');
    }

    public function test_carrier_tracking_url_resolves_and_never_returns_shipmojo(): void
    {
        $order = $this->createOrder([
            'order_number' => 'VAN-2026-EKART',
            'shipping_mobile' => '9877001122',
            'order_status' => 'shipped',
            'tracking_url' => 'https://shipmojo.com/track/SPBP1000023877', // Legacy ShipMojo URL in DB
        ]);

        $shipment = Shipment::create([
            'order_id' => $order->id,
            'courier' => 'Ekart Flat Price',
            'awb_number' => 'SPBP1000023877',
            'status' => 'shipped',
        ]);

        // Model accessor should prevent returning ShipMojo URL
        $this->assertStringNotContainsString('shipmojo.com', $order->tracking_url);
        $this->assertStringContainsString('/track/VAN-2026-EKART', $order->tracking_url);

        // externalTrackingUrl should point to real carrier website
        $this->assertSame(
            'https://ekartlogistics.com/shipmenttrack/SPBP1000023877',
            $order->externalTrackingUrl()
        );
    }
}
