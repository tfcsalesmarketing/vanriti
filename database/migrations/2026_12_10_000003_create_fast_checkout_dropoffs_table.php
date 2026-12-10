<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('fast_checkout_dropoffs')) {
            return;
        }

        Schema::create('fast_checkout_dropoffs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();

            $table->string('fastrr_order_id', 120)->nullable()->index();
            $table->string('fastrr_cart_id', 120)->nullable()->index();

            $table->string('event_type', 60)->default('abandoned');
            $table->string('status', 60)->default('ABANDONED');
            $table->string('checkout_stage', 80)->nullable();
            $table->string('dropoff_reason', 255)->nullable()->index();

            $table->string('customer_name', 120)->nullable();
            $table->string('customer_phone', 25)->nullable()->index();
            $table->string('customer_email', 150)->nullable();

            $table->decimal('cart_total', 12, 2)->default(0);
            $table->unsignedInteger('items_count')->default(0);
            $table->json('items')->nullable();
            $table->text('checkout_url')->nullable();
            $table->string('source', 40)->default('webhook');

            $table->boolean('is_recovered')->default(false)->index();
            $table->timestamp('recovered_at')->nullable();
            $table->timestamp('whatsapp_recovery_sent_at')->nullable();

            $table->json('raw_payload')->nullable();
            $table->timestamp('dropped_at')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fast_checkout_dropoffs');
    }
};
