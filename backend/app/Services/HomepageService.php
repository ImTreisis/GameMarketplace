<?php

namespace App\Services;

use App\Models\Category;
use App\Models\HomepageSection;
use App\Models\Platform;
use App\Models\Product;
use App\Models\PromotionalBanner;
use App\Models\SellerOffer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\Collection;

class HomepageService
{
    public function getHomepage(): array
    {
        $sections = HomepageSection::query()
            ->where('is_enabled', true)
            ->orderBy('sort_order')
            ->get()
            ->map(fn (HomepageSection $section) => [
                'id' => $section->id,
                'slug' => $section->slug,
                'type' => $section->section_type,
                'title' => $section->title,
                'items' => $this->itemsFor($section),
            ])
            ->values();

        return [
            'announcement' => $this->activeBanners()
                ->whereNotNull('subheading')
                ->orderBy('sort_order')
                ->value('subheading'),
            'navigation' => [
                'platforms' => Platform::query()
                    ->whereHas('products', fn (Builder $query) => $query->where('is_active', true))
                    ->orderBy('name')
                    ->get(['name', 'slug']),
                'categories' => Category::query()
                    ->whereHas('products', fn (Builder $query) => $query->where('is_active', true))
                    ->orderBy('name')
                    ->get(['name', 'slug']),
            ],
            'sections' => $sections,
        ];
    }

    private function itemsFor(HomepageSection $section): array
    {
        return match ($section->section_type) {
            'hero_carousel' => $this->bannerItems($section),
            'best_sellers' => $this->productItems(
                $section,
                Product::query()->orderByDesc('popularity_score'),
            ),
            'latest_games' => $this->productItems(
                $section,
                Product::query()
                    ->whereHas('category', fn (Builder $query) => $query->where('slug', 'games'))
                    ->where('is_preorder', false)
                    ->orderByRaw('release_date DESC NULLS LAST')
                    ->orderByDesc('id'),
            ),
            'deals' => $this->productItems(
                $section,
                Product::query()
                    ->whereHas('offers', fn (Builder $query) => $query
                        ->where('is_active', true)
                        ->whereNotNull('original_price')
                        ->whereColumn('original_price', '>', 'price'))
                    ->orderByDesc('popularity_score'),
                dealsOnly: true,
            ),
            'gift_cards' => $this->productItems(
                $section,
                Product::query()
                    ->whereHas('category', fn (Builder $query) => $query->where('slug', 'gift-cards'))
                    ->orderByDesc('popularity_score'),
            ),
            'memberships' => $this->productItems(
                $section,
                Product::query()
                    ->whereHas('category', fn (Builder $query) => $query->where('slug', 'memberships'))
                    ->orderByDesc('popularity_score'),
            ),
            'pre_orders' => $this->productItems(
                $section,
                Product::query()->where('is_preorder', true)->orderBy('release_date'),
            ),
            'curated_products' => $this->curatedProducts($section),
            default => [],
        };
    }

    private function bannerItems(HomepageSection $section): array
    {
        return $this->activeBanners()
            ->where('homepage_section_id', $section->id)
            ->orderBy('sort_order')
            ->limit($section->item_limit)
            ->get()
            ->map(fn (PromotionalBanner $banner) => [
                'id' => $banner->id,
                'headline' => $banner->headline,
                'subheading' => $banner->subheading,
                'image_url' => $banner->image_url,
                'target_url' => $banner->target_url,
            ])
            ->all();
    }

    private function activeBanners(): Builder
    {
        return PromotionalBanner::query()
            ->where('is_active', true)
            ->where(fn (Builder $query) => $query->whereNull('starts_at')->orWhere('starts_at', '<=', now()))
            ->where(fn (Builder $query) => $query->whereNull('ends_at')->orWhere('ends_at', '>=', now()));
    }

    private function productItems(HomepageSection $section, Builder $query, bool $dealsOnly = false): array
    {
        $products = $this->withMarketplaceRelations($query)
            ->where('is_active', true)
            ->whereHas('offers', fn (Builder $offers) => $offers
                ->where('is_active', true)
                ->whereHas('digitalKeys', fn (Builder $keys) => $keys->whereNull('order_item_id')))
            ->limit($dealsOnly ? $section->item_limit * 3 : $section->item_limit)
            ->get();

        return $this->formatProducts($products, $section->item_limit, $dealsOnly);
    }

    private function curatedProducts(HomepageSection $section): array
    {
        $products = $section->products()
            ->where('products.is_active', true)
            ->whereHas('offers', fn (Builder $offers) => $offers
                ->where('is_active', true)
                ->whereHas('digitalKeys', fn (Builder $keys) => $keys->whereNull('order_item_id')))
            ->with($this->marketplaceRelations())
            ->orderByPivot('position')
            ->limit($section->item_limit)
            ->get();

        return $this->formatProducts($products, $section->item_limit);
    }

    private function withMarketplaceRelations(Builder $query): Builder
    {
        return $query->with($this->marketplaceRelations());
    }

    private function marketplaceRelations(): array
    {
        return [
            'category:id,name,slug',
            'platforms:id,name,slug',
            'offers' => function (Relation $offers): void {
                $offers
                    ->where('is_active', true)
                    ->with(['seller:id,name,slug', 'region:id,name,code'])
                    ->withCount([
                        'digitalKeys as available_keys_count' => fn (Builder $keys) => $keys->whereNull('order_item_id'),
                    ])
                    ->orderBy('price');
            },
        ];
    }

    private function formatProducts(Collection $products, int $limit, bool $dealsOnly = false): array
    {
        $formatted = $products
            ->map(function (Product $product) use ($dealsOnly): ?array {
                $offers = $product->offers
                    ->filter(fn (SellerOffer $offer) => $offer->available_keys_count > 0);

                if ($dealsOnly) {
                    $offers = $offers->filter(fn (SellerOffer $offer) => $this->discountPercent($offer) > 0);
                    $offer = $offers
                        ->sortBy(fn (SellerOffer $candidate) => [-$this->discountPercent($candidate), (float) $candidate->price])
                        ->first();
                } else {
                    $offer = $offers->sortBy('price')->first();
                }

                if (! $offer) {
                    return null;
                }

                return [
                    'id' => $product->id,
                    'name' => $product->name,
                    'slug' => $product->slug,
                    'description' => $product->description,
                    'image_url' => $product->image_url,
                    'rating' => $product->rating,
                    'rating_count' => $product->rating_count,
                    'category' => [
                        'name' => $product->category->name,
                        'slug' => $product->category->slug,
                    ],
                    'platforms' => $product->platforms
                        ->map(fn (Platform $platform) => ['name' => $platform->name, 'slug' => $platform->slug])
                        ->values(),
                    'offer' => [
                        'id' => $offer->id,
                        'seller' => $offer->seller->name,
                        'region' => $offer->region->name,
                        'price' => $offer->price,
                        'original_price' => $offer->original_price,
                        'currency' => $offer->currency,
                        'discount_percent' => $this->discountPercent($offer),
                        'available_keys' => $offer->available_keys_count,
                    ],
                ];
            })
            ->filter();

        if ($dealsOnly) {
            $formatted = $formatted->sortBy(fn (array $product) => [
                -$product['offer']['discount_percent'],
                (float) $product['offer']['price'],
            ]);
        }

        return $formatted->take($limit)->values()->all();
    }

    private function discountPercent(SellerOffer $offer): int
    {
        if ($offer->original_price === null || (float) $offer->original_price <= (float) $offer->price) {
            return 0;
        }

        return (int) round(((float) $offer->original_price - (float) $offer->price) / (float) $offer->original_price * 100);
    }
}
