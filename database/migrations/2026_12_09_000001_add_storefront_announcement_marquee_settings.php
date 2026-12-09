<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $defaultItems = json_encode([
            [
                'badge' => '',
                'text' => 'Free shipping above {free_shipping_threshold}',
                'url' => '',
                'active' => true,
            ],
            [
                'badge' => 'WELCOME10',
                'text' => 'for 10% off your first order',
                'url' => '',
                'active' => true,
            ],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        $settings = [
            [
                'key' => 'announce_bar_enabled',
                'value' => '1',
                'group' => 'storefront',
                'label' => 'Enable Header Announcement Bar',
                'type' => 'boolean',
            ],
            [
                'key' => 'announce_marquee_enabled',
                'value' => '1',
                'group' => 'storefront',
                'label' => 'Enable Scrolling Marquee',
                'type' => 'boolean',
            ],
            [
                'key' => 'announce_marquee_speed',
                'value' => '28',
                'group' => 'storefront',
                'label' => 'Marquee Scroll Duration (seconds)',
                'type' => 'number',
            ],
            [
                'key' => 'announce_marquee_pause_on_hover',
                'value' => '1',
                'group' => 'storefront',
                'label' => 'Pause Marquee on Hover',
                'type' => 'boolean',
            ],
            [
                'key' => 'announce_bar_items',
                'value' => $defaultItems,
                'group' => 'storefront',
                'label' => 'Announcement Marquee Tags (JSON)',
                'type' => 'textarea',
            ],
        ];

        foreach ($settings as $setting) {
            DB::table('settings')->insertOrIgnore($setting);
        }
    }

    public function down(): void
    {
        DB::table('settings')
            ->where('group', 'storefront')
            ->whereIn('key', [
                'announce_bar_enabled',
                'announce_marquee_enabled',
                'announce_marquee_speed',
                'announce_marquee_pause_on_hover',
                'announce_bar_items',
            ])
            ->delete();
    }
};
