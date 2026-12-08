<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\CreatesFulfilmentData;
use Tests\TestCase;

class DelhiveryPingTest extends TestCase
{
    use CreatesFulfilmentData, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    private function actingAdminWithSettings(): Admin
    {
        $role = \App\Models\Role::firstOrCreate(['slug' => 'settings-admin'], ['name' => 'Settings Admin']);
        $permission = \App\Models\Permission::where('slug', 'manage-settings')->firstOrFail();
        $role->permissions()->syncWithoutDetaching([$permission->id]);

        $admin = Admin::factory()->create();
        $admin->roles()->attach($role);
        $this->actingAs($admin, 'admin');

        return $admin;
    }

    public function test_admin_with_manage_settings_can_call_ping(): void
    {
        $this->enableDelhivery();
        $this->actingAdminWithSettings();

        Http::fake([
            'track.delhivery.com/c/api/pin-codes/json/*' => Http::response([
                'delivery_codes' => [
                    ['postal_code' => ['pin' => 110001, 'pre_paid' => 'Y', 'cash_on_delivery' => 'Y']],
                ],
            ], 200),
        ]);

        $response = $this->getJson(route('admin.delhivery.ping'));

        $response->assertOk();
        $response->assertJson([
            'result' => '1',
        ]);
        $this->assertStringContainsString('Connected to Delhivery One', $response->json('message'));
    }

    public function test_ping_with_custom_token_and_staging_env_via_query_params(): void
    {
        $this->actingAdminWithSettings();

        Http::fake([
            'staging-express.delhivery.com/c/api/pin-codes/json/*' => Http::response([
                'delivery_codes' => [
                    ['postal_code' => ['pin' => 110001, 'pre_paid' => 'Y']],
                ],
            ], 200),
        ]);

        $response = $this->getJson(route('admin.delhivery.ping', [
            'api_token' => 'custom_staging_token',
            'environment' => 'staging',
        ]));

        $response->assertOk();
        $response->assertJson(['result' => '1']);
        $this->assertStringContainsString('staging', $response->json('message'));
    }

    public function test_ping_returns_informative_error_when_token_missing(): void
    {
        $this->actingAdminWithSettings();

        $response = $this->getJson(route('admin.delhivery.ping'));

        $response->assertOk();
        $response->assertJson([
            'result' => '0',
            'message' => 'Please enter and save your Delhivery One API Token first.',
        ]);
    }
}
