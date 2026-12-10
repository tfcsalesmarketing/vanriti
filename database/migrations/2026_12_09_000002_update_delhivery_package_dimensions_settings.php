<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        // Remove legacy automatic weight & single-box default settings
        DB::table('settings')->whereIn('key', [
            'delhivery_default_weight_grams',
            'delhivery_default_length',
            'delhivery_default_width',
            'delhivery_default_height',
        ])->delete();

        $dimensions = [
            ['key' => 'delhivery_pkg_upto_500_length',  'value' => '', 'group' => 'delhivery', 'label' => 'Package Up to 500gm - Length (cm)',  'type' => 'number'],
            ['key' => 'delhivery_pkg_upto_500_width',   'value' => '', 'group' => 'delhivery', 'label' => 'Package Up to 500gm - Width (cm)',   'type' => 'number'],
            ['key' => 'delhivery_pkg_upto_500_height',  'value' => '', 'group' => 'delhivery', 'label' => 'Package Up to 500gm - Height (cm)',  'type' => 'number'],
            ['key' => 'delhivery_pkg_above_500_length', 'value' => '', 'group' => 'delhivery', 'label' => 'Package Above 500gm - Length (cm)', 'type' => 'number'],
            ['key' => 'delhivery_pkg_above_500_width',  'value' => '', 'group' => 'delhivery', 'label' => 'Package Above 500gm - Width (cm)',  'type' => 'number'],
            ['key' => 'delhivery_pkg_above_500_height', 'value' => '', 'group' => 'delhivery', 'label' => 'Package Above 500gm - Height (cm)', 'type' => 'number'],
        ];

        $now = now();
        foreach ($dimensions as $row) {
            DB::table('settings')->insertOrIgnore([
                ...$row,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        DB::table('settings')->whereIn('key', [
            'delhivery_pkg_upto_500_length',
            'delhivery_pkg_upto_500_width',
            'delhivery_pkg_upto_500_height',
            'delhivery_pkg_above_500_length',
            'delhivery_pkg_above_500_width',
            'delhivery_pkg_above_500_height',
        ])->delete();

        $legacy = [
            ['key' => 'delhivery_default_weight_grams', 'value' => '500', 'group' => 'delhivery', 'label' => 'Default Weight (grams)',  'type' => 'number'],
            ['key' => 'delhivery_default_length',       'value' => '20',  'group' => 'delhivery', 'label' => 'Default Box Length (cm)', 'type' => 'number'],
            ['key' => 'delhivery_default_width',        'value' => '15',  'group' => 'delhivery', 'label' => 'Default Box Width (cm)',  'type' => 'number'],
            ['key' => 'delhivery_default_height',       'value' => '10',  'group' => 'delhivery', 'label' => 'Default Box Height (cm)', 'type' => 'number'],
        ];

        $now = now();
        foreach ($legacy as $row) {
            DB::table('settings')->insertOrIgnore([
                ...$row,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
};
