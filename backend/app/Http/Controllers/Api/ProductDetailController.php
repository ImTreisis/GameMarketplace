<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;

class ProductDetailController extends Controller
{
    public function show(string $slug): JsonResponse
    {
        $product = Product::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->with(['category:id,name,slug', 'platforms:id,name,slug'])
            ->firstOrFail();

        return response()->json([
            'data' => [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'description' => $product->description,
                'image_url' => $product->image_url,
                'rating' => $product->rating,
                'rating_count' => $product->rating_count,
                'release_date' => $product->release_date?->toDateString(),
                'is_preorder' => $product->is_preorder,
                'category' => ['name' => $product->category->name, 'slug' => $product->category->slug],
                'platforms' => $product->platforms
                    ->map(fn ($platform) => ['name' => $platform->name, 'slug' => $platform->slug])
                    ->values(),
            ],
        ]);
    }

    public function offers(string $slug): JsonResponse
    {
        $product = Product::query()
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $offers = $product->offers()
            ->where('is_active', true)
            ->whereHas('seller', fn (Builder $seller) => $seller->where('is_active', true))
            ->whereHas('digitalKeys', fn (Builder $keys) => $keys->whereNull('order_item_id'))
            ->with(['seller:id,name,slug', 'region:id,name,code'])
            ->withCount([
                'digitalKeys as available_keys_count' => fn (Builder $keys) => $keys->whereNull('order_item_id'),
            ])
            ->orderBy('price')
            ->get();

        return response()->json([
            'data' => $offers->map(function ($offer): array {
                $discountPercent = $offer->original_price && (float) $offer->original_price > (float) $offer->price
                    ? (int) round(((float) $offer->original_price - (float) $offer->price) / (float) $offer->original_price * 100)
                    : 0;

                return [
                    'id' => $offer->id,
                    'seller' => ['name' => $offer->seller->name, 'slug' => $offer->seller->slug],
                    'region' => ['name' => $offer->region->name, 'code' => $offer->region->code],
                    'price' => $offer->price,
                    'original_price' => $offer->original_price,
                    'currency' => $offer->currency,
                    'discount_percent' => $discountPercent,
                    'available_keys' => (int) $offer->available_keys_count,
                ];
            })->values(),
        ]);
    }
}
