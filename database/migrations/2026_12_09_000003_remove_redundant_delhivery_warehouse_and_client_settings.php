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

        DB::table('settings')->whereIn('key', [
            'delhivery_client_name',
            'delhivery_warehouse_pincode',
            'delhivery_warehouse_address',
            'delhivery_warehouse_city',
            'delhivery_warehouse_state',
            'delhivery_warehouse_phone',
        ])->delete();
    }

    public function down(): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        $rows = [
            ['key' => 'delhivery_client_name',       'value' => '', 'group' => 'delhivery', 'label' => 'Client / Account Name',      'type' => 'text'],
            ['key' => 'delhivery_warehouse_pincode', 'value' => '', 'group' => 'delhivery', 'label' => 'Warehouse Pincode',          'type' => 'text'],
            ['key' => 'delhivery_warehouse_address', 'value' => '', 'group' => 'delhivery', 'label' => 'Warehouse / Return Address', 'type' => 'text'],
            ['key' => 'delhivery_warehouse_city',    'value' => '', 'group' => 'delhivery', 'label' => 'Warehouse City',             'type' => 'text'],
            ['key' => 'delhivery_warehouse_state',   'value' => '', 'group' => 'delhivery', 'label' => 'Warehouse State',            'type' => 'text'],
            ['key' => 'delhivery_warehouse_phone',   'value' => '', 'group' => 'delhivery', 'label' => 'Warehouse Contact Phone',    'type' => 'text'],
        ];

        $now = now();
        foreach ($rows as $row) {
            DB::table('settings')->insertOrIgnore([
                ...$row,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }
};
