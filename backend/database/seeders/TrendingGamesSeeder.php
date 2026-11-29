<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\HomepageSection;
use App\Models\Platform;
use App\Models\Product;
use App\Models\Region;
use App\Models\Seller;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TrendingGamesSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $games = Category::firstOrCreate(['slug' => 'games'], ['name' => 'Games']);
            $pc = Platform::firstOrCreate(['slug' => 'pc'], ['name' => 'PC']);
            $global = Region::firstOrCreate(['code' => 'GLOBAL'], ['name' => 'Global']);
            $uk = Region::firstOrCreate(['code' => 'GB'], ['name' => 'United Kingdom']);
            $direct = Seller::firstOrCreate(['slug' => 'pixelvault-direct'], ['name' => 'PixelVault Direct']);
            $gameGrid = Seller::firstOrCreate(['slug' => 'gamegrid'], ['name' => 'GameGrid']);

            // Keep the retired products and their offers for existing carts and orders.
            Product::query()->where('category_id', $games->id)->whereIn('slug', [
                'starfall-expedition',
                'phantom-circuit',
                'club-architect-2027',
                'driftline-legends',
                'voidfront-first-light',
            ])->update(['is_active' => false]);

            $positions = [];

            foreach (require __DIR__.'/data/trending-games.php' as $game) {
                $product = Product::updateOrCreate(['slug' => $game['slug']], [
                    'category_id' => $games->id,
                    'name' => $game['name'],
                    'description' => $game['description'],
                    'image_url' => null,
                    'rating' => null,
                    'rating_count' => 0,
                    'popularity_score' => 101 - $game['rank'],
                    'release_date' => $game['release_date'],
                    'is_preorder' => $game['release_date'] > today()->toDateString(),
                    'is_active' => true,
                ]);
                $product->platforms()->sync([$pc->id]);
                $positions[$product->id] = ['position' => $game['rank']];

                foreach ([[$direct, $global, $game['global_price']], [$gameGrid, $uk, $game['uk_price']]] as [$seller, $region, $price]) {
                    $offer = $product->offers()->firstOrCreate([
                        'seller_id' => $seller->id,
                        'region_id' => $region->id,
                    ], [
                        'price' => $price,
                        'original_price' => $game['original_price'],
                        'currency' => 'GBP',
                        'is_active' => true,
                    ]);

                    for ($number = 1; $number <= 2; $number++) {
                        $key = sprintf('DEMO-%s-%s-%04d', Str::upper($product->slug), Str::upper($seller->slug), $number);
                        $offer->digitalKeys()->firstOrCreate(['key_value' => $key]);
                    }
                }
            }

            $trending = HomepageSection::updateOrCreate(['slug' => 'best-sellers'], [
                'section_type' => 'curated_products',
                'title' => 'Top Trending Games',
                'sort_order' => 2,
                'item_limit' => count($positions),
                'is_enabled' => true,
            ]);
            $trending->products()->sync($positions);

            $recommended = HomepageSection::where('slug', 'recommended')->first();
            $recommended?->products()->sync(array_slice($positions, 0, 2, preserve_keys: true));

            $featured = HomepageSection::firstOrCreate(['slug' => 'featured'], [
                'section_type' => 'hero_carousel',
                'title' => 'Featured Promotions',
                'sort_order' => 1,
                'item_limit' => 5,
            ]);
            $featured->banners()->updateOrCreate(['slug' => 'frontier-week'], [
                'headline' => 'Top trending PC games',
                'subheading' => 'Steam UK chart snapshot · 29 Nov 2026 · Demo offers',
                'image_url' => 'https://placehold.co/1400x420/302249/FFFFFF?text=Top%20Trending%20Games',
                'target_url' => '#section-best-sellers',
                'sort_order' => 1,
                'starts_at' => null,
                'ends_at' => null,
                'is_active' => true,
            ]);
        });
    }
}
