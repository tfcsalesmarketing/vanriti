<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        $now = now();
        $settings = [
            [
                'whatsapp',
                'whatsapp_inbound_email_alerts_enabled',
                '1',
                'Email Alert on Incoming WhatsApp Message',
                'boolean',
            ],
            [
                'whatsapp',
                'whatsapp_inbound_alert_email',
                'tfcsalesmarketing@gmail.com',
                'WhatsApp Alert Notification Email(s) (comma-separated)',
                'text',
            ],
            [
                'whatsapp',
                'whatsapp_inbound_email_cooldown_minutes',
                '2',
                'Email Alert Cooldown per Conversation (minutes, 0 = every message)',
                'number',
            ],
        ];

        foreach ($settings as [$group, $key, $value, $label, $type]) {
            if (! DB::table('settings')->where('key', $key)->exists()) {
                DB::table('settings')->insert([
                    'group' => $group,
                    'key' => $key,
                    'value' => $value,
                    'label' => $label,
                    'type' => $type,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        Cache::forget('settings');
    }

    public function down(): void
    {
        if (Schema::hasTable('settings')) {
            DB::table('settings')
                ->whereIn('key', [
                    'whatsapp_inbound_email_alerts_enabled',
                    'whatsapp_inbound_alert_email',
                    'whatsapp_inbound_email_cooldown_minutes',
                ])
                ->delete();

            Cache::forget('settings');
        }
    }
};
