<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Platform;
use App\Models\Product;
use App\Models\Region;
use App\Models\Seller;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class ProductDetailApiTest extends TestCase
{
    use DatabaseTransactions;

    public function test_product_page_returns_details_and_only_available_active_offers(): void
    {
        $category = Category::factory()->create(['name' => 'Detail Games', 'slug' => 'detail-games']);
        $platform = Platform::create(['name' => 'Detail PC', 'slug' => 'detail-pc']);
        $region = Region::create(['name' => 'Detail Global', 'code' => 'DTL']);
        $product = Product::factory()->for($category)->create([
            'name' => 'The Example Adventure',
            'slug' => 'the-example-adventure',
            'description' => 'A product description from the database.',
            'release_date' => '2027-03-20',
            'is_preorder' => true,
        ]);
        $product->platforms()->attach($platform);

        $cheapSeller = Seller::create(['name' => 'Detail Seller One', 'slug' => 'detail-seller-one']);
        $secondSeller = Seller::create(['name' => 'Detail Seller Two', 'slug' => 'detail-seller-two']);
        $emptyStockSeller = Seller::create(['name' => 'Detail Seller No Stock', 'slug' => 'detail-seller-no-stock']);
        $inactiveSeller = Seller::create(['name' => 'Detail Seller Inactive Offer', 'slug' => 'detail-seller-inactive-offer']);

        $cheapOffer = $product->offers()->create([
            'seller_id' => $cheapSeller->id,
            'region_id' => $region->id,
            'price' => '29.99',
            'original_price' => '39.99',
            'currency' => 'GBP',
            'is_active' => true,
        ]);
        $cheapOffer->digitalKeys()->create(['key_value' => 'DETAIL-AVAILABLE-ONE']);

        $secondOffer = $product->offers()->create([
            'seller_id' => $secondSeller->id,
            'region_id' => $region->id,
            'price' => '34.99',
            'original_price' => null,
            'currency' => 'GBP',
            'is_active' => true,
        ]);
        $secondOffer->digitalKeys()->create(['key_value' => 'DETAIL-AVAILABLE-TWO']);

        $product->offers()->create([
            'seller_id' => $emptyStockSeller->id,
            'region_id' => $region->id,
            'price' => '24.99',
            'original_price' => null,
            'currency' => 'GBP',
            'is_active' => true,
        ]);

        $inactiveOffer = $product->offers()->create([
            'seller_id' => $inactiveSeller->id,
            'region_id' => $region->id,
            'price' => '19.99',
            'original_price' => null,
            'currency' => 'GBP',
            'is_active' => false,
        ]);
        $inactiveOffer->digitalKeys()->create(['key_value' => 'DETAIL-INACTIVE-OFFER-KEY']);

        $this->getJson('/api/products/the-example-adventure')
            ->assertOk()
            ->assertJsonPath('data.name', 'The Example Adventure')
            ->assertJsonPath('data.description', 'A product description from the database.')
            ->assertJsonPath('data.release_date', '2027-03-20')
            ->assertJsonPath('data.is_preorder', true)
            ->assertJsonPath('data.category.slug', 'detail-games')
            ->assertJsonPath('data.platforms.0.slug', 'detail-pc');

        $this->getJson('/api/products/the-example-adventure/offers')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.seller.name', 'Detail Seller One')
            ->assertJsonPath('data.0.price', '29.99')
            ->assertJsonPath('data.0.discount_percent', 25)
            ->assertJsonPath('data.0.available_keys', 1)
            ->assertJsonPath('data.1.seller.name', 'Detail Seller Two');
    }

    public function test_missing_or_inactive_products_return_not_found(): void
    {
        $category = Category::factory()->create(['name' => 'Hidden Games', 'slug' => 'hidden-games']);
        Product::factory()->for($category)->create([
            'name' => 'Hidden Product',
            'slug' => 'hidden-product',
            'is_active' => false,
        ]);

        $this->getJson('/api/products/does-not-exist')->assertNotFound();
        $this->getJson('/api/products/hidden-product')->assertNotFound();
        $this->getJson('/api/products/hidden-product/offers')->assertNotFound();
    }
}
