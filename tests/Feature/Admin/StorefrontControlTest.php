<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\Role;
use App\Models\Setting;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StorefrontControlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(SettingsSeeder::class);
    }

    private function superAdmin(): Admin
    {
        $admin = Admin::factory()->create();
        $admin->roles()->attach(Role::where('slug', 'super-admin')->firstOrFail());

        return $admin;
    }

    public function test_storefront_control_page_renders_for_admin(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin, 'admin')
            ->get(route('admin.storefront-control.index'))
            ->assertOk()
            ->assertSee('Storefront Control')
            ->assertSee('Header Marquee Announcement Tags')
            ->assertSee('WELCOME10');
    }

    public function test_header_renders_default_marquee_with_threshold_replacement(): void
    {
        Setting::where('key', 'free_shipping_threshold')->update(['value' => '799']);

        $html = $this->get(route('shop.index'))->assertOk()->getContent();

        $this->assertStringContainsString('vr-announce is-marquee', $html);
        $this->assertStringContainsString('Free shipping above 799', $html);
        $this->assertStringContainsString('WELCOME10', $html);
        $this->assertStringContainsString('for 10% off your first order', $html);
    }

    public function test_admin_can_manage_multiple_marquee_tags_and_static_mode_and_hide_bar(): void
    {
        $admin = $this->superAdmin();

        // 1. Update with multiple tags, one inactive, custom speed & static toggle
        $this->actingAs($admin, 'admin')
            ->post(route('admin.storefront-control.update'), [
                'announce_bar_enabled' => '1',
                'announce_marquee_enabled' => '1',
                'announce_marquee_pause_on_hover' => '1',
                'announce_marquee_speed' => 18,
                'tags' => [
                    [
                        'badge' => 'NEW',
                        'text' => '100% Pure Herbal Formulations',
                        'url' => '/shop',
                        'active' => '1',
                    ],
                    [
                        'badge' => 'FREE SHIPPING',
                        'text' => 'Above ₹{free_shipping_threshold} across India',
                        'url' => '',
                        'active' => '1',
                    ],
                    [
                        'badge' => 'HIDDEN',
                        'text' => 'Should not appear on storefront',
                        'url' => '',
                        'active' => '0',
                    ],
                ],
            ])
            ->assertRedirect(route('admin.storefront-control.index'));

        $html = $this->get(route('shop.index'))->assertOk()->getContent();
        $this->assertStringContainsString('vr-announce is-marquee is-pause-hover', $html);
        $this->assertStringContainsString('--vr-marquee-duration: 18s;', $html);
        $this->assertStringContainsString('100% Pure Herbal Formulations', $html);
        $this->assertStringContainsString('href="/shop"', $html);
        $this->assertStringContainsString('FREE SHIPPING', $html);
        $this->assertStringContainsString('Above ₹499 across India', $html);
        $this->assertStringNotContainsString('Should not appear on storefront', $html);

        // 2. Switch to static bar (marquee disabled)
        $this->actingAs($admin, 'admin')
            ->post(route('admin.storefront-control.update'), [
                'announce_bar_enabled' => '1',
                'announce_marquee_speed' => 24,
                'tags' => [
                    ['badge' => 'OFFER', 'text' => 'Static promo message', 'url' => '', 'active' => '1'],
                ],
            ])
            ->assertRedirect(route('admin.storefront-control.index'));

        $staticHtml = $this->get(route('shop.index'))->assertOk()->getContent();
        $this->assertStringContainsString('vr-announce is-static', $staticHtml);
        $this->assertStringContainsString('Static promo message', $staticHtml);

        // 3. Disable announcement bar completely
        $this->actingAs($admin, 'admin')
            ->post(route('admin.storefront-control.update'), [
                'announce_marquee_speed' => 24,
                'tags' => [
                    ['badge' => 'OFFER', 'text' => 'Should be hidden bar', 'url' => '', 'active' => '1'],
                ],
            ])
            ->assertRedirect(route('admin.storefront-control.index'));

        $hiddenHtml = $this->get(route('shop.index'))->assertOk()->getContent();
        $this->assertStringNotContainsString('Should be hidden bar', $hiddenHtml);
    }

    public function test_saving_general_store_settings_does_not_overwrite_storefront_marquee_settings(): void
    {
        $admin = $this->superAdmin();

        $this->actingAs($admin, 'admin')
            ->post(route('admin.storefront-control.update'), [
                'announce_bar_enabled' => '1',
                'announce_marquee_enabled' => '1',
                'announce_marquee_speed' => 22,
                'tags' => [
                    ['badge' => 'VIP20', 'text' => 'Flat 20% off orders', 'url' => '/shop', 'active' => '1'],
                ],
            ])
            ->assertRedirect(route('admin.storefront-control.index'));

        // Save regular Store Settings afterwards
        $this->actingAs($admin, 'admin')
            ->post(route('admin.settings.update'), [
                'store_name' => 'VANRITI',
                'min_order_amount' => '1',
            ])
            ->assertRedirect(route('admin.settings.index'));

        $this->assertSame('1', setting('announce_bar_enabled'));
        $this->assertSame('22', setting('announce_marquee_speed'));
        $html = $this->get(route('shop.index'))->assertOk()->getContent();
        $this->assertStringContainsString('Flat 20% off orders', $html);
    }
}
