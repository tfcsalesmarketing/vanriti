<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class HomepageFlagsTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_respects_product_flags_strictly(): void
    {
        $cat = Category::factory()->create(['name' => 'Hair Care', 'slug' => 'hair-care']);

        $featuredProduct = Product::factory()->create([
            'name' => 'Signature Amla Hair Oil',
            'status' => 'active',
            'stock' => 10,
            'is_featured' => true,
            'is_bestseller' => false,
            'is_new_arrival' => false,
        ]);
        $featuredProduct->categories()->attach($cat);

        $bestsellerProduct = Product::factory()->create([
            'name' => 'Bestseller Bhringraj Mask',
            'status' => 'active',
            'stock' => 15,
            'is_featured' => false,
            'is_bestseller' => true,
            'is_new_arrival' => false,
        ]);
        $bestsellerProduct->categories()->attach($cat);

        $newProduct = Product::factory()->create([
            'name' => 'Fresh Hibiscus Shampoo Bar',
            'status' => 'active',
            'stock' => 20,
            'is_featured' => false,
            'is_bestseller' => false,
            'is_new_arrival' => true,
        ]);
        $newProduct->categories()->attach($cat);

        $unflaggedProduct = Product::factory()->create([
            'name' => 'Unflagged Neem Powder',
            'status' => 'active',
            'stock' => 5,
            'is_featured' => false,
            'is_bestseller' => false,
            'is_new_arrival' => false,
        ]);
        $unflaggedProduct->categories()->attach($cat);

        $response = $this->get('/');
        $response->assertOk();

        $content = $response->getContent();

        // 1-3. Flagged products render cleanly without card flag badges
        $this->assertStringContainsString('Signature Amla Hair Oil', $content);
        $this->assertStringContainsString('Bestseller Bhringraj Mask', $content);
        $this->assertStringContainsString('Fresh Hibiscus Shampoo Bar', $content);

        $this->assertStringNotContainsString('vr-card-badges-stack', $content);
        $this->assertStringNotContainsString('vr-flag-featured', $content);
        $this->assertStringNotContainsString('vr-flag-bestseller', $content);
        $this->assertStringNotContainsString('vr-flag-new', $content);
        $this->assertStringNotContainsString('Best Selling', $content);

        // 4. Unflagged product must NOT appear in the featured & bestsellers section
        $featuredSection = Str::betweenFirst($content, 'vr-section-featured', '</section>');
        $this->assertStringNotContainsString('Unflagged Neem Powder', $featuredSection);
    }

    public function test_homepage_does_not_duplicate_featured_into_empty_bestsellers_or_new_arrivals(): void
    {
        $cat = Category::factory()->create();

        $featured = Product::factory()->create([
            'name' => 'Only Featured Item',
            'status' => 'active',
            'stock' => 10,
            'is_featured' => true,
            'is_bestseller' => false,
            'is_new_arrival' => false,
        ]);
        $featured->categories()->attach($cat);

        $response = $this->get('/');
        $response->assertOk();

        $content = $response->getContent();

        // Featured should be visible
        $this->assertStringContainsString('Only Featured Item', $content);
        $this->assertStringContainsString('Featured', $content);

        // Bestsellers and New Arrivals badges should NOT be rendered when no products carry those flags
        $this->assertStringNotContainsString('Best Selling', $content);
        $this->assertStringNotContainsString('vr-flag-bestseller', $content);
        $this->assertStringNotContainsString('vr-flag-new', $content);
    }

    public function test_view_all_links_point_to_specific_flag_shop_pages(): void
    {
        $cat = Category::factory()->create();

        $featured = Product::factory()->create(['status' => 'active', 'stock' => 10, 'is_featured' => true]);
        $bestseller = Product::factory()->create(['status' => 'active', 'stock' => 10, 'is_bestseller' => true]);
        $new = Product::factory()->create(['status' => 'active', 'stock' => 10, 'is_new_arrival' => true]);

        $featured->categories()->attach($cat);
        $bestseller->categories()->attach($cat);
        $new->categories()->attach($cat);

        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('is_featured=1', $html);
        $this->assertStringContainsString('is_bestseller=1', $html);
        $this->assertStringContainsString('is_new_arrival=1', $html);
    }

    public function test_shop_page_filters_strictly_by_flag_parameter(): void
    {
        $cat = Category::factory()->create();

        $featured = Product::factory()->create([
            'name' => 'Royal Saffron Night Oil',
            'status' => 'active',
            'stock' => 10,
            'is_featured' => true,
            'is_bestseller' => false,
            'is_new_arrival' => false,
        ]);
        $featured->categories()->attach($cat);

        $bestseller = Product::factory()->create([
            'name' => 'Kumkumadi Radiance Face Cream',
            'status' => 'active',
            'stock' => 10,
            'is_featured' => false,
            'is_bestseller' => true,
            'is_new_arrival' => false,
        ]);
        $bestseller->categories()->attach($cat);

        $new = Product::factory()->create([
            'name' => 'Vetiver Hydrating Body Mist',
            'status' => 'active',
            'stock' => 10,
            'is_featured' => false,
            'is_bestseller' => false,
            'is_new_arrival' => true,
        ]);
        $new->categories()->attach($cat);

        // 1. View all featured products
        $resFeatured = $this->get(route('shop.index', ['is_featured' => 1]))->assertOk();
        $resFeatured->assertSee('Royal Saffron Night Oil');
        $resFeatured->assertDontSee('Kumkumadi Radiance Face Cream');
        $resFeatured->assertDontSee('Vetiver Hydrating Body Mist');
        $resFeatured->assertSee('Featured Collection');

        // 2. View all bestsellers
        $resBestseller = $this->get(route('shop.index', ['is_bestseller' => 1]))->assertOk();
        $resBestseller->assertSee('Kumkumadi Radiance Face Cream');
        $resBestseller->assertDontSee('Royal Saffron Night Oil');
        $resBestseller->assertDontSee('Vetiver Hydrating Body Mist');
        $resBestseller->assertSee('Bestsellers');

        // 3. View all new arrivals
        $resNew = $this->get(route('shop.index', ['is_new_arrival' => 1]))->assertOk();
        $resNew->assertSee('Vetiver Hydrating Body Mist');
        $resNew->assertDontSee('Royal Saffron Night Oil');
        $resNew->assertDontSee('Kumkumadi Radiance Face Cream');
        $resNew->assertSee('New Arrivals');

        // 4. View all with filter query parameter (e.g. ?filter=bestseller)
        $resFilter = $this->get(route('shop.index', ['filter' => 'bestseller']))->assertOk();
        $resFilter->assertSee('Kumkumadi Radiance Face Cream');
        $resFilter->assertDontSee('Royal Saffron Night Oil');
    }
}

