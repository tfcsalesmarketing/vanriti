<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\Product;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\CreatesFulfilmentData;
use Tests\TestCase;

class AdminBulkDelhiveryTest extends TestCase
{
    use CreatesFulfilmentData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function actingAdmin(): Admin
    {
        $admin = Admin::factory()->superAdmin()->create();
        $this->actingAs($admin, 'admin');

        return $admin;
    }

    public function test_bulk_push_manifests_orders_and_assigns_waybills(): void
    {
        $this->enableDelhivery();
        $this->actingAdmin();

        $product = Product::factory()->active()->create(['weight' => 250, 'unit' => 'gm']);
        $a = $this->createOrder();
        $b = $this->createOrder();
        foreach ([$a, $b] as $ord) {
            $ord->items()->create([
                'product_id' => $product->id,
                'product_name' => $product->name,
                'sku' => $product->sku,
                'quantity' => 1,
                'unit_price' => 500,
                'total_price' => 500,
            ]);
        }

        Http::fake([
            'track.delhivery.com/*' => Http::sequence()
                ->push(['success' => true, 'packages' => [['waybill' => 'DLV-AWB-A', 'ref' => $a->order_number, 'status' => 'Success']]])
                ->push(['success' => true, 'packages' => [['waybill' => 'DLV-AWB-B', 'ref' => $b->order_number, 'status' => 'Success']]]),
            '*' => Http::response(['ok' => true], 200),
        ]);

        $this->post(route('admin.orders.delhivery.bulk.push'), [
            'order_ids' => [$a->id, $b->id],
        ])->assertRedirect()->assertSessionHas('success');

        $dlvRequests = Http::recorded(fn ($req) => str_contains($req->url(), 'track.delhivery.com/api/cmu/create.json'));
        $this->assertCount(2, $dlvRequests);

        $shipA = $a->shipments()->first();
        $shipB = $b->shipments()->first();
        $this->assertNotNull($shipA->delhivery_pushed_at);
        $this->assertSame('DLV-AWB-A', $shipA->awb_number);
        $this->assertSame('Delhivery', $shipA->courier);
        $this->assertSame('packed', $shipA->status);
        $this->assertSame('DLV-AWB-B', $shipB->awb_number);
    }

