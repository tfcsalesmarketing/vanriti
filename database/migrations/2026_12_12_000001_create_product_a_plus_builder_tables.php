<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('product_contents')) {
            Schema::create('product_contents', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_id')->unique()->constrained('products')->cascadeOnDelete();
                $table->string('layout_mode', 32)->default('below_details'); // below_details | full_custom
                $table->json('draft_json')->nullable();
                $table->json('published_json')->nullable();
                $table->string('status', 20)->default('draft'); // draft | published
                $table->timestamp('published_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('product_content_versions')) {
            Schema::create('product_content_versions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
                $table->json('content_json');
                $table->unsignedInteger('version_number');
                $table->string('status', 20)->default('published');
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamp('created_at')->nullable();

                $table->index(['product_id', 'version_number']);
            });
        }

        if (! Schema::hasTable('content_templates')) {
            Schema::create('content_templates', function (Blueprint $table) {
                $table->id();
                $table->string('name', 150);
                $table->string('description', 500)->nullable();
                $table->string('type', 20)->default('page'); // page | section
                $table->json('content_json');
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('content_templates');
        Schema::dropIfExists('product_content_versions');
        Schema::dropIfExists('product_contents');
    }
};
