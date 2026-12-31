<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('shipments')) {
            Schema::table('shipments', function (Blueprint $table) {
                if (! Schema::hasColumn('shipments', 'ekart_tracking_id')) {
                    $table->string('ekart_tracking_id', 100)->nullable()->index()->after('notes');
                }
                if (! Schema::hasColumn('shipments', 'ekart_vendor')) {
                    $table->string('ekart_vendor', 100)->nullable()->after('ekart_tracking_id');
                }
                if (! Schema::hasColumn('shipments', 'ekart_order_ref')) {
                    $table->string('ekart_order_ref', 100)->nullable()->after('ekart_vendor');
                }
                if (! Schema::hasColumn('shipments', 'ekart_pushed_at')) {
                    $table->timestamp('ekart_pushed_at')->nullable()->after('ekart_order_ref');
                }
            });

            // Remove legacy Delhivery & ShipMojo columns
            $legacyCols = [
                'shipmojo_order_id',
                'shipmojo_reference_id',
                'shipmojo_pushed_at',
                'delhivery_ref_id',
                'delhivery_pickup_id',
                'delhivery_pushed_at',
                'delhivery_pickup_scheduled_at',
            ];

            $toDrop = array_values(array_filter(
                $legacyCols,
                fn (string $col) => Schema::hasColumn('shipments', $col)
            ));

            if ($toDrop !== []) {
                Schema::table('shipments', function (Blueprint $table) use ($toDrop) {
                    $table->dropColumn($toDrop);
                });
            }
        }

        if (Schema::hasTable('settings')) {
            // Remove legacy ShipMojo & Delhivery settings
            DB::table('settings')
                ->whereIn('group', ['shipmojo', 'delhivery'])
                ->orWhereIn('key', [
                    'fast_checkout_sync_to_shipmojo',
                    'fast_checkout_sync_to_delhivery',
                ])
                ->orWhere('key', 'like', 'shipmojo_%')
                ->orWhere('key', 'like', 'delhivery_%')
                ->delete();

            // Seed Ekart Elite Logistics settings
            $now = now();
            $settings = [
                ['ekart', 'ekart_enabled', '0', 'Enable Ekart Logistics', 'boolean'],
                ['ekart', 'ekart_base_url', 'https://app.elite.ekartlogistics.in', 'Ekart API Base URL', 'text'],
                ['ekart', 'ekart_client_id', '', 'Ekart Client ID', 'text'],
                ['ekart', 'ekart_username', '', 'Ekart API Username', 'text'],
                ['ekart', 'ekart_password', '', 'Ekart API Password', 'password'],
                ['ekart', 'ekart_pickup_alias', '', 'Pickup Location Alias (from Ekart)', 'text'],
                ['ekart', 'ekart_return_alias', '', 'Return/RTO Location Alias (optional)', 'text'],
                ['ekart', 'ekart_service_mode', 'SURFACE', 'Default Shipping Service', 'select'],
                ['ekart', 'ekart_seller_name', '', 'Seller / Brand Name', 'text'],
                ['ekart', 'ekart_seller_gstin', '', 'Seller GSTIN (optional)', 'text'],
                ['ekart', 'ekart_seller_address', '', 'Seller Full Address', 'textarea'],
                ['ekart', 'ekart_hsn_code', '3304', 'Default HSN Code', 'text'],
                ['ekart', 'ekart_category_of_goods', 'Ayurvedic Skincare & Haircare', 'Category of Goods', 'text'],
                ['ekart', 'ekart_auto_push', '0', 'Auto-Push Orders to Ekart', 'boolean'],
                ['ekart', 'ekart_webhook_enabled', '0', 'Enable Ekart Webhook Sync', 'boolean'],
                ['ekart', 'ekart_webhook_secret', '', 'Ekart Webhook Secret / Token', 'password'],
                ['ekart', 'ekart_default_weight_grams', '500', 'Fallback Weight (grams)', 'number'],
                ['ekart', 'ekart_pkg_upto_500_length', '12', 'Package Up to 500gm - Length (cm)', 'number'],
                ['ekart', 'ekart_pkg_upto_500_width', '10', 'Package Up to 500gm - Width (cm)', 'number'],
                ['ekart', 'ekart_pkg_upto_500_height', '5', 'Package Up to 500gm - Height (cm)', 'number'],
                ['ekart', 'ekart_pkg_above_500_length', '20', 'Package Above 500gm - Length (cm)', 'number'],
                ['ekart', 'ekart_pkg_above_500_width', '15', 'Package Above 500gm - Width (cm)', 'number'],
                ['ekart', 'ekart_pkg_above_500_height', '10', 'Package Above 500gm - Height (cm)', 'number'],
                ['fast_checkout', 'fast_checkout_sync_to_ekart', '1', 'Auto-Dispatch Paid/Confirmed Orders to Ekart', 'boolean'],
            ];

            foreach ($settings as [$group, $key, $value, $label, $type]) {
                if (! DB::table('settings')->where('key', $key)->exists()) {
                    DB::table('settings')->insert([
                        'group' => $group,
                        'key' => $key,
                        'value' => $value,
                        'label' => $label,
                        'type' => $type,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('shipments')) {
            $drop = array_values(array_filter(
                ['ekart_tracking_id', 'ekart_vendor', 'ekart_order_ref', 'ekart_pushed_at'],
                fn (string $col) => Schema::hasColumn('shipments', $col)
            ));

            if ($drop !== []) {
                Schema::table('shipments', function (Blueprint $table) use ($drop) {
                    $table->dropColumn($drop);
                });
            }
        }

        if (Schema::hasTable('settings')) {
            DB::table('settings')
                ->where('group', 'ekart')
                ->orWhere('key', 'fast_checkout_sync_to_ekart')
                ->delete();
        }
    }
};
