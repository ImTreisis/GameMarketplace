<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Platform;
use App\Models\Product;
use App\Models\Region;
use App\Models\Seller;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class ProductCatalogApiTest extends TestCase
{
    use DatabaseTransactions;

    public function test_catalog_filters_products_by_category_platform_region_and_price(): void
    {
        [$category, $platform, $region, $seller] = $this->makeReferences();
        $match = $this->makeProduct($category, $platform, $region, $seller, 'Filter Match', 25, 80);
        $outsidePrice = $this->makeProduct($category, $platform, $region, $seller, 'Filter Price Out', 45, 70);
        $otherPlatform = Platform::create(['name' => 'Catalog Test Console', 'slug' => 'catalog-test-console']);
        $outsidePlatform = $this->makeProduct($category, $otherPlatform, $region, $seller, 'Filter Platform Out', 30, 60);

        $response = $this->getJson('/api/products?category=catalog-test-games&platform=catalog-test-pc&region=CAT&min_price=20&max_price=40');

        $response->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $match->id);

        $this->assertNotSame($match->id, $outsidePrice->id);
        $this->assertNotSame($match->id, $outsidePlatform->id);
    }

    public function test_catalog_sorts_and_paginates_on_the_server(): void
    {
        [$category, $platform, $region, $seller] = $this->makeReferences();
        $this->makeProduct($category, $platform, $region, $seller, 'Page One', 30, 10);
        $this->makeProduct($category, $platform, $region, $seller, 'Page Two', 20, 90);
        $middleRanked = $this->makeProduct($category, $platform, $region, $seller, 'Page Three', 25, 50);

        $response = $this->getJson('/api/products?category=catalog-test-games&sort=popular&per_page=1&page=2');

        $response->assertOk()
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('meta.last_page', 3)
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('data.0.id', $middleRanked->id);
    }

    public function test_search_supports_typos_and_product_name_initials(): void
    {
        [$category, $platform, $region, $seller] = $this->makeReferences();
        $typoMatch = $this->makeProduct($category, $platform, $region, $seller, 'Phantom Circuit', 35, 60);
        $initialsMatch = $this->makeProduct($category, $platform, $region, $seller, 'Grand Theft Auto', 50, 70);

        $this->getJson('/api/search?q=Phantm%20Circut&category=catalog-test-games')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $typoMatch->id);

        $this->getJson('/api/search?q=GTA&category=catalog-test-games')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.id', $initialsMatch->id);
    }

    public function test_catalog_rejects_invalid_ranges_and_page_sizes(): void
    {
        $this->getJson('/api/products?min_price=30&max_price=20')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('max_price');

        $this->getJson('/api/products?per_page=100')
            ->assertUnprocessable()
            ->assertJsonValidationErrors('per_page');
    }

    /** @return array{Category, Platform, Region, Seller} */
    private function makeReferences(): array
    {
        return [
            Category::factory()->create(['name' => 'Catalog Test Games', 'slug' => 'catalog-test-games']),
            Platform::create(['name' => 'Catalog Test PC', 'slug' => 'catalog-test-pc']),
            Region::create(['name' => 'Catalog Test Region', 'code' => 'CAT']),
            Seller::create(['name' => 'Catalog Test Seller', 'slug' => 'catalog-test-seller']),
        ];
    }

    private function makeProduct(
        Category $category,
        Platform $platform,
        Region $region,
        Seller $seller,
        string $name,
        int $price,
        int $popularity,
    ): Product {
        $product = Product::factory()->for($category)->create([
            'name' => $name,
            'slug' => Str::slug($name).'-'.Str::random(8),
            'popularity_score' => $popularity,
        ]);
        $product->platforms()->attach($platform);

        $offer = $product->offers()->create([
            'seller_id' => $seller->id,
            'region_id' => $region->id,
            'price' => $price,
            'original_price' => $price + 10,
            'currency' => 'GBP',
            'is_active' => true,
        ]);
        $offer->digitalKeys()->create(['key_value' => 'CATALOG-'.Str::upper(Str::random(16))]);

        return $product;
    }
}
