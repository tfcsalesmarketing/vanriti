<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('game_rewards', function (Blueprint $table) {
            if (!Schema::hasColumn('game_rewards', 'color')) {
                $table->string('color', 120)->nullable()->after('image');
            }
        });
    }

    public function down(): void
    {
        Schema::table('game_rewards', function (Blueprint $table) {
            if (Schema::hasColumn('game_rewards', 'color')) {
                $table->dropColumn('color');
            }
        });
    }
};
