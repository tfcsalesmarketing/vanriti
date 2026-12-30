<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('order_streaks')) {
            Schema::create('order_streaks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->unsignedInteger('cycle_number')->default(1);
                $table->unsignedInteger('target_count')->default(7);
                $table->unsignedInteger('completed_count')->default(0);
                $table->decimal('reward_amount', 10, 2)->default(499.00);
                $table->string('reward_code', 100)->nullable();
                $table->string('status', 25)->default('in_progress')->index(); // in_progress|reward_unlocked|awaiting_code
                $table->timestamp('unlocked_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->timestamps();
                $table->index(['user_id', 'status']);
            });
        }

        if (! Schema::hasTable('order_streak_events')) {
            Schema::create('order_streak_events', function (Blueprint $table) {
                $table->id();
                $table->foreignId('order_streak_id')->constrained('order_streaks')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('order_id')->unique()->constrained('orders')->cascadeOnDelete();
                $table->string('event_type', 20)->default('stamp'); // stamp|reversal
                $table->decimal('order_amount', 10, 2)->default(0);
                $table->string('note', 255)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('order_streak_codes')) {
            Schema::create('order_streak_codes', function (Blueprint $table) {
                $table->id();
                $table->string('code', 100)->unique();
                $table->decimal('reward_amount', 10, 2)->default(499.00);
                $table->string('status', 20)->default('available')->index(); // available|assigned
                $table->foreignId('assigned_user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('order_streak_id')->nullable()->constrained('order_streaks')->nullOnDelete();
                $table->timestamp('assigned_at')->nullable();
                $table->string('notes', 255)->nullable();
                $table->timestamps();
            });
        }

        // Default streak settings (only insert if missing)
        if (Schema::hasTable('settings')) {
            $defaults = [
                'streak_enabled' => '1',
                'streak_target' => '7',
                'streak_reward_amount' => '499',
                'streak_min_order_value' => '299',
                'streak_expiry_days' => '30',
            ];
            $now = now();
            foreach ($defaults as $key => $val) {
                if (! DB::table('settings')->where('key', $key)->exists()) {
                    DB::table('settings')->insert([
                        'key' => $key,
                        'value' => $val,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('order_streak_codes');
        Schema::dropIfExists('order_streak_events');
        Schema::dropIfExists('order_streaks');
    }
};
