<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Restore ShipMojo columns alongside Delhivery columns (non-destructive)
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

        // Restore ShipMojo settings (Delhivery settings preserved in DB)
        $settings = [
            ['key' => 'shipmojo_enabled',              'value' => '0',   'group' => 'shipmojo', 'label' => 'Enable ShipMojo',                        'type' => 'boolean'],
            ['key' => 'shipmojo_public_key',           'value' => '',    'group' => 'shipmojo', 'label' => 'ShipMojo Public Key',                    'type' => 'text'],
            ['key' => 'shipmojo_private_key',          'value' => '',    'group' => 'shipmojo', 'label' => 'ShipMojo Private Key',                   'type' => 'password'],
            ['key' => 'shipmojo_warehouse_id',         'value' => '',    'group' => 'shipmojo', 'label' => 'Default Warehouse ID',                   'type' => 'text'],
            ['key' => 'shipmojo_warehouse_pincode',    'value' => '',    'group' => 'shipmojo', 'label' => 'Warehouse Pincode (for rates)',          'type' => 'text'],
            ['key' => 'shipmojo_auto_push',            'value' => '0',   'group' => 'shipmojo', 'label' => 'Auto-Push Orders to ShipMojo',           'type' => 'boolean'],
            ['key' => 'shipmojo_auto_assign',          'value' => '1',   'group' => 'shipmojo', 'label' => 'Auto-Assign Courier After Push',         'type' => 'boolean'],
            ['key' => 'shipmojo_webhook_enabled',      'value' => '0',   'group' => 'shipmojo', 'label' => 'Enable ShipMojo Webhook Sync',           'type' => 'boolean'],
            ['key' => 'shipmojo_webhook_secret',       'value' => '',    'group' => 'shipmojo', 'label' => 'ShipMojo Webhook Secret (Optional)',     'type' => 'password'],
            ['key' => 'shipmojo_default_weight_grams', 'value' => '500', 'group' => 'shipmojo', 'label' => 'Default Weight (grams)',                 'type' => 'number'],
            ['key' => 'shipmojo_pkg_upto_500_length',  'value' => (string) (DB::table('settings')->where('key', 'delhivery_pkg_upto_500_length')->value('value') ?: '12'),  'group' => 'shipmojo', 'label' => 'Package Up to 500gm - Length (cm)',  'type' => 'number'],
            ['key' => 'shipmojo_pkg_upto_500_width',   'value' => (string) (DB::table('settings')->where('key', 'delhivery_pkg_upto_500_width')->value('value') ?: '10'),   'group' => 'shipmojo', 'label' => 'Package Up to 500gm - Width (cm)',   'type' => 'number'],
            ['key' => 'shipmojo_pkg_upto_500_height',  'value' => (string) (DB::table('settings')->where('key', 'delhivery_pkg_upto_500_height')->value('value') ?: '5'),   'group' => 'shipmojo', 'label' => 'Package Up to 500gm - Height (cm)',  'type' => 'number'],
            ['key' => 'shipmojo_pkg_above_500_length', 'value' => (string) (DB::table('settings')->where('key', 'delhivery_pkg_above_500_length')->value('value') ?: '20'), 'group' => 'shipmojo', 'label' => 'Package Above 500gm - Length (cm)',  'type' => 'number'],
            ['key' => 'shipmojo_pkg_above_500_width',  'value' => (string) (DB::table('settings')->where('key', 'delhivery_pkg_above_500_width')->value('value') ?: '15'),  'group' => 'shipmojo', 'label' => 'Package Above 500gm - Width (cm)',   'type' => 'number'],
            ['key' => 'shipmojo_pkg_above_500_height', 'value' => (string) (DB::table('settings')->where('key', 'delhivery_pkg_above_500_height')->value('value') ?: '10'), 'group' => 'shipmojo', 'label' => 'Package Above 500gm - Height (cm)',  'type' => 'number'],
            ['key' => 'fast_checkout_sync_to_shipmojo','value' => '1',   'group' => 'fast_checkout', 'label' => 'Auto-Dispatch Paid/Confirmed Orders to ShipMojo', 'type' => 'boolean'],
        ];

        foreach ($settings as $setting) {
            DB::table('settings')->insertOrIgnore($setting);
        }

        // Pause Delhivery flags so nothing triggers accidentally
        DB::table('settings')
            ->whereIn('key', ['delhivery_enabled', 'delhivery_auto_push'])
            ->update(['value' => '0']);
    }

    public function down(): void
    {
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

        DB::table('settings')->where('group', 'shipmojo')->delete();
    }
};
