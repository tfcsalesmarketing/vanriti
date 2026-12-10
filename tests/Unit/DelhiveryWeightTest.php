<?php

namespace Tests\Unit;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\Setting;
use App\Services\DelhiveryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DelhiveryWeightTest extends TestCase
{
    use RefreshDatabase;

    public function test_calculate_order_weight_sums_actual_product_weights(): void
    {
        $service = app(DelhiveryService::class);

        $order = new Order;
        $order->id = 9999;

        $p1 = new Product(['name' => 'Oil', 'weight' => 100, 'unit' => 'gm']);
        $p2 = new Product(['name' => 'Powder', 'weight' => 200, 'unit' => 'gm']);

        $item1 = new OrderItem(['quantity' => 2, 'product_name' => 'Oil']);
        $item1->setRelation('product', $p1);
        $item1->setRelation('variant', null);

        $item2 = new OrderItem(['quantity' => 1, 'product_name' => 'Powder']);
        $item2->setRelation('product', $p2);
        $item2->setRelation('variant', null);

        $order->setRelation('items', collect([$item1, $item2]));

        $this->assertEquals(400, $service->calculateOrderWeight($order));
    }

    public function test_calculate_order_weight_converts_kg_and_variant_weight_without_auto_fallback(): void
    {
        $service = app(DelhiveryService::class);

        $order = new Order;
        $order->id = 9997;

        $pKg = new Product(['name' => 'Bulk Pack', 'weight' => 1.5, 'unit' => 'kg']);
        $pSimple = new Product(['name' => 'Herbal Tea', 'weight' => 25, 'unit' => 'gm']);
        $variant = new ProductVariant(['weight' => '0.25 kg']);

        $item1 = new OrderItem(['quantity' => 1, 'product_name' => 'Bulk Pack']);
        $item1->setRelation('product', $pKg);
        $item1->setRelation('variant', null);

        $item2 = new OrderItem(['quantity' => 2, 'product_name' => 'Herbal Tea']);
        $item2->setRelation('product', $pSimple);
        $item2->setRelation('variant', $variant);

        $order->setRelation('items', collect([$item1, $item2]));

        // 1500g + (2 * 250g) = 2000g
        $this->assertEquals(2000, $service->calculateOrderWeight($order));
    }

    public function test_calculate_order_weight_throws_when_product_weight_is_missing_instead_of_auto_default(): void
    {
        $service = app(DelhiveryService::class);

        $order = new Order;
        $order->id = 9996;

        $product = new Product(['name' => 'Weightless Oil', 'weight' => null, 'unit' => 'gm']);
        $item = new OrderItem(['quantity' => 1, 'product_name' => 'Weightless Oil']);
        $item->setRelation('product', $product);
        $item->setRelation('variant', null);
        $order->setRelation('items', collect([$item]));

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('does not have a weight configured');

        $service->calculateOrderWeight($order);
    }

    public function test_package_dimensions_use_configured_upto_500gm_and_above_500gm_settings(): void
    {
        Setting::updateOrCreate(['key' => 'delhivery_pkg_upto_500_length'], ['value' => '14', 'group' => 'delhivery', 'type' => 'number']);
        Setting::updateOrCreate(['key' => 'delhivery_pkg_upto_500_width'], ['value' => '11', 'group' => 'delhivery', 'type' => 'number']);
        Setting::updateOrCreate(['key' => 'delhivery_pkg_upto_500_height'], ['value' => '6', 'group' => 'delhivery', 'type' => 'number']);
        Setting::updateOrCreate(['key' => 'delhivery_pkg_above_500_length'], ['value' => '24', 'group' => 'delhivery', 'type' => 'number']);
        Setting::updateOrCreate(['key' => 'delhivery_pkg_above_500_width'], ['value' => '18', 'group' => 'delhivery', 'type' => 'number']);
        Setting::updateOrCreate(['key' => 'delhivery_pkg_above_500_height'], ['value' => '12', 'group' => 'delhivery', 'type' => 'number']);

        $service = app(DelhiveryService::class);

        $this->assertSame(['length' => 14, 'width' => 11, 'height' => 6], $service->calculatePackageDimensions(200));
        $this->assertSame(['length' => 14, 'width' => 11, 'height' => 6], $service->calculatePackageDimensions(500));
        $this->assertSame(['length' => 24, 'width' => 18, 'height' => 12], $service->calculatePackageDimensions(501));
    }

    public function test_package_dimensions_throw_when_not_configured_in_settings(): void
    {
        Setting::updateOrCreate(['key' => 'delhivery_pkg_upto_500_length'], ['value' => '', 'group' => 'delhivery', 'type' => 'number']);
        Setting::updateOrCreate(['key' => 'delhivery_pkg_upto_500_width'], ['value' => '', 'group' => 'delhivery', 'type' => 'number']);
        Setting::updateOrCreate(['key' => 'delhivery_pkg_upto_500_height'], ['value' => '', 'group' => 'delhivery', 'type' => 'number']);

        $service = app(DelhiveryService::class);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('package up to 500gm are not configured');

        $service->calculatePackageDimensions(250);
    }
}
