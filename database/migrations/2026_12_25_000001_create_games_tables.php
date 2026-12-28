<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('game_rewards')) {
            Schema::create('game_rewards', function (Blueprint $table) {
                $table->id();
                $table->string('game_type', 40); // mystery_box | memory_match | quiz | spin_wheel | scratch_card
                $table->string('title', 150);
                $table->string('subtitle', 255)->nullable();
                $table->string('reward_type', 30)->default('coupon'); // coupon | free_product
                $table->string('coupon_code', 80);
                $table->string('image')->nullable();
                $table->unsignedInteger('weight')->default(10);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['game_type', 'is_active']);
            });
        }

        if (! Schema::hasTable('game_plays')) {
            Schema::create('game_plays', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('phone', 30)->nullable()->index();
                $table->string('game_type', 40);
                $table->foreignId('game_reward_id')->nullable()->constrained('game_rewards')->nullOnDelete();
                $table->string('reward_title', 150);
                $table->string('coupon_code', 80);
                $table->string('ip_address', 64)->nullable();
                $table->string('user_agent', 255)->nullable();
                $table->timestamp('played_at');
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('game_plays');
        Schema::dropIfExists('game_rewards');
    }
};
