<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('orders') || ! Schema::hasColumn('orders', 'payment_status')) {
            return;
        }

        $driver = DB::getDriverName();

        if (in_array($driver, ['mysql', 'mariadb'], true)) {
            DB::statement(
                "ALTER TABLE orders MODIFY COLUMN payment_status ENUM('pending','processing','partially_paid','paid','failed','cancelled','refunded','partially_refunded') NOT NULL DEFAULT 'pending'"
            );
        } else {
            Schema::table('orders', function (Blueprint $table) {
                $table->string('payment_status', 32)->default('pending')->change();
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('orders') || ! Schema::hasColumn('orders', 'payment_status')) {
            return;
        }

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::table('orders')->where('payment_status', 'partially_paid')->update(['payment_status' => 'pending']);
            DB::statement(
                "ALTER TABLE orders MODIFY COLUMN payment_status ENUM('pending','processing','paid','failed','cancelled','refunded','partially_refunded') NOT NULL DEFAULT 'pending'"
            );
        }
    }
};
