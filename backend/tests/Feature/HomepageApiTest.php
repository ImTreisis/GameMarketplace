<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\HomepageSection;
use App\Models\Platform;
use App\Models\Product;
use App\Models\PromotionalBanner;
use App\Models\Region;
use App\Models\Seller;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class HomepageApiTest extends TestCase
{
    use DatabaseTransactions;

    public function test_homepage_returns_database_sections_products_and_active_banners(): void
    {
        $category = Category::factory()->create(['name' => 'Test Games', 'slug' => 'test-games']);
        $platform = Platform::create(['name' => 'Test Console', 'slug' => 'test-console']);
        $region = Region::create(['name' => 'Test Region', 'code' => 'HOM']);
        $seller = Seller::create(['name' => 'Test Seller', 'slug' => 'homepage-test-seller']);
        $product = Product::factory()->for($category)->create([
            'name' => 'Database Driven Adventure',
            'slug' => 'database-driven-adventure',
            'popularity_score' => 100,
        ]);
        $product->platforms()->attach($platform);

        $offer = $product->offers()->create([
            'seller_id' => $seller->id,
            'region_id' => $region->id,
            'price' => '24.99',
            'original_price' => '49.99',
            'currency' => 'GBP',
            'is_active' => true,
        ]);
        $offer->digitalKeys()->create(['key_value' => 'TEST-HOMEPAGE-AVAILABLE-KEY']);

        $hero = HomepageSection::create([
            'slug' => 'test-featured',
            'section_type' => 'hero_carousel',
            'title' => 'Test Featured',
            'sort_order' => 1,
            'item_limit' => 3,
            'is_enabled' => true,
        ]);
        $deals = HomepageSection::create([
            'slug' => 'test-deals',
            'section_type' => 'deals',
            'title' => 'Test Deals',
            'sort_order' => 2,
            'item_limit' => 3,
            'is_enabled' => true,
        ]);
        PromotionalBanner::create([
            'homepage_section_id' => $hero->id,
            'slug' => 'database-driven-banner',
            'headline' => 'A headline from PostgreSQL',
            'subheading' => 'A promotion loaded from the database.',
            'image_url' => 'https://example.test/banner.png',
            'target_url' => '#test-deals',
            'is_active' => true,
            'sort_order' => 0,
        ]);

        $response = $this->getJson('/api/homepage');
        $sections = collect($response->json('sections'))->keyBy('slug');

        $response->assertOk()
            ->assertJsonPath('announcement', 'A promotion loaded from the database.');

        $this->assertTrue(collect($response->json('navigation.platforms'))
            ->contains(fn (array $item) => $item['slug'] === 'test-console'));
        $this->assertTrue(collect($response->json('navigation.categories'))
            ->contains(fn (array $item) => $item['slug'] === 'test-games'));
        $this->assertSame('hero_carousel', $sections['test-featured']['type']);
        $this->assertSame('A headline from PostgreSQL', $sections['test-featured']['items'][0]['headline']);
        $this->assertSame('Database Driven Adventure', $sections['test-deals']['items'][0]['name']);
        $this->assertSame('Test Seller', $sections['test-deals']['items'][0]['offer']['seller']);
        $this->assertSame(50, $sections['test-deals']['items'][0]['offer']['discount_percent']);
        $this->assertSame(1, $sections['test-deals']['items'][0]['offer']['available_keys']);
    }
}
