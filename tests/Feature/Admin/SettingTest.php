<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\Role;
use App\Models\Setting;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingTest extends TestCase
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

    public function test_admin_settings_index_renders_with_tabs(): void
    {
        $admin = $this->superAdmin();

        $response = $this->actingAs($admin, 'admin')
            ->get(route('admin.settings.index'));

        $response->assertOk();
        $response->assertSee('Store Configuration & Integrations');
        $response->assertSee('Store Profile & SEO');
        $response->assertSee('Orders, Shipping & Tax');
        $response->assertSee('Payments & Razorpay');
        $response->assertSee('Fast Checkout');
        $response->assertSee('Delhivery One');
        $response->assertSee('Package Up to 500gm');
        $response->assertSee('Package Above 500gm');
        $response->assertSee('WhatsApp Meta API');
    }

    public function test_admin_settings_update_persists_settings(): void
    {
        $admin = $this->superAdmin();

        $response = $this->actingAs($admin, 'admin')
            ->post(route('admin.settings.update'), [
                'store_name' => 'Vanriti Ayurveda',
                'min_order_amount' => '299',
                'return_window_days' => '7',
                'delhivery_pkg_upto_500_length' => '15',
                'delhivery_pkg_upto_500_width' => '12',
                'delhivery_pkg_upto_500_height' => '6',
                'delhivery_pkg_above_500_length' => '22',
                'delhivery_pkg_above_500_width' => '16',
                'delhivery_pkg_above_500_height' => '11',
            ]);

        $response->assertRedirect(route('admin.settings.index'));
        $this->assertSame('Vanriti Ayurveda', setting('store_name'));
        $this->assertSame('299', setting('min_order_amount'));
        $this->assertSame('7', setting('return_window_days'));
        $this->assertSame('15', setting('delhivery_pkg_upto_500_length'));
        $this->assertSame('12', setting('delhivery_pkg_upto_500_width'));
        $this->assertSame('6', setting('delhivery_pkg_upto_500_height'));
        $this->assertSame('22', setting('delhivery_pkg_above_500_length'));
        $this->assertSame('16', setting('delhivery_pkg_above_500_width'));
        $this->assertSame('11', setting('delhivery_pkg_above_500_height'));
    }
}
