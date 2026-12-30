<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('problems')) {
            Schema::create('problems', function (Blueprint $table) {
                $table->id();
                $table->string('name', 150);
                $table->string('subtitle', 150)->nullable();
                $table->string('slug', 170)->unique();
                $table->string('image')->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('problem_product')) {
            Schema::create('problem_product', function (Blueprint $table) {
                $table->foreignId('problem_id')->constrained('problems')->cascadeOnDelete();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->primary(['problem_id', 'product_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('problem_product');
        Schema::dropIfExists('problems');
    }
};
