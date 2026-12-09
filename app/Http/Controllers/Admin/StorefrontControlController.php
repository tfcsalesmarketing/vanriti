<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class StorefrontControlController extends Controller
{
    public function index(): View
    {
        $announceEnabled = (bool) setting('announce_bar_enabled', true);
        $marqueeEnabled = (bool) setting('announce_marquee_enabled', true);
        $marqueeSpeed = max(8, min(90, (int) setting('announce_marquee_speed', 28)));
        $pauseOnHover = (bool) setting('announce_marquee_pause_on_hover', true);
        $items = header_announcement_raw_items();

        return view('admin.storefront-control.index', compact(
            'announceEnabled',
            'marqueeEnabled',
            'marqueeSpeed',
            'pauseOnHover',
            'items'
        ));
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'announce_marquee_speed' => 'required|integer|min:8|max:90',
            'tags' => 'nullable|array|max:30',
            'tags.*.badge' => 'nullable|string|max:40',
            'tags.*.text' => 'nullable|string|max:180',
            'tags.*.url' => 'nullable|string|max:255',
        ]);

        $rawTags = $request->input('tags', []);
        $normalized = [];

        if (is_array($rawTags)) {
            foreach ($rawTags as $row) {
                if (! is_array($row)) {
                    continue;
                }

                $badge = trim((string) ($row['badge'] ?? ''));
                $text = trim((string) ($row['text'] ?? ''));
                $url = trim((string) ($row['url'] ?? ''));
                $active = filter_var($row['active'] ?? false, FILTER_VALIDATE_BOOLEAN);

                if ($badge === '' && $text === '') {
                    continue;
                }

                if ($url !== '' && ! preg_match('#^(https?://|/)#i', $url)) {
                    $url = '';
                }

                $normalized[] = [
                    'badge' => $badge,
                    'text' => $text,
                    'url' => $url,
                    'active' => $active,
                ];
            }
        }

        $pairs = [
            'announce_bar_enabled' => [
                'value' => $request->boolean('announce_bar_enabled') ? '1' : '0',
                'label' => 'Enable Header Announcement Bar',
                'type' => 'boolean',
            ],
            'announce_marquee_enabled' => [
                'value' => $request->boolean('announce_marquee_enabled') ? '1' : '0',
                'label' => 'Enable Scrolling Marquee',
                'type' => 'boolean',
            ],
            'announce_marquee_speed' => [
                'value' => (string) ((int) $validated['announce_marquee_speed']),
                'label' => 'Marquee Scroll Duration (seconds)',
                'type' => 'number',
            ],
            'announce_marquee_pause_on_hover' => [
                'value' => $request->boolean('announce_marquee_pause_on_hover') ? '1' : '0',
                'label' => 'Pause Marquee on Hover',
                'type' => 'boolean',
            ],
            'announce_bar_items' => [
                'value' => json_encode($normalized, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '[]',
                'label' => 'Announcement Marquee Tags (JSON)',
                'type' => 'textarea',
            ],
        ];

        foreach ($pairs as $key => $meta) {
            Setting::updateOrCreate(
                ['key' => $key],
                [
                    'group' => 'storefront',
                    'value' => $meta['value'],
                    'label' => $meta['label'],
                    'type' => $meta['type'],
                ]
            );
        }

        Cache::forget('settings');

        app(ActivityLogger::class)->log(
            'storefront_control_updated',
            null,
            'Updated storefront header announcement marquee ('.count($normalized).' tag(s)).',
            null,
            ['tags_count' => count($normalized)],
            auth('admin')->user(),
        );

        return redirect()->route('admin.storefront-control.index')
            ->with('success', 'Storefront announcement marquee updated successfully.');
    }
}
