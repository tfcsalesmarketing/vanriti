<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'coupon_id')) {
            try {
                Schema::table('orders', function (Blueprint $table) {
                    $table->dropForeign(['coupon_id']);
                });
            } catch (\Throwable) {
                // Index/FK may not exist on all engines
            }

            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('coupon_id');
            });
        }

        Schema::dropIfExists('coupon_usages');
        Schema::dropIfExists('coupon_products');
        Schema::dropIfExists('coupon_categories');
        Schema::dropIfExists('coupons');

        if (Schema::hasTable('permissions')) {
            $permIds = DB::table('permissions')
                ->whereIn('slug', ['view-coupons', 'manage-coupons'])
                ->pluck('id');

            if ($permIds->isNotEmpty() && Schema::hasTable('role_permission')) {
                DB::table('role_permission')->whereIn('permission_id', $permIds)->delete();
            }

            DB::table('permissions')->whereIn('slug', ['view-coupons', 'manage-coupons'])->delete();
        }
    }

    public function down(): void
    {
        // Schema intentionally retired in favor of Fastrr Checkout discounts/coupons.
    }
};
