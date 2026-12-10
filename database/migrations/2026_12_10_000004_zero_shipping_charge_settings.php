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

        foreach ([
            'shipping_charge' => '0',
            'free_shipping_threshold' => '0',
            'whatsapp_shipping_charge' => '0',
            'whatsapp_free_shipping_threshold' => '0',
        ] as $key => $value) {
            DB::table('settings')->where('key', $key)->update(['value' => $value]);
        }
    }

    public function down(): void
    {
        // Intentional configuration update
    }
};
