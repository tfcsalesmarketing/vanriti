<?php

namespace Tests\Feature\Admin;

use App\Models\Admin;
use App\Models\ContentTemplate;
use App\Models\Product;
use App\Models\ProductContent;
use App\Models\ProductContentVersion;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductAPlusVisualBuilderTest extends TestCase
{
    use RefreshDatabase;

    private function actingAsAdmin(): Admin
    {
        $admin = Admin::factory()->create(['is_super_admin' => true]);
        $this->actingAs($admin, 'admin');
        return $admin;
    }

    public function test_admin_can_save_draft_and_publish_with_versioning(): void
    {
        $this->actingAsAdmin();
        $product = Product::factory()->create(['slug' => 'test-herbal-powder', 'status' => 'active']);

        $sections = [
            [
                'id' => 'sec_1',
                'type' => 'rich_text',
                'hidden' => false,
                'locked' => false,
                'visibility' => 'all',
                'data' => [
                    'heading' => 'Pure Botanical Care',
                    'heading_tag' => 'h2',
                    'body' => '<p>100% natural</p><script>alert(1)</script>',
                ],
            ],
        ];

        $this->postJson(route('admin.products.a-plus.draft', $product->slug), [
            'sections' => $sections,
            'layout_mode' => 'below_details',
        ])->assertOk();

        $content = ProductContent::where('product_id', $product->id)->firstOrFail();
        $this->assertSame('draft', $content->status);
        $this->assertStringNotContainsString('<script>', $content->draft_json['sections'][0]['data']['body']);

        // Storefront should NOT show unpublished draft
        $this->get(route('product.show', $product->slug))
            ->assertOk()
            ->assertDontSee('Pure Botanical Care');

        // Publish
        $this->postJson(route('admin.products.a-plus.publish', $product->slug), [
            'sections' => $sections,
            'layout_mode' => 'below_details',
        ])->assertOk();

        $this->assertDatabaseHas('product_content_versions', [
            'product_id' => $product->id,
            'version_number' => 1,
            'status' => 'published',
        ]);

        // Storefront SHOULD now show published content
        $this->get(route('product.show', $product->slug))
            ->assertOk()
            ->assertSee('Pure Botanical Care');
    }

    public function test_admin_can_restore_version_and_manage_templates(): void
    {
        $this->actingAsAdmin();
        $product = Product::factory()->create(['slug' => 'amla-powder', 'status' => 'active']);

        $v1Sections = [['id' => 's1', 'type' => 'rich_text', 'data' => ['heading' => 'Version One']]];
        $this->postJson(route('admin.products.a-plus.publish', $product->slug), [
            'sections' => $v1Sections,
            'layout_mode' => 'below_details',
        ])->assertOk();

        $version = ProductContentVersion::where('product_id', $product->id)->firstOrFail();

        $this->postJson(route('admin.products.a-plus.restore', [$product->slug, $version->id]))
            ->assertOk();

        $content = ProductContent::where('product_id', $product->id)->firstOrFail();
        $this->assertSame('Version One', $content->draft_json['sections'][0]['data']['heading']);

        $tplRes = $this->postJson(route('admin.a-plus.templates.store'), [
            'name' => 'Standard Powder Layout',
            'type' => 'page',
            'content_json' => $v1Sections,
        ])->assertOk();

        $tplId = $tplRes->json('template.id');
        $this->assertDatabaseHas('content_templates', ['id' => $tplId, 'name' => 'Standard Powder Layout']);

        $this->deleteJson(route('admin.a-plus.templates.destroy', $tplId))->assertOk();
        $this->assertDatabaseMissing('content_templates', ['id' => $tplId]);
    }
}
