<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('before_after_items')) {
            Schema::create('before_after_items', function (Blueprint $table) {
                $table->id();
                $table->string('category', 32)->default('skin_care'); // skin_care | hair_care
                $table->string('title', 150)->nullable();
                $table->string('before_image');
                $table->string('after_image');
                $table->string('product_image');
                $table->string('product_url', 500);
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('before_after_items');
    }
};
