<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            if (! Schema::hasColumn('shipments', 'delhivery_ref_id')) {
                $table->string('delhivery_ref_id')->nullable()->after('awb_number');
            }
            if (! Schema::hasColumn('shipments', 'delhivery_pickup_id')) {
                $table->string('delhivery_pickup_id')->nullable()->after('delhivery_ref_id');
            }
            if (! Schema::hasColumn('shipments', 'delhivery_pushed_at')) {
                $table->timestamp('delhivery_pushed_at')->nullable()->after('courier_service');
            }
            if (! Schema::hasColumn('shipments', 'delhivery_pickup_scheduled_at')) {
                $table->timestamp('delhivery_pickup_scheduled_at')->nullable()->after('delhivery_pushed_at');
            }
        });

        $colsToDrop = array_values(array_filter([
            Schema::hasColumn('shipments', 'shipmojo_order_id') ? 'shipmojo_order_id' : null,
            Schema::hasColumn('shipments', 'shipmojo_reference_id') ? 'shipmojo_reference_id' : null,
            Schema::hasColumn('shipments', 'shipmojo_pushed_at') ? 'shipmojo_pushed_at' : null,
        ]));

        if ($colsToDrop !== []) {
            Schema::table('shipments', function (Blueprint $table) use ($colsToDrop) {
                $table->dropColumn($colsToDrop);
            });
        }

        // Remove legacy ShipMojo settings
        DB::table('settings')
            ->where('group', 'shipmojo')
            ->orWhere('key', 'like', 'shipmojo_%')
            ->delete();

        // Seed Delhivery One settings
        $settings = [
            ['key' => 'delhivery_enabled',              'value' => '0',          'group' => 'delhivery', 'label' => 'Enable Delhivery One',                          'type' => 'boolean'],
            ['key' => 'delhivery_environment',          'value' => 'production', 'group' => 'delhivery', 'label' => 'API Environment',                               'type' => 'select'],
            ['key' => 'delhivery_api_token',            'value' => '',           'group' => 'delhivery', 'label' => 'Delhivery One API Token',                       'type' => 'password'],
            ['key' => 'delhivery_client_name',          'value' => '',           'group' => 'delhivery', 'label' => 'Client / Account Name',                         'type' => 'text'],
            ['key' => 'delhivery_pickup_location',      'value' => '',           'group' => 'delhivery', 'label' => 'Pickup Warehouse Name (Exact Match)',           'type' => 'text'],
            ['key' => 'delhivery_warehouse_pincode',    'value' => '',           'group' => 'delhivery', 'label' => 'Warehouse Pincode',                             'type' => 'text'],
            ['key' => 'delhivery_warehouse_address',    'value' => '',           'group' => 'delhivery', 'label' => 'Warehouse / Return Address',                    'type' => 'text'],
            ['key' => 'delhivery_warehouse_city',       'value' => '',           'group' => 'delhivery', 'label' => 'Warehouse City',                                'type' => 'text'],
            ['key' => 'delhivery_warehouse_state',      'value' => '',           'group' => 'delhivery', 'label' => 'Warehouse State',                               'type' => 'text'],
            ['key' => 'delhivery_warehouse_phone',      'value' => '',           'group' => 'delhivery', 'label' => 'Warehouse Contact Phone',                       'type' => 'text'],
            ['key' => 'delhivery_shipping_mode',        'value' => 'Surface',    'group' => 'delhivery', 'label' => 'Default Shipping Mode',                         'type' => 'select'],
            ['key' => 'delhivery_auto_push',            'value' => '0',          'group' => 'delhivery', 'label' => 'Auto-Manifest Orders to Delhivery One',         'type' => 'boolean'],
            ['key' => 'delhivery_webhook_enabled',      'value' => '0',          'group' => 'delhivery', 'label' => 'Enable Delhivery Push Webhook Sync',            'type' => 'boolean'],
            ['key' => 'delhivery_webhook_secret',       'value' => '',           'group' => 'delhivery', 'label' => 'Delhivery Webhook Token / Secret',              'type' => 'password'],
            ['key' => 'delhivery_default_weight_grams', 'value' => '500',        'group' => 'delhivery', 'label' => 'Default Weight (grams)',                        'type' => 'number'],
            ['key' => 'delhivery_default_length',       'value' => '20',         'group' => 'delhivery', 'label' => 'Default Box Length (cm)',                       'type' => 'number'],
            ['key' => 'delhivery_default_width',        'value' => '15',         'group' => 'delhivery', 'label' => 'Default Box Width (cm)',                        'type' => 'number'],
            ['key' => 'delhivery_default_height',       'value' => '10',         'group' => 'delhivery', 'label' => 'Default Box Height (cm)',                       'type' => 'number'],
        ];

        foreach ($settings as $setting) {
            DB::table('settings')->insertOrIgnore($setting);
        }

        // Update permission descriptions if present
        if (Schema::hasTable('permissions')) {
            DB::table('permissions')
                ->where('slug', 'manage-shipments')
                ->update(['description' => 'Create shipments, generate labels, and manifest orders in Delhivery One.']);

            DB::table('permissions')
                ->where('slug', 'manage-settings')
                ->update(['description' => 'Configure store preferences, Razorpay, WhatsApp Meta API, and Delhivery One.']);
        }
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            if (! Schema::hasColumn('shipments', 'shipmojo_order_id')) {
                $table->string('shipmojo_order_id')->nullable()->after('awb_number');
            }
            if (! Schema::hasColumn('shipments', 'shipmojo_reference_id')) {
                $table->string('shipmojo_reference_id')->nullable()->after('shipmojo_order_id');
            }
            if (! Schema::hasColumn('shipments', 'shipmojo_pushed_at')) {
                $table->timestamp('shipmojo_pushed_at')->nullable()->after('courier_service');
            }
        });

        $colsToDrop = array_values(array_filter([
            Schema::hasColumn('shipments', 'delhivery_ref_id') ? 'delhivery_ref_id' : null,
            Schema::hasColumn('shipments', 'delhivery_pickup_id') ? 'delhivery_pickup_id' : null,
            Schema::hasColumn('shipments', 'delhivery_pushed_at') ? 'delhivery_pushed_at' : null,
            Schema::hasColumn('shipments', 'delhivery_pickup_scheduled_at') ? 'delhivery_pickup_scheduled_at' : null,
        ]));

        if ($colsToDrop !== []) {
            Schema::table('shipments', function (Blueprint $table) use ($colsToDrop) {
                $table->dropColumn($colsToDrop);
            });
        }

        DB::table('settings')->where('group', 'delhivery')->delete();
    }
};
