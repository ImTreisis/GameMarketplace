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

class CartApiTest extends TestCase
{
    use DatabaseTransactions;

    private function fromSpa(): static
    {
        return $this->withHeader('Origin', 'http://127.0.0.1:5173')
            ->withHeader('Referer', 'http://127.0.0.1:5173/cart');
    }

    public function test_cart_persists_items_and_calculates_totals_from_offer_prices(): void
    {
        $this->actingAs(User::factory()->create());
        $offer = $this->makeOffer(stock: 4, price: '13.37');

        $this->fromSpa()->getJson('/api/cart')->assertOk()->assertJsonPath('data', []);

        $firstAdd = $this->fromSpa()->postJson('/api/cart/items', [
            'seller_offer_id' => $offer->id,
            'quantity' => 2,
        ])->assertCreated()
            ->assertJsonPath('meta.item_count', 2)
            ->assertJsonPath('meta.totals.GBP', '26.74')
            ->assertJsonPath('data.0.product.name', $offer->product->name)
            ->assertJsonPath('data.0.seller.name', $offer->seller->name)
            ->assertJsonPath('data.0.line_total', '26.74');

        $itemId = $firstAdd->json('data.0.id');
        $this->fromSpa()->postJson('/api/cart/items', ['seller_offer_id' => $offer->id])
            ->assertCreated()->assertJsonPath('data.0.quantity', 3)->assertJsonPath('meta.totals.GBP', '40.11');

        $this->fromSpa()->getJson('/api/cart')
            ->assertOk()->assertJsonPath('data.0.id', $itemId)->assertJsonPath('data.0.quantity', 3);

        $this->fromSpa()->postJson('/api/cart/items', ['seller_offer_id' => $offer->id, 'quantity' => 2])
            ->assertUnprocessable()->assertJsonValidationErrors('quantity');
    }

    public function test_cart_allows_quantity_changes_and_removal(): void
    {
        $this->actingAs(User::factory()->create());
        $offer = $this->makeOffer(stock: 5, price: '9.99');
        $itemId = $this->fromSpa()->postJson('/api/cart/items', ['seller_offer_id' => $offer->id, 'quantity' => 3])
            ->assertCreated()->json('data.0.id');

        $this->fromSpa()->patchJson("/api/cart/items/{$itemId}", ['quantity' => 2])
            ->assertOk()->assertJsonPath('data.0.quantity', 2)->assertJsonPath('meta.totals.GBP', '19.98');
        $this->fromSpa()->patchJson("/api/cart/items/{$itemId}", ['quantity' => 6])
            ->assertUnprocessable()->assertJsonValidationErrors('quantity');

        $this->fromSpa()->deleteJson("/api/cart/items/{$itemId}")
            ->assertOk()->assertJsonPath('data', [])->assertJsonPath('meta.item_count', 0);
    }

    public function test_cart_endpoints_require_authentication_and_isolate_users(): void
    {
        $offer = $this->makeOffer(stock: 2);
        $this->fromSpa()->getJson('/api/cart')->assertUnauthorized();
        $this->fromSpa()->postJson('/api/cart/items', ['seller_offer_id' => $offer->id])->assertUnauthorized();

        $owner = User::factory()->create();
        $this->actingAs($owner);
        $itemId = $this->fromSpa()->postJson('/api/cart/items', ['seller_offer_id' => $offer->id])->assertCreated()->json('data.0.id');

        $this->actingAs(User::factory()->create());
        $this->fromSpa()->patchJson("/api/cart/items/{$itemId}", ['quantity' => 2])->assertNotFound();
        $this->fromSpa()->deleteJson("/api/cart/items/{$itemId}")->assertNotFound();
        $this->fromSpa()->getJson('/api/cart')->assertOk()->assertJsonPath('data', []);
    }

    public function test_inactive_or_out_of_stock_offers_cannot_be_added(): void
    {
        $this->actingAs(User::factory()->create());
        $inactiveOffer = $this->makeOffer(stock: 2);
        $inactiveOffer->update(['is_active' => false]);
        $emptyOffer = $this->makeOffer(stock: 0);

        $this->fromSpa()->postJson('/api/cart/items', ['seller_offer_id' => $inactiveOffer->id])
            ->assertUnprocessable()->assertJsonValidationErrors('seller_offer_id');
        $this->fromSpa()->postJson('/api/cart/items', ['seller_offer_id' => $emptyOffer->id])
            ->assertUnprocessable()->assertJsonValidationErrors('seller_offer_id');
    }

    public function test_invalid_cart_inputs_return_client_errors(): void
    {
        $this->actingAs(User::factory()->create());
        $this->fromSpa()->getJson('/api/cart')->assertOk();

        $this->fromSpa()->postJson('/api/cart/items', ['seller_offer_id' => 'invalid', 'quantity' => 0])
            ->assertUnprocessable()->assertJsonValidationErrors(['seller_offer_id', 'quantity']);

        foreach (['invalid', '999999999999999999999'] as $item) {
            $this->fromSpa()->patchJson("/api/cart/items/{$item}", ['quantity' => 1])->assertNotFound();
            $this->fromSpa()->deleteJson("/api/cart/items/{$item}")->assertNotFound();
        }
    }

    public function test_cart_reports_stock_drops_and_allows_recovery(): void
    {
        $this->actingAs(User::factory()->create());
        $offer = $this->makeOffer(stock: 3);
        $itemId = $this->fromSpa()->postJson('/api/cart/items', ['seller_offer_id' => $offer->id, 'quantity' => 3])
            ->assertCreated()->json('data.0.id');

        $keys = $offer->digitalKeys()->orderBy('id')->pluck('id');
        $offer->digitalKeys()->whereIn('id', $keys->skip(1))->delete();

        $this->fromSpa()->getJson('/api/cart')->assertOk()
            ->assertJsonPath('data.0.available_quantity', 1)
            ->assertJsonPath('data.0.is_available', false);
        $this->fromSpa()->patchJson("/api/cart/items/{$itemId}", ['quantity' => 1])->assertOk()
            ->assertJsonPath('data.0.is_available', true);

        $offer->update(['is_active' => false]);
        $this->fromSpa()->getJson('/api/cart')->assertOk()
            ->assertJsonPath('data.0.available_quantity', 0)
            ->assertJsonPath('data.0.is_available', false);
        $this->fromSpa()->deleteJson("/api/cart/items/{$itemId}")->assertOk()
            ->assertJsonPath('meta.item_count', 0);
    }

    private function makeOffer(int $stock, string $price = '19.99')
    {
        $suffix = Str::lower(Str::random(10));
        $category = Category::factory()->create();
        $region = Region::create(['name' => "Cart Region {$suffix}", 'code' => Str::upper(Str::random(4))]);
        $seller = Seller::create(['name' => "Cart Seller {$suffix}", 'slug' => "cart-seller-{$suffix}", 'is_active' => true]);
        $product = Product::factory()->for($category)->create(['name' => "Cart Product {$suffix}"]);
        $offer = $product->offers()->create([
            'seller_id' => $seller->id,
            'region_id' => $region->id,
            'price' => $price,
            'currency' => 'GBP',
            'is_active' => true,
        ]);

        for ($index = 0; $index < $stock; $index++) {
            $offer->digitalKeys()->create(['key_value' => "CART-{$suffix}-{$index}"]);
        }

        return $offer;
    }
}