    public function test_bulk_push_surfaces_delhivery_package_remarks_on_failure(): void
    {
        $this->enableDelhivery();
        $this->actingAdmin();

        Http::fake([
            'track.delhivery.com/api/cmu/create.json' => Http::response([
                'success' => false,
                'rmk' => 'Error',
                'packages' => [
                    ['status' => 'Fail', 'remarks' => 'ClientWarehouse matching query does not exist.'],
                ],
            ], 200),
        ]);

        $product = Product::factory()->active()->create(['weight' => 250, 'unit' => 'gm']);
        $order = $this->createOrder();
        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'sku' => $product->sku,
            'quantity' => 1,
            'unit_price' => 500,
            'total_price' => 500,
        ]);

        $this->post(route('admin.orders.delhivery.bulk.push'), [
            'order_ids' => [$order->id],
        ])->assertRedirect()->assertSessionHas(
            'error',
            fn (string $message) => str_contains($message, 'ClientWarehouse matching query does not exist.')
        );

        $this->assertFalse($order->shipments()->whereNotNull('delhivery_pushed_at')->exists());
    }

    public function test_bulk_schedule_pickup_requires_awb_and_marks_order_shipped(): void
    {
        $this->enableDelhivery();
        $this->actingAdmin();

        Http::fake([
            'track.delhivery.com/fm/request/new/' => Http::response([
                'success' => true,
                'pickup_id' => 'PUR99887766',
                'rmsg' => 'Pickup request successfully created',
            ]),
            '*' => Http::response(['ok' => true], 200),
        ]);

        $product = Product::factory()->active()->create(['weight' => 250, 'unit' => 'gm']);
        $order = $this->createOrder();
        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'sku' => $product->sku,
            'quantity' => 1,
            'unit_price' => 500,
            'total_price' => 500,
        ]);
        $shipment = $this->createShipment($order, ['awb_number' => 'DLV-PKP-01', 'status' => 'packed']);

        $this->post(route('admin.orders.delhivery.bulk.schedule-pickup'), [
            'order_ids' => [$order->id],
        ])->assertRedirect()->assertSessionHas('success');

        Http::assertSent(fn ($req) => str_contains($req->url(), 'track.delhivery.com/fm/request/new/'));

        $this->assertSame('PUR99887766', $shipment->fresh()->delhivery_pickup_id);
        $this->assertSame('shipped', $shipment->fresh()->status);
        $this->assertSame('shipped', $order->fresh()->order_status);
    }

    public function test_bulk_labels_downloads_zip_of_pdfs_from_direct_stream(): void
    {
        $this->enableDelhivery();
        $this->actingAdmin();

        Http::fake([
            'track.delhivery.com/api/p/packing_slip*' => Http::response(
                '%PDF-1.4 FAKEPDF',
                200,
                ['Content-Type' => 'application/pdf']
            ),
        ]);

        $product = Product::factory()->active()->create(['weight' => 250, 'unit' => 'gm']);
        $order = $this->createOrder();
        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'sku' => $product->sku,
            'quantity' => 1,
            'unit_price' => 500,
            'total_price' => 500,
        ]);
        $this->createShipment($order, ['awb_number' => 'AWBLBL01']);

        $response = $this->post(route('admin.orders.delhivery.bulk.labels'), [
            'order_ids' => [$order->id],
        ]);

        $response->assertOk();
        $this->assertStringContainsString('zip', (string) $response->headers->get('content-type'));
    }

    public function test_single_label_falls_back_to_dompdf_when_packing_slip_returns_json(): void
    {
        $this->enableDelhivery();
        $this->actingAdmin();

        Http::fake([
            'track.delhivery.com/api/p/packing_slip*' => Http::response([
                'packages' => [[
                    'wbn' => 'AWBJSON01',
                    'oid' => 'VAN-JSON-01',
                    'name' => 'Asha Verma',
                    'address' => '12 Park Street',
                    'destination' => 'Kolkata',
                    'pin' => '700016',
                    'contact' => '9876543210',
                    'pt' => 'Prepaid',
                    'sort_code' => 'CCU/EXP',
                    'cl' => 'VANRITI',
                ]],
            ], 200),
        ]);

        $order = $this->createOrder(['order_number' => 'VAN-JSON-01']);
        $this->createShipment($order, ['awb_number' => 'AWBJSON01', 'status' => 'packed']);

        $response = $this->get(route('admin.orders.delhivery.label', $order));

        $response->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $response->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_bulk_labels_returns_error_when_no_labels_available(): void
    {
        $this->enableDelhivery();
        $this->actingAdmin();

        $product = Product::factory()->active()->create(['weight' => 250, 'unit' => 'gm']);
        $order = $this->createOrder();
        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'sku' => $product->sku,
            'quantity' => 1,
            'unit_price' => 500,
            'total_price' => 500,
        ]);

        $this->post(route('admin.orders.delhivery.bulk.labels'), [
            'order_ids' => [$order->id],
        ])->assertRedirect()->assertSessionHas('error');
    }

    public function test_bulk_labels_returns_json_error_for_ajax_request(): void
    {
        $this->enableDelhivery();
        $this->actingAdmin();

        $product = Product::factory()->active()->create(['weight' => 250, 'unit' => 'gm']);
        $order = $this->createOrder();
        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'sku' => $product->sku,
            'quantity' => 1,
            'unit_price' => 500,
            'total_price' => 500,
        ]);

        $this->postJson(route('admin.orders.delhivery.bulk.labels'), [
            'order_ids' => [$order->id],
        ])->assertStatus(422)->assertJson(['success' => false]);
    }
}
