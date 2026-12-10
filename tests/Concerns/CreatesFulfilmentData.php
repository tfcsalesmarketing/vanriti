<?php

namespace Tests\Concerns;

use App\Models\Order;
use App\Models\Setting;
use App\Models\Shipment;
use App\Models\User;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

trait CreatesFulfilmentData
{
    protected function enableDelhivery(bool $webhook = false, string $secret = 'whsec_delhivery_test'): void
    {
        Setting::updateOrCreate(['key' => 'delhivery_enabled'], ['value' => '1', 'group' => 'delhivery']);
        Setting::updateOrCreate(['key' => 'delhivery_environment'], ['value' => 'production', 'group' => 'delhivery']);
        Setting::updateOrCreate(['key' => 'delhivery_api_token'], ['value' => Crypt::encryptString('delhivery_test_token'), 'group' => 'delhivery']);
        Setting::updateOrCreate(['key' => 'delhivery_pickup_location'], ['value' => 'VANRITI_WAREHOUSE', 'group' => 'delhivery']);
        Setting::updateOrCreate(['key' => 'delhivery_pkg_upto_500_length'], ['value' => '12', 'group' => 'delhivery', 'type' => 'number']);
        Setting::updateOrCreate(['key' => 'delhivery_pkg_upto_500_width'], ['value' => '10', 'group' => 'delhivery', 'type' => 'number']);
        Setting::updateOrCreate(['key' => 'delhivery_pkg_upto_500_height'], ['value' => '5', 'group' => 'delhivery', 'type' => 'number']);
        Setting::updateOrCreate(['key' => 'delhivery_pkg_above_500_length'], ['value' => '20', 'group' => 'delhivery', 'type' => 'number']);
        Setting::updateOrCreate(['key' => 'delhivery_pkg_above_500_width'], ['value' => '15', 'group' => 'delhivery', 'type' => 'number']);
        Setting::updateOrCreate(['key' => 'delhivery_pkg_above_500_height'], ['value' => '10', 'group' => 'delhivery', 'type' => 'number']);

        if ($webhook) {
            Setting::updateOrCreate(['key' => 'delhivery_webhook_enabled'], ['value' => '1', 'group' => 'delhivery']);
            Setting::updateOrCreate(['key' => 'delhivery_webhook_secret'], ['value' => Crypt::encryptString($secret), 'group' => 'delhivery']);
        }
    }

    protected function createOrder(array $overrides = []): Order
    {
        $user = User::factory()->create();

        return Order::create(array_merge([
            'order_number' => 'VAN-WH-'.Str::upper(Str::random(8)),
            'user_id' => $user->id,
            'billing_name' => $user->name,
            'billing_mobile' => '9876543210',
            'billing_address_line1' => '42 MG Road',
            'billing_city' => 'Bengaluru',
            'billing_state' => 'Karnataka',
            'billing_pincode' => '560038',
            'billing_country' => 'India',
            'shipping_name' => $user->name,
            'shipping_mobile' => '9876543210',
            'shipping_address_line1' => '42 MG Road',
            'shipping_city' => 'Bengaluru',
            'shipping_state' => 'Karnataka',
            'shipping_pincode' => '560038',
            'shipping_country' => 'India',
            'subtotal' => 1000,
            'tax_amount' => 0,
            'grand_total' => 1000,
            'amount_paid' => 1000,
            'amount_due' => 0,
            'payment_method' => 'razorpay',
            'payment_status' => 'paid',
            'order_status' => 'confirmed',
        ], $overrides));
    }

    protected function createShipment(Order $order, array $overrides = []): Shipment
    {
        return $order->shipments()->create(array_merge([
            'status' => 'pending',
            'shipping_method' => 'standard',
            'courier' => 'Delhivery',
            'courier_service' => 'Surface',
            'delhivery_ref_id' => $order->order_number,
            'delhivery_pushed_at' => now(),
        ], $overrides));
    }
}
