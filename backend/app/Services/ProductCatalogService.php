<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Platform;
use App\Models\Product;
use App\Models\Region;
use App\Models\SellerOffer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

class ProductCatalogService
{
    public function paginate(array $filters): array
    {
        $products = Product::query()
            ->where('is_active', true)
            ->when($filters['category'] ?? null, fn (Builder $query, string $slug) => $query->whereHas(
                'category', fn (Builder $category) => $category->where('slug', $slug),
            ))
            ->when($filters['platform'] ?? null, fn (Builder $query, string $slug) => $query->whereHas(
                'platforms', fn (Builder $platform) => $platform->where('slug', $slug),
            ))
            ->whereHas('offers', fn (Builder $offers) => $this->applyOfferFilters($offers, $filters))
            ->withMin([
                'offers as catalog_price' => fn (Builder $offers) => $this->applyOfferFilters($offers, $filters),
            ], 'price')
            ->with([
                'category:id,name,slug',
                'platforms:id,name,slug',
                'offers' => function (Relation $offers) use ($filters): void {
                    $this->applyOfferFilters($offers, $filters)
                        ->with(['seller:id,name,slug', 'region:id,name,code'])
                        ->withCount([
                            'digitalKeys as available_keys_count' => fn (Builder $keys) => $keys->whereNull('order_item_id'),
                        ])
                        ->orderBy('price');
                },
            ]);

        if (! empty($filters['q'])) {
            $this->applySearch($products, $filters['q']);
        }

        $this->applySort($products, $filters);

        /** @var LengthAwarePaginator $page */
        $page = $products->paginate(
            $filters['per_page'] ?? 12,
            ['*'],
            'page',
            $filters['page'] ?? 1,
        );

        return [
            'data' => $this->formatProducts($page->getCollection()),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
            ],
        ];
    }

    public function filters(): array
    {
        return [
            'categories' => Category::query()->orderBy('name')->get(['name', 'slug']),
            'platforms' => Platform::query()->orderBy('name')->get(['name', 'slug']),
            'regions' => Region::query()->orderBy('name')->get(['name', 'code']),
        ];
    }

    private function applyOfferFilters(Builder|Relation $offers, array $filters): Builder|Relation
    {
        return $offers
            ->where('is_active', true)
            ->whereHas('digitalKeys', fn (Builder $keys) => $keys->whereNull('order_item_id'))
            ->when($filters['region'] ?? null, fn ($query, string $code) => $query->whereHas(
                'region', fn (Builder $region) => $region->where('code', $code),
            ))
            ->when($filters['min_price'] ?? null, fn ($query, string|int|float $price) => $query->where('price', '>=', $price))
            ->when($filters['max_price'] ?? null, fn ($query, string|int|float $price) => $query->where('price', '<=', $price));
    }

    private function applySearch(Builder $products, string $term): void
    {
        $tokens = preg_split('/[^a-z0-9]+/i', $term, -1, PREG_SPLIT_NO_EMPTY);
        $acronym = count($tokens) === 1 && strlen($term) <= 8 ? strtolower($term) : null;

        $products->where(function (Builder $query) use ($term, $acronym): void {
            $query->whereRaw('lower(products.name) LIKE lower(?)', ["%{$term}%"])
                ->orWhereRaw('lower(products.name) % lower(?)', [$term]);

            if ($acronym !== null && strlen($acronym) >= 2) {
                $query->orWhereRaw("(
                    SELECT string_agg(left(parts.token, 1), '' ORDER BY parts.position)
                    FROM regexp_split_to_table(lower(products.name), '[^[:alnum:]]+') WITH ORDINALITY AS parts(token, position)
                ) = ?", [$acronym]);
            }
        });
    }

    private function applySort(Builder $products, array $filters): void
    {
        $sort = $filters['sort'] ?? (! empty($filters['q']) ? 'relevance' : 'popular');

        match ($sort) {
            'price_asc' => $products->orderBy('catalog_price')->orderBy('products.id'),
            'price_desc' => $products->orderByDesc('catalog_price')->orderBy('products.id'),
            'newest' => $products->orderByRaw('products.release_date DESC NULLS LAST')->orderByDesc('products.id'),
            'relevance' => ! empty($filters['q'])
                ? $products
                    ->orderByRaw('CASE WHEN lower(products.name) = lower(?) THEN 0 WHEN products.name ILIKE ? THEN 1 ELSE 2 END', [
                        $filters['q'], "{$filters['q']}%",
                    ])
                    ->orderByRaw('similarity(lower(products.name), lower(?)) DESC', [$filters['q']])
                    ->orderByDesc('products.popularity_score')
                : $products->orderByDesc('products.popularity_score'),
            default => $products->orderByDesc('products.popularity_score')->orderByDesc('products.id'),
        };
    }

    private function formatProducts(Collection $products): array
    {
        return $products->map(function (Product $product): array {
            /** @var SellerOffer $offer */
            $offer = $product->offers->first();
            $discount = $offer->original_price && (float) $offer->original_price > (float) $offer->price
                ? (int) round(((float) $offer->original_price - (float) $offer->price) / (float) $offer->original_price * 100)
                : 0;

            return [
                'id' => $product->id,
                'name' => $product->name,
                'slug' => $product->slug,
                'description' => $product->description,
                'image_url' => $product->image_url,
                'rating' => $product->rating,
                'rating_count' => $product->rating_count,
                'category' => ['name' => $product->category->name, 'slug' => $product->category->slug],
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
                    'discount_percent' => $discount,
                    'available_keys' => (int) $offer->available_keys_count,
                ],
            ];
        })->all();
    }
}
