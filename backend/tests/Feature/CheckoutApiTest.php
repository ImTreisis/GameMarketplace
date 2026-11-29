<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Region;
use App\Models\Seller;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Tests\TestCase;

class CheckoutApiTest extends TestCase
{
    use DatabaseTransactions;

    private function fromSpa(): static
    {
        return $this->withHeader('Origin', 'http://127.0.0.1:5173')
            ->withHeader('Referer', 'http://127.0.0.1:5173/checkout');
    }

    public function test_simulated_checkout_creates_currency_orders_assigns_keys_and_clears_cart(): void
    {
        $buyer = User::factory()->create();
        $this->actingAs($buyer);
        $gbpOffer = $this->makeOffer(stock: 3, price: '12.50', currency: 'GBP');
        $eurOffer = $this->makeOffer(stock: 1, price: '7.35', currency: 'EUR');
        $this->fromSpa()->postJson('/api/cart/items', ['seller_offer_id' => $gbpOffer->id, 'quantity' => 2])->assertCreated();
        $this->fromSpa()->postJson('/api/cart/items', ['seller_offer_id' => $eurOffer->id])->assertCreated();

        $response = $this->fromSpa()->postJson('/api/checkout/simulate', ['total_amount' => '0.01', 'currency' => 'FAKE']);

        $response->assertCreated()
            ->assertJsonPath('message', 'Simulated payment complete. Your digital keys are ready.')
            ->assertJsonPath('data.0.currency', 'GBP')
            ->assertJsonPath('data.0.total_amount', '25.00')
            ->assertJsonPath('data.0.items.0.quantity', 2)
            ->assertJsonCount(2, 'data.0.items.0.digital_keys')
            ->assertJsonPath('data.1.currency', 'EUR')
            ->assertJsonPath('data.1.total_amount', '7.35')
            ->assertJsonCount(1, 'data.1.items.0.digital_keys');

        $this->assertSame(2, $buyer->orders()->count());
        $this->assertSame(0, $buyer->cart()->firstOrFail()->items()->count());
        $this->assertDatabaseHas('orders', [
            'user_id' => $buyer->id,
            'currency' => 'GBP',
            'total_amount' => '25.00',
            'status' => 'paid',
        ]);
        $this->assertSame(1, $gbpOffer->digitalKeys()->whereNull('order_item_id')->count());
        $this->assertSame(0, $eurOffer->digitalKeys()->whereNull('order_item_id')->count());
        $this->assertNotEmpty($response->json('data.0.items.0.digital_keys.0'));
    }

    public function test_checkout_rolls_back_orders_key_assignments_and_cart_when_stock_is_short(): void
    {
        $buyer = User::factory()->create();
        $this->actingAs($buyer);
        $firstOffer = $this->makeOffer(stock: 1, price: '5.00');
        $secondOffer = $this->makeOffer(stock: 1, price: '8.00');
        $this->fromSpa()->postJson('/api/cart/items', ['seller_offer_id' => $firstOffer->id])->assertCreated();
        $this->fromSpa()->postJson('/api/cart/items', ['seller_offer_id' => $secondOffer->id])->assertCreated();
        $secondOffer->digitalKeys()->delete();

        $this->fromSpa()->postJson('/api/checkout/simulate')->assertUnprocessable()->assertJsonValidationErrors('cart');

        $this->assertSame(0, $buyer->orders()->count());
        $this->assertDatabaseMissing('order_items', ['seller_offer_id' => $firstOffer->id]);
        $this->assertDatabaseMissing('order_items', ['seller_offer_id' => $secondOffer->id]);
        $this->assertSame(2, $buyer->cart()->firstOrFail()->items()->count());
        $this->assertSame(1, $firstOffer->digitalKeys()->whereNull('order_item_id')->count());
    }

    public function test_checkout_requires_authentication_and_nonempty_cart(): void
    {
        $this->fromSpa()->postJson('/api/checkout/simulate')->assertUnauthorized();

        $this->actingAs(User::factory()->create());
        $this->fromSpa()->postJson('/api/checkout/simulate')->assertUnprocessable()->assertJsonValidationErrors('cart');
    }

    public function test_purchased_keys_and_item_snapshots_are_available_from_the_saved_receipt(): void
    {
        $owner = User::factory()->create();
        $this->actingAs($owner);
        $offer = $this->makeOffer(stock: 2, price: '8.50');
        $productName = $offer->product->name;
        $sellerName = $offer->seller->name;
        $this->fromSpa()->postJson('/api/cart/items', ['seller_offer_id' => $offer->id])->assertCreated();
        $checkout = $this->fromSpa()->postJson('/api/checkout/simulate')->assertCreated();
        $number = $checkout->json('data.0.order_number');
        $key = $checkout->json('data.0.items.0.digital_keys.0');
        $this->assertNotEmpty($key);
        $unusedKey = $offer->digitalKeys()->whereNull('order_item_id')->firstOrFail()->key_value;

        $offer->update(['price' => '19.00']);
        $offer->product->update(['name' => 'Renamed product']);
        $offer->seller->update(['name' => 'Renamed seller']);

        $this->fromSpa()->getJson('/api/orders')
            ->assertOk()
            ->assertJsonPath('data.0.item_count', 1)
            ->assertJsonMissingPath('data.0.items')
            ->assertDontSee($key);

        $receipt = $this->fromSpa()->getJson("/api/orders/{$number}")->assertOk()
            ->assertJsonPath('data.items.0.product_name', $productName)
            ->assertJsonPath('data.items.0.seller_name', $sellerName)
            ->assertJsonPath('data.items.0.unit_price', '8.50')
            ->assertJsonPath('data.items.0.digital_keys', [$key])
            ->assertDontSee($unusedKey);
        $this->assertStringContainsString('no-store', $receipt->headers->get('Cache-Control'));

        $owner->orders()->where('order_number', $number)->update(['status' => 'pending']);
        $this->fromSpa()->getJson("/api/orders/{$number}")->assertOk()
            ->assertJsonPath('data.items.0.digital_keys', [])
            ->assertDontSee($key);

        $this->actingAs(User::factory()->create());
        $this->fromSpa()->getJson("/api/orders/{$number}")->assertNotFound()->assertDontSee($key);
    }

    private function makeOffer(int $stock, string $price, string $currency = 'GBP')
    {
        $suffix = Str::lower(Str::random(10));
        $category = Category::factory()->create();
        $region = Region::create(['name' => "Checkout Region {$suffix}", 'code' => Str::upper(Str::random(4))]);
        $seller = Seller::create(['name' => "Checkout Seller {$suffix}", 'slug' => "checkout-seller-{$suffix}", 'is_active' => true]);
        $product = Product::factory()->for($category)->create(['name' => "Checkout Product {$suffix}"]);
        $offer = $product->offers()->create([
            'seller_id' => $seller->id,
            'region_id' => $region->id,
            'price' => $price,
            'currency' => $currency,
            'is_active' => true,
        ]);

        for ($index = 0; $index < $stock; $index++) {
            $offer->digitalKeys()->create(['key_value' => "CHECKOUT-{$suffix}-{$index}"]);
        }

        return $offer;
    }
}
