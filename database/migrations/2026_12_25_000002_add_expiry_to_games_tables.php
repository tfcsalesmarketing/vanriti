<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('game_rewards', function (Blueprint $table) {
            if (!Schema::hasColumn('game_rewards', 'valid_days')) {
                $table->unsignedInteger('valid_days')->nullable()->after('weight');
            }
        });

        Schema::table('game_plays', function (Blueprint $table) {
            if (!Schema::hasColumn('game_plays', 'expires_at')) {
                $table->timestamp('expires_at')->nullable()->after('played_at');
            }
        });
    }

    public function down(): void
    {
        Schema::table('game_rewards', function (Blueprint $table) {
            if (Schema::hasColumn('game_rewards', 'valid_days')) {
                $table->dropColumn('valid_days');
            }
        });

        Schema::table('game_plays', function (Blueprint $table) {
            if (Schema::hasColumn('game_plays', 'expires_at')) {
                $table->dropColumn('expires_at');
            }
        });
    }
};
