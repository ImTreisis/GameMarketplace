<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\DigitalKey;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\SellerOffer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function simulate(Request $request): JsonResponse
    {
        $orders = DB::transaction(function () use ($request): Collection {
            $cart = Cart::query()->where('user_id', $request->user()->id)->lockForUpdate()->first();

            if (! $cart) {
                throw ValidationException::withMessages(['cart' => ['Your cart is empty.']]);
            }

            $cartItems = $cart->items()->orderBy('id')->get();

            if ($cartItems->isEmpty()) {
                throw ValidationException::withMessages(['cart' => ['Your cart is empty.']]);
            }

            $offers = SellerOffer::query()
                ->with(['product:id,name,is_active', 'seller:id,name,is_active'])
                ->whereIn('id', $cartItems->pluck('seller_offer_id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');
            $checkoutItems = [];
            $totals = [];

            foreach ($cartItems as $cartItem) {
                /** @var SellerOffer|null $offer */
                $offer = $offers->get($cartItem->seller_offer_id);

                if (! $offer || ! $offer->is_active || ! $offer->product->is_active || ! $offer->seller->is_active) {
                    throw ValidationException::withMessages([
                        'cart' => ['An item in your cart is no longer available. Please review your cart.'],
                    ]);
                }

                $keys = DigitalKey::query()
                    ->where('seller_offer_id', $offer->id)
                    ->whereNull('order_item_id')
                    ->orderBy('id')
                    ->limit($cartItem->quantity)
                    ->lockForUpdate()
                    ->get();

                if ($keys->count() !== $cartItem->quantity) {
                    throw ValidationException::withMessages([
                        'cart' => ["There is not enough stock for {$offer->product->name}. Please review your cart."],
                    ]);
                }

                $currency = $offer->currency;
                $lineTotal = $this->moneyInMinorUnits($offer->price) * $cartItem->quantity;
                $totals[$currency] = ($totals[$currency] ?? 0) + $lineTotal;
                $checkoutItems[] = compact('cartItem', 'offer', 'keys', 'lineTotal');
            }

            $placedAt = now();
            $orders = collect();

            foreach ($totals as $currency => $total) {
                $order = Order::query()->create([
                    'user_id' => $request->user()->id,
                    'order_number' => 'PV-'.now()->format('Ymd').'-'.Str::upper(Str::random(10)),
                    'status' => 'paid',
                    'total_amount' => $this->formatMoney($total),
                    'currency' => $currency,
                    'placed_at' => $placedAt,
                    'paid_at' => $placedAt,
                ]);

                foreach ($checkoutItems as $checkoutItem) {
                    /** @var SellerOffer $offer */
                    $offer = $checkoutItem['offer'];
                    if ($offer->currency !== $currency) {
                        continue;
                    }

                    /** @var OrderItem $orderItem */
                    $orderItem = $order->items()->create([
                        'seller_offer_id' => $offer->id,
                        'product_name' => $offer->product->name,
                        'seller_name' => $offer->seller->name,
                        'unit_price' => $offer->price,
                        'quantity' => $checkoutItem['cartItem']->quantity,
                    ]);

                    /** @var Collection<int, DigitalKey> $keys */
                    $keys = $checkoutItem['keys'];
                    $keys->each(fn (DigitalKey $key) => $key->update([
                        'order_item_id' => $orderItem->id,
                        'assigned_at' => $placedAt,
                    ]));
                }

                $orders->push($order);
            }

            $cart->items()->delete();

            $orders->each(fn (Order $order) => $order->load('items.digitalKeys'));

            return $orders;
        }, attempts: 3);

        return response()->json([
            'data' => $orders->map(fn (Order $order): array => [
                'order_number' => $order->order_number,
                'status' => $order->status,
                'total_amount' => $order->total_amount,
                'currency' => $order->currency,
                'placed_at' => $order->placed_at?->toIso8601String(),
                'items' => $order->items->map(fn (OrderItem $item): array => [
                    'product_name' => $item->product_name,
                    'seller_name' => $item->seller_name,
                    'unit_price' => $item->unit_price,
                    'quantity' => $item->quantity,
                    'digital_keys' => $item->digitalKeys->pluck('key_value')->values(),
                ])->values(),
            ])->values(),
            'message' => 'Simulated payment complete. Your digital keys are ready.',
        ], 201);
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
