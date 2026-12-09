<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'fast_checkout_provider')) {
                $table->string('fast_checkout_provider', 40)->nullable()->after('checkout_source');
            }
            if (! Schema::hasColumn('orders', 'fast_checkout_order_id')) {
                $table->string('fast_checkout_order_id', 100)->nullable()->unique()->after('fast_checkout_provider');
            }
            if (! Schema::hasColumn('orders', 'fast_checkout_cart_id')) {
                $table->string('fast_checkout_cart_id', 100)->nullable()->after('fast_checkout_order_id');
            }
        });

        $settings = [
            [
                'key' => 'fast_checkout_enabled',
                'value' => '0',
                'group' => 'fast_checkout',
                'label' => 'Enable Shiprocket Fast Checkout',
                'type' => 'boolean',
            ],
            [
                'key' => 'fast_checkout_environment',
                'value' => 'production',
                'group' => 'fast_checkout',
                'label' => 'API Environment',
                'type' => 'select',
            ],
            [
                'key' => 'fast_checkout_api_key',
                'value' => '',
                'group' => 'fast_checkout',
                'label' => 'Shiprocket Checkout API Key',
                'type' => 'text',
            ],
            [
                'key' => 'fast_checkout_api_secret',
                'value' => '',
                'group' => 'fast_checkout',
                'label' => 'Shiprocket Checkout API Secret',
                'type' => 'password',
            ],
            [
                'key' => 'fast_checkout_webhook_secret',
                'value' => '',
                'group' => 'fast_checkout',
                'label' => 'Webhook Signing Secret (Optional Override)',
                'type' => 'password',
            ],
            [
                'key' => 'fast_checkout_catalog_sync_enabled',
                'value' => '1',
                'group' => 'fast_checkout',
                'label' => 'Auto-Push Product & Collection Catalog Updates',
                'type' => 'boolean',
            ],
            [
                'key' => 'fast_checkout_sync_to_delhivery',
                'value' => '1',
                'group' => 'fast_checkout',
                'label' => 'Auto-Dispatch Paid/Confirmed Orders to Delhivery One',
                'type' => 'boolean',
            ],
        ];

        foreach ($settings as $setting) {
            DB::table('settings')->insertOrIgnore($setting);
        }
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $cols = array_values(array_filter([
                Schema::hasColumn('orders', 'fast_checkout_order_id') ? 'fast_checkout_order_id' : null,
                Schema::hasColumn('orders', 'fast_checkout_provider') ? 'fast_checkout_provider' : null,
                Schema::hasColumn('orders', 'fast_checkout_cart_id') ? 'fast_checkout_cart_id' : null,
            ]));

            if (Schema::hasColumn('orders', 'fast_checkout_order_id')) {
                $table->dropUnique(['fast_checkout_order_id']);
            }

            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });

        DB::table('settings')
            ->where('group', 'fast_checkout')
            ->orWhere('key', 'like', 'fast_checkout_%')
            ->delete();
    }
};
