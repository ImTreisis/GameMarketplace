<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\SellerOffer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CartController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $cart = $request->user()->cart()->firstOrCreate([]);

        return response()->json($this->cartData($cart));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'seller_offer_id' => ['required', 'integer', 'exists:seller_offers,id'],
            'quantity' => ['sometimes', 'integer', 'min:1', 'max:99'],
        ]);
        $quantity = $validated['quantity'] ?? 1;
        $offer = $this->findPurchasableOffer((int) $validated['seller_offer_id']);
        $cart = $request->user()->cart()->firstOrCreate([]);

        DB::transaction(function () use ($cart, $offer, $quantity): void {
            Cart::query()->whereKey($cart->id)->lockForUpdate()->firstOrFail();
            $item = $cart->items()->where('seller_offer_id', $offer->id)->lockForUpdate()->first();
            $newQuantity = ($item?->quantity ?? 0) + $quantity;

            if ($newQuantity > $offer->available_keys_count || $newQuantity > 99) {
                throw ValidationException::withMessages([
                    'quantity' => ['The requested quantity exceeds the current available stock.'],
                ]);
            }

            if ($item) {
                $item->update(['quantity' => $newQuantity]);
            } else {
                $cart->items()->create(['seller_offer_id' => $offer->id, 'quantity' => $newQuantity]);
            }
        });

        return response()->json($this->cartData($cart->fresh()), 201);
    }

    public function update(Request $request, string $item): JsonResponse
    {
        $validated = $request->validate(['quantity' => ['required', 'integer', 'min:1', 'max:99']]);
        $cart = DB::transaction(function () use ($request, $item, $validated): Cart {
            $cart = $request->user()->cart()->lockForUpdate()->firstOrFail();
            $cartItem = $this->findCartItem($cart, $item);
            $offer = $this->findPurchasableOffer($cartItem->seller_offer_id);

            if ($validated['quantity'] > $offer->available_keys_count) {
                throw ValidationException::withMessages([
                    'quantity' => ['The requested quantity exceeds the current available stock.'],
                ]);
            }

            $cartItem->update(['quantity' => $validated['quantity']]);

            return $cart;
        });

        return response()->json($this->cartData($cart));
    }

    public function destroy(Request $request, string $item): JsonResponse
    {
        $cart = DB::transaction(function () use ($request, $item): Cart {
            $cart = $request->user()->cart()->lockForUpdate()->firstOrFail();
            $this->findCartItem($cart, $item)->delete();

            return $cart;
        });

        return response()->json($this->cartData($cart));
    }

    private function findCartItem(Cart $cart, string $item): CartItem
    {
        $itemId = filter_var($item, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        abort_if($itemId === false, 404);

        return $cart->items()->findOrFail($itemId);
    }

    private function findPurchasableOffer(int $offerId): SellerOffer
    {
        $offer = SellerOffer::query()
            ->whereKey($offerId)
            ->with(['product:id,name,slug,image_url,is_active', 'seller:id,name,slug,is_active', 'region:id,name,code'])
            ->withCount([
                'digitalKeys as available_keys_count' => fn (Builder $keys) => $keys->whereNull('order_item_id'),
            ])
            ->firstOrFail();

        if (! $offer->is_active || ! $offer->product->is_active || ! $offer->seller->is_active || $offer->available_keys_count < 1) {
            throw ValidationException::withMessages([
                'seller_offer_id' => ['This offer is no longer available. Refresh the product page and choose another offer.'],
            ]);
        }

        return $offer;
    }

    /** @return array{data: array<int, array<string, mixed>>, meta: array<string, mixed>} */
    private function cartData(Cart $cart): array
    {
        $items = $cart->items()
            ->with(['sellerOffer' => function (BelongsTo $offer): void {
                $offer->with(['product:id,name,slug,image_url,is_active', 'seller:id,name,slug,is_active', 'region:id,name,code'])
                    ->withCount([
                        'digitalKeys as available_keys_count' => fn (Builder $keys) => $keys->whereNull('order_item_id'),
                    ]);
            }])
            ->orderBy('id')
            ->get();
        $totals = [];
        $itemCount = 0;

        $data = $items->map(function (CartItem $item) use (&$totals, &$itemCount): array {
            $offer = $item->sellerOffer;
            $product = $offer->product;
            $seller = $offer->seller;
            $canSell = $offer->is_active && $product->is_active && $seller->is_active;
            $availableQuantity = $canSell ? (int) $offer->available_keys_count : 0;
            $currency = $offer->currency;
            $lineTotal = $this->formatMoney($this->moneyInMinorUnits($offer->price) * $item->quantity);
            $totals[$currency] = $this->formatMoney(
                ($this->moneyInMinorUnits($totals[$currency] ?? '0.00'))
                + ($this->moneyInMinorUnits($offer->price) * $item->quantity),
            );
            $itemCount += $item->quantity;

            return [
                'id' => $item->id,
                'seller_offer_id' => $offer->id,
                'quantity' => $item->quantity,
                'available_quantity' => $availableQuantity,
                'is_available' => $availableQuantity >= $item->quantity,
                'unit_price' => $offer->price,
                'line_total' => $lineTotal,
                'currency' => $currency,
                'product' => [
                    'name' => $product->name,
                    'slug' => $product->slug,
                    'image_url' => $product->image_url,
                ],
                'seller' => ['name' => $seller->name, 'slug' => $seller->slug],
                'region' => ['name' => $offer->region->name, 'code' => $offer->region->code],
            ];
        })->values()->all();

        return [
            'data' => $data,
            'meta' => [
                'item_count' => $itemCount,
                'totals' => (object) $totals,
            ],
        ];
    }

    private function moneyInMinorUnits(string $amount): int
    {
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '0');

        return ((int) $whole * 100) + (int) str_pad($fraction, 2, '0');
    }

    private function formatMoney(int $amount): string
    {
        return sprintf('%d.%02d', intdiv($amount, 100), $amount % 100);
    }
}
