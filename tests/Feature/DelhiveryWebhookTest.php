<?php

namespace Tests\Feature;

use App\Models\OrderStatusHistory;
use App\Models\Setting;
use App\Models\ShipmentTrackingEvent;
use App\Notifications\OrderStatusNotification;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\Concerns\CreatesFulfilmentData;
use Tests\TestCase;

class DelhiveryWebhookTest extends TestCase
{
    use CreatesFulfilmentData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SettingsSeeder::class);
        Notification::fake();
    }

    public function test_manifested_webhook_persists_awb_and_packs_order(): void
    {
        $this->enableDelhivery(true);

        $order = $this->createOrder(['order_status' => 'confirmed']);
        $shipment = $this->createShipment($order);

        $this->postJson(route('delhivery.webhook', ['token' => 'whsec_delhivery_test']), [
            'Shipment' => [
                'AWB' => '1234567890123',
                'ReferenceNo' => $order->order_number,
                'Status' => [
                    'Status' => 'Manifested',
                    'StatusType' => 'UD',
                    'StatusDateTime' => '2026-12-08T10:15:00',
                    'StatusLocation' => 'Delhi Hub',
                    'Instructions' => 'Manifest uploaded',
                ],
            ],
        ])->assertOk()->assertJson(['result' => '1']);

        $shipment->refresh();
        $this->assertSame('1234567890123', $shipment->awb_number);
        $this->assertSame('Delhivery', $shipment->courier);
        $this->assertSame('packed', $shipment->status);
        $this->assertSame('packed', $order->fresh()->order_status);

        Notification::assertSentTo($order->user, OrderStatusNotification::class);
        $this->assertSame(1, OrderStatusHistory::where('order_id', $order->id)->where('status', 'packed')->count());
    }

    public function test_delivered_webhook_syncs_order_and_records_scan_events(): void
    {
        $this->enableDelhivery(true);

        $order = $this->createOrder(['order_status' => 'shipped']);
        $shipment = $this->createShipment($order, ['awb_number' => 'DLV999999999IN', 'status' => 'shipped']);

        $this->postJson(route('delhivery.webhook', ['token' => 'whsec_delhivery_test']), [
            'Shipment' => [
                'AWB' => 'DLV999999999IN',
                'ReferenceNo' => $order->order_number,
                'Status' => [
                    'Status' => 'Delivered',
                    'StatusType' => 'DL',
                    'StatusDateTime' => '2026-12-08T16:00:00',
                    'StatusLocation' => 'Bengaluru',
                    'Instructions' => 'Delivered to consignee',
                ],
                'Scans' => [
                    [
                        'ScanDetail' => [
                            'Scan' => 'Out for Delivery',
                            'ScanDateTime' => '2026-12-08T09:30:00',
                            'ScannedLocation' => 'Bengaluru Hub',
                            'Instructions' => 'Out for delivery',
                        ],
                    ],
                ],
            ],
        ])->assertOk()->assertJson(['result' => '1']);

        $shipment->refresh();
        $this->assertSame('delivered', $shipment->status);
        $this->assertNotNull($shipment->delivered_at);
        $this->assertSame('delivered', $order->fresh()->order_status);

        $this->assertSame(2, ShipmentTrackingEvent::where('shipment_id', $shipment->id)->count());
        Notification::assertSentTo($order->user, OrderStatusNotification::class);
    }

    public function test_replayed_webhook_is_idempotent(): void
    {
        $this->enableDelhivery(true);

        $order = $this->createOrder(['order_status' => 'shipped']);
        $shipment = $this->createShipment($order, ['awb_number' => 'DLV777777777IN', 'status' => 'shipped']);

        $payload = [
            'Shipment' => [
                'AWB' => 'DLV777777777IN',
                'ReferenceNo' => $order->order_number,
                'Status' => [
                    'Status' => 'Delivered',
                    'StatusType' => 'DL',
                    'StatusDateTime' => '2026-12-08T16:00:00',
                    'StatusLocation' => 'Bengaluru',
                    'Instructions' => 'Delivered to customer',
                ],
            ],
        ];

        $this->postJson(route('delhivery.webhook', ['token' => 'whsec_delhivery_test']), $payload)->assertOk();
        $this->postJson(route('delhivery.webhook', ['token' => 'whsec_delhivery_test']), $payload)->assertOk();

        $this->assertSame(1, ShipmentTrackingEvent::where('shipment_id', $shipment->id)->count());
        Notification::assertSentTo($order->user, OrderStatusNotification::class, 1);
        $this->assertSame(1, OrderStatusHistory::where('order_id', $order->id)->where('status', 'delivered')->count());
    }

    public function test_rto_delivered_webhook_maps_to_returned_not_delivered(): void
    {
        $this->enableDelhivery(true);

        $order = $this->createOrder(['order_status' => 'shipped']);
        $shipment = $this->createShipment($order, ['awb_number' => 'DLV-RTO-1', 'status' => 'shipped']);

        $this->postJson(route('delhivery.webhook', ['token' => 'whsec_delhivery_test']), [
            'Shipment' => [
                'AWB' => 'DLV-RTO-1',
                'ReferenceNo' => $order->order_number,
                'Status' => [
                    'Status' => 'Delivered',
                    'StatusType' => 'RT',
                    'StatusDateTime' => '2026-12-08T16:00:00',
                    'StatusLocation' => 'Origin Hub',
                    'Instructions' => 'RTO delivered to shipper',
                ],
            ],
        ])->assertOk()->assertJson(['result' => '1']);

        $this->assertSame('returned', $shipment->fresh()->status);
        $this->assertSame('cancelled', $order->fresh()->order_status);
    }

    public function test_webhook_rejects_invalid_credentials(): void
    {
        $this->enableDelhivery(true, 'whsec_delhivery_test');

        $order = $this->createOrder(['order_status' => 'confirmed']);
        $this->createShipment($order);

        $this->postJson(route('delhivery.webhook'), [
            'Shipment' => ['ReferenceNo' => $order->order_number],
        ], [
            'x-delhivery-signature' => 'invalid-hmac',
        ])->assertStatus(401);

        $this->assertSame('confirmed', $order->fresh()->order_status);
        Notification::assertNothingSent();
    }

    public function test_webhook_fails_closed_when_no_secret_configured(): void
    {
        $this->enableDelhivery(false, '');
        Setting::updateOrCreate(['key' => 'delhivery_api_token'], ['value' => '']);
        Setting::updateOrCreate(['key' => 'delhivery_webhook_secret'], ['value' => '']);

        $order = $this->createOrder(['order_status' => 'confirmed']);
        $shipment = $this->createShipment($order);

        $this->postJson(route('delhivery.webhook'), [
            'ReferenceNo' => $order->order_number,
            'webhook_secret' => 'wrong-secret',
        ])->assertStatus(401);

        $this->assertSame('confirmed', $order->fresh()->order_status);
        $this->assertSame('pending', $shipment->fresh()->status);
        Notification::assertNothingSent();
    }

    public function test_webhook_returns_404_for_unknown_order(): void
    {
        $this->enableDelhivery(true);

        $this->postJson(route('delhivery.webhook', ['token' => 'whsec_delhivery_test']), [
            'Shipment' => [
                'AWB' => 'UNKNOWN-AWB',
                'ReferenceNo' => 'DLV-DOES-NOT-EXIST',
                'Status' => ['Status' => 'Delivered', 'StatusType' => 'DL'],
            ],
        ])->assertStatus(404)->assertJson(['result' => '0']);
    }

    public function test_webhook_ignored_when_disabled(): void
    {
        $this->enableDelhivery(true, 'whsec_delhivery_test');
        Setting::updateOrCreate(['key' => 'delhivery_webhook_enabled'], ['value' => '0']);

        $order = $this->createOrder(['order_status' => 'confirmed']);
        $shipment = $this->createShipment($order);

        $this->postJson(route('delhivery.webhook', ['token' => 'whsec_delhivery_test']), [
            'Shipment' => [
                'ReferenceNo' => $order->order_number,
                'Status' => ['Status' => 'Delivered', 'StatusType' => 'DL'],
            ],
        ])->assertOk()->assertJson(['message' => 'Webhook disabled']);

        $this->assertSame('confirmed', $order->fresh()->order_status);
        $this->assertSame('pending', $shipment->fresh()->status);
    }

    public function test_webhook_authenticates_via_bearer_or_flat_payload(): void
    {
        $this->enableDelhivery(true, 'whsec_delhivery_test');

        $order = $this->createOrder(['order_status' => 'confirmed']);
        $shipment = $this->createShipment($order);

        $this->postJson(route('delhivery.webhook'), [
            'OrderId' => $order->order_number,
            'CurrentStatus' => 'In Transit',
            'Awb' => '1499998888777',
        ], [
            'Authorization' => 'Bearer whsec_delhivery_test',
        ])->assertOk()->assertJson(['result' => '1']);

        $shipment->refresh();
        $this->assertSame('1499998888777', $shipment->awb_number);
        $this->assertSame('Delhivery', $shipment->courier);
        $this->assertSame('shipped', $shipment->status);
        $this->assertSame('shipped', $order->fresh()->order_status);
        $this->assertSame('https://www.delhivery.com/track/package/1499998888777', $shipment->tracking_url);
    }
}
