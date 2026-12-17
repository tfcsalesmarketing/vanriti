<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('ingredients') && ! Schema::hasColumn('ingredients', 'scientific_name')) {
            Schema::table('ingredients', function (Blueprint $table) {
                $table->string('scientific_name', 150)->nullable()->after('name');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('ingredients') && Schema::hasColumn('ingredients', 'scientific_name')) {
            Schema::table('ingredients', function (Blueprint $table) {
                $table->dropColumn('scientific_name');
            });
        }
    }
};
