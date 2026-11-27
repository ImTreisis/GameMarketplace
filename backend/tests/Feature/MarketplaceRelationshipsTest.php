<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Platform;
use App\Models\Product;
use App\Models\Region;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class MarketplaceRelationshipsTest extends TestCase
{
    use DatabaseTransactions;

    public function test_product_connects_to_category_platforms_regions_and_seller_offers(): void
    {
        $category = Category::factory()->create();
        $platform = Platform::create(['name' => 'Test PC', 'slug' => 'test-pc']);
        $region = Region::create(['name' => 'Test Region', 'code' => 'TEST']);
        $seller = Seller::create(['name' => 'Test Seller', 'slug' => 'test-seller']);
        $product = Product::factory()->for($category)->create();

        $product->platforms()->attach($platform);
        $offer = $product->offers()->create([
            'seller_id' => $seller->id,
            'region_id' => $region->id,
            'price' => '39.99',
            'original_price' => '49.99',
            'currency' => 'GBP',
            'is_active' => true,
        ]);

        $this->assertSame($category->id, $product->category->id);
        $this->assertSame($platform->id, $product->platforms->first()->id);
        $this->assertSame($region->id, $product->regions->first()->id);
        $this->assertSame($product->id, $offer->product->id);
        $this->assertSame($seller->id, $offer->seller->id);
        $this->assertSame($region->id, $offer->region->id);
    }

    public function test_user_cart_order_and_digital_keys_follow_their_relationships(): void
    {
        $user = User::factory()->create();
        $category = Category::factory()->create();
        $region = Region::create(['name' => 'Order Test Region', 'code' => 'ORD']);
        $seller = Seller::create(['name' => 'Order Test Seller', 'slug' => 'order-test-seller']);
        $product = Product::factory()->for($category)->create();
        $offer = $product->offers()->create([
            'seller_id' => $seller->id,
            'region_id' => $region->id,
            'price' => '12.50',
            'currency' => 'GBP',
            'is_active' => true,
        ]);

        $cart = $user->cart()->create();
        $cartItem = $cart->items()->create([
            'seller_offer_id' => $offer->id,
            'quantity' => 1,
        ]);

        $order = $user->orders()->create([
            'order_number' => 'TEST-'.Str::upper(Str::random(12)),
            'status' => 'paid',
            'total_amount' => '12.50',
        ]);
        $orderItem = $order->items()->create([
            'seller_offer_id' => $offer->id,
            'product_name' => $product->name,
            'seller_name' => $seller->name,
            'unit_price' => '12.50',
            'quantity' => 1,
        ]);
        $key = $offer->digitalKeys()->create([
            'order_item_id' => $orderItem->id,
            'key_value' => 'TEST-KEY-'.Str::upper(Str::random(12)),
            'assigned_at' => now(),
        ]);

        $this->assertSame($user->id, $cart->user->id);
        $this->assertSame($offer->id, $cartItem->sellerOffer->id);
        $this->assertSame($user->id, $order->user->id);
        $this->assertSame($offer->id, $orderItem->sellerOffer->id);
        $this->assertSame($orderItem->id, $key->orderItem->id);
        $this->assertSame($key->id, $orderItem->digitalKeys->first()->id);
    }
}
