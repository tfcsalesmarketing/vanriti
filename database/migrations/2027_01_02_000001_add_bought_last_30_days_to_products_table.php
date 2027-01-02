<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('products') && ! Schema::hasColumn('products', 'bought_last_30_days')) {
            Schema::table('products', function (Blueprint $table) {
                $table->unsignedInteger('bought_last_30_days')->default(0)->after('total_sold');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('products') && Schema::hasColumn('products', 'bought_last_30_days')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropColumn('bought_last_30_days');
            });
        }
    }
};
