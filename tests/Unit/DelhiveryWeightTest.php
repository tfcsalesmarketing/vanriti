<?php

namespace Tests\Unit;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Services\DelhiveryService;
use Tests\TestCase;

class DelhiveryWeightTest extends TestCase
{
    public function test_calculate_order_weight_sums_actual_product_weights(): void
    {
        $service = app(DelhiveryService::class);

        $order = new Order;
        $order->id = 9999;

        $p1 = new Product(['weight' => 100, 'unit' => 'gm']);
        $p2 = new Product(['weight' => 200, 'unit' => 'gm']);

        $item1 = new OrderItem(['quantity' => 2]);
        $item1->setRelation('product', $p1);
        $item1->setRelation('variant', null);

        $item2 = new OrderItem(['quantity' => 1]);
        $item2->setRelation('product', $p2);
        $item2->setRelation('variant', null);

        $order->setRelation('items', collect([$item1, $item2]));

        $this->assertEquals(400, $service->calculateOrderWeight($order));
    }

    public function test_two_items_of_100g_equals_200g(): void
    {
        $service = app(DelhiveryService::class);

        $order = new Order;
        $order->id = 9998;

        $product = new Product(['weight' => 100, 'unit' => 'gm']);

        $item = new OrderItem(['quantity' => 2]);
        $item->setRelation('product', $product);
        $item->setRelation('variant', null);

        $order->setRelation('items', collect([$item]));

        $this->assertEquals(200, $service->calculateOrderWeight($order));
    }

    public function test_package_dimensions_do_not_exceed_actual_volumetric_weight(): void
    {
        $service = app(DelhiveryService::class);

        $dim200 = $service->calculatePackageDimensions(200);
        $volWeight200 = ($dim200['length'] * $dim200['width'] * $dim200['height']) / 5;

        $this->assertLessThanOrEqual(200, $volWeight200);
    }
}
