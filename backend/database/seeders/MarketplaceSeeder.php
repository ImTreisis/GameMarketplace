<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\DigitalKey;
use App\Models\HomepageSection;
use App\Models\Platform;
use App\Models\Product;
use App\Models\PromotionalBanner;
use App\Models\Region;
use App\Models\Seller;
use App\Models\SellerOffer;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class MarketplaceSeeder extends Seeder
{
    public function run(): void
    {
        $categories = collect([
            ['name' => 'Games', 'slug' => 'games', 'description' => 'Downloadable PC and console games.'],
            ['name' => 'Gift Cards', 'slug' => 'gift-cards', 'description' => 'Digital wallet top-ups and store credit.'],
            ['name' => 'Memberships', 'slug' => 'memberships', 'description' => 'Gaming subscriptions and membership time.'],
        ])->mapWithKeys(function (array $attributes) {
            $category = Category::updateOrCreate(['slug' => $attributes['slug']], $attributes);

            return [$category->slug => $category];
        });

        $platforms = collect([
            ['name' => 'PC', 'slug' => 'pc'],
            ['name' => 'PlayStation 5', 'slug' => 'playstation-5'],
            ['name' => 'Xbox Series X|S', 'slug' => 'xbox-series'],
            ['name' => 'Nintendo Switch', 'slug' => 'nintendo-switch'],
        ])->mapWithKeys(function (array $attributes) {
            $platform = Platform::updateOrCreate(['slug' => $attributes['slug']], $attributes);

            return [$platform->slug => $platform];
        });

        $regions = collect([
            ['name' => 'Global', 'code' => 'GLOBAL'],
            ['name' => 'United Kingdom', 'code' => 'GB'],
            ['name' => 'Europe', 'code' => 'EU'],
            ['name' => 'North America', 'code' => 'NA'],
        ])->mapWithKeys(function (array $attributes) {
            $region = Region::updateOrCreate(['code' => $attributes['code']], $attributes);

            return [$region->code => $region];
        });

        $sellers = collect([
            ['name' => 'PixelVault Direct', 'slug' => 'pixelvault-direct'],
            ['name' => 'Northstar Keys', 'slug' => 'northstar-keys'],
            ['name' => 'GameGrid', 'slug' => 'gamegrid'],
        ])->mapWithKeys(function (array $attributes) {
            $seller = Seller::updateOrCreate(['slug' => $attributes['slug']], $attributes);

            return [$seller->slug => $seller];
        });

        $productData = [
            [
                'name' => 'Starfall Expedition', 'slug' => 'starfall-expedition', 'category' => 'games',
                'description' => 'Explore a distant frontier, build a crew, and chart a route through an unknown star system.',
                'image_url' => 'https://placehold.co/600x900/272343/FFFFFF?text=Starfall%20Expedition',
                'rating' => 4.80, 'rating_count' => 1840, 'popularity_score' => 98,
                'release_date' => '2026-10-14', 'is_preorder' => false,
                'platforms' => ['pc', 'playstation-5', 'xbox-series'],
            ],
            [
                'name' => 'Phantom Circuit', 'slug' => 'phantom-circuit', 'category' => 'games',
                'description' => 'Race through a neon city where every shortcut carries a risk.',
                'image_url' => 'https://placehold.co/600x900/292045/FFFFFF?text=Phantom%20Circuit',
                'rating' => 4.55, 'rating_count' => 972, 'popularity_score' => 91,
                'release_date' => '2026-08-20', 'is_preorder' => false,
                'platforms' => ['pc', 'playstation-5'],
            ],
            [
                'name' => 'Club Architect 2027', 'slug' => 'club-architect-2027', 'category' => 'games',
                'description' => 'Build a football club from the training ground to the top division.',
                'image_url' => 'https://placehold.co/600x900/242946/FFFFFF?text=Club%20Architect%202027',
                'rating' => 4.62, 'rating_count' => 731, 'popularity_score' => 87,
                'release_date' => '2026-11-12', 'is_preorder' => false,
                'platforms' => ['pc'],
            ],
            [
                'name' => 'Driftline Legends', 'slug' => 'driftline-legends', 'category' => 'games',
                'description' => 'Tune a garage of street cars and compete in night races across the coast.',
                'image_url' => 'https://placehold.co/600x900/33203F/FFFFFF?text=Driftline%20Legends',
                'rating' => 4.31, 'rating_count' => 612, 'popularity_score' => 79,
                'release_date' => '2026-05-08', 'is_preorder' => false,
                'platforms' => ['pc', 'playstation-5', 'xbox-series'],
            ],
            [
                'name' => 'Voidfront: First Light', 'slug' => 'voidfront-first-light', 'category' => 'games',
                'description' => 'Lead a small exploration crew into a newly discovered region of space.',
                'image_url' => 'https://placehold.co/600x900/202745/FFFFFF?text=Voidfront%20First%20Light',
                'rating' => 4.40, 'rating_count' => 98, 'popularity_score' => 75,
                'release_date' => '2027-04-30', 'is_preorder' => true,
                'platforms' => ['pc', 'playstation-5'],
            ],
            [
                'name' => 'PixelVault Gift Card £25', 'slug' => 'pixelvault-gift-card-25', 'category' => 'gift-cards',
                'description' => 'A digital £25 balance for the PixelVault demo marketplace.',
                'image_url' => 'https://placehold.co/600x900/322045/FFFFFF?text=Gift%20Card%20%C2%A325',
                'rating' => null, 'rating_count' => 0, 'popularity_score' => 82,
                'release_date' => null, 'is_preorder' => false, 'platforms' => [],
            ],
            [
                'name' => 'PixelVault Gift Card £50', 'slug' => 'pixelvault-gift-card-50', 'category' => 'gift-cards',
                'description' => 'A digital £50 balance for the PixelVault demo marketplace.',
                'image_url' => 'https://placehold.co/600x900/322045/FFFFFF?text=Gift%20Card%20%C2%A350',
                'rating' => null, 'rating_count' => 0, 'popularity_score' => 76,
                'release_date' => null, 'is_preorder' => false, 'platforms' => [],
            ],
            [
                'name' => 'Arcade Pass: 3 Months', 'slug' => 'arcade-pass-3-months', 'category' => 'memberships',
                'description' => 'Three months of access to the PixelVault sample arcade library.',
                'image_url' => 'https://placehold.co/600x900/302044/FFFFFF?text=Arcade%20Pass',
                'rating' => 4.20, 'rating_count' => 216, 'popularity_score' => 70,
                'release_date' => null, 'is_preorder' => false, 'platforms' => ['pc', 'xbox-series'],
            ],
            [
                'name' => 'Cloud Play Premium: 1 Month', 'slug' => 'cloud-play-premium-1-month', 'category' => 'memberships',
                'description' => 'One month of the PixelVault sample cloud play membership.',
                'image_url' => 'https://placehold.co/600x900/292348/FFFFFF?text=Cloud%20Play',
                'rating' => 4.05, 'rating_count' => 134, 'popularity_score' => 64,
                'release_date' => null, 'is_preorder' => false, 'platforms' => ['pc'],
            ],
        ];

        $products = collect();
        foreach ($productData as $attributes) {
            $product = Product::updateOrCreate(
                ['slug' => $attributes['slug']],
                [
                    'category_id' => $categories[$attributes['category']]->id,
                    'name' => $attributes['name'],
                    'description' => $attributes['description'],
                    'image_url' => $attributes['image_url'],
                    'rating' => $attributes['rating'],
                    'rating_count' => $attributes['rating_count'],
                    'popularity_score' => $attributes['popularity_score'],
                    'is_preorder' => $attributes['is_preorder'],
                    'release_date' => $attributes['release_date'],
                    'is_active' => true,
                ],
            );

            $platformIds = collect($attributes['platforms'])->map(fn (string $slug) => $platforms[$slug]->id);
            $product->platforms()->sync($platformIds);
            $products->put($product->slug, $product);
        }

        $offerData = [
            ['product' => 'starfall-expedition', 'seller' => 'pixelvault-direct', 'region' => 'GLOBAL', 'price' => '49.99', 'original' => '59.99'],
            ['product' => 'starfall-expedition', 'seller' => 'northstar-keys', 'region' => 'GLOBAL', 'price' => '47.49', 'original' => '59.99'],
            ['product' => 'starfall-expedition', 'seller' => 'gamegrid', 'region' => 'GB', 'price' => '45.99', 'original' => '54.99'],
            ['product' => 'phantom-circuit', 'seller' => 'pixelvault-direct', 'region' => 'GLOBAL', 'price' => '36.99', 'original' => '44.99'],
            ['product' => 'phantom-circuit', 'seller' => 'northstar-keys', 'region' => 'EU', 'price' => '34.49', 'original' => '44.99'],
            ['product' => 'club-architect-2027', 'seller' => 'pixelvault-direct', 'region' => 'GB', 'price' => '32.99', 'original' => '39.99'],
            ['product' => 'club-architect-2027', 'seller' => 'gamegrid', 'region' => 'GB', 'price' => '30.99', 'original' => '39.99'],
            ['product' => 'driftline-legends', 'seller' => 'northstar-keys', 'region' => 'GLOBAL', 'price' => '28.99', 'original' => '34.99'],
            ['product' => 'voidfront-first-light', 'seller' => 'pixelvault-direct', 'region' => 'GLOBAL', 'price' => '54.99', 'original' => '59.99'],
            ['product' => 'pixelvault-gift-card-25', 'seller' => 'pixelvault-direct', 'region' => 'GB', 'price' => '25.00', 'original' => null],
            ['product' => 'pixelvault-gift-card-50', 'seller' => 'pixelvault-direct', 'region' => 'GB', 'price' => '50.00', 'original' => null],
            ['product' => 'pixelvault-gift-card-50', 'seller' => 'northstar-keys', 'region' => 'GLOBAL', 'price' => '48.99', 'original' => '50.00'],
            ['product' => 'arcade-pass-3-months', 'seller' => 'pixelvault-direct', 'region' => 'GLOBAL', 'price' => '19.99', 'original' => '24.99'],
            ['product' => 'cloud-play-premium-1-month', 'seller' => 'gamegrid', 'region' => 'EU', 'price' => '8.49', 'original' => '9.99'],
        ];

        foreach ($offerData as $offerIndex => $attributes) {
            $offer = SellerOffer::updateOrCreate(
                [
                    'product_id' => $products[$attributes['product']]->id,
                    'seller_id' => $sellers[$attributes['seller']]->id,
                    'region_id' => $regions[$attributes['region']]->id,
                ],
                [
                    'price' => $attributes['price'],
                    'original_price' => $attributes['original'],
                    'currency' => 'GBP',
                    'is_active' => true,
                ],
            );

            $productCode = Str::upper(Str::replace('-', '', $attributes['product']));
            $sellerCode = Str::upper(Str::replace('-', '', $attributes['seller']));
            for ($keyNumber = 1; $keyNumber <= 2; $keyNumber++) {
                $keyValue = sprintf('DEMO-%s-%s-%04d', $productCode, $sellerCode, $keyNumber);
                DigitalKey::firstOrCreate(
                    ['key_value' => $keyValue],
                    ['seller_offer_id' => $offer->id],
                );
            }
        }

        $sectionData = [
            ['slug' => 'featured', 'section_type' => 'hero_carousel', 'title' => 'Featured Promotions', 'sort_order' => 1, 'item_limit' => 5],
            ['slug' => 'best-sellers', 'section_type' => 'best_sellers', 'title' => 'Best Sellers', 'sort_order' => 2, 'item_limit' => 8],
            ['slug' => 'latest-games', 'section_type' => 'latest_games', 'title' => 'Latest Games', 'sort_order' => 3, 'item_limit' => 8],
            ['slug' => 'special-deals', 'section_type' => 'deals', 'title' => 'Special Deals', 'sort_order' => 4, 'item_limit' => 8],
            ['slug' => 'gift-cards', 'section_type' => 'gift_cards', 'title' => 'Gift Cards', 'sort_order' => 5, 'item_limit' => 8],
            ['slug' => 'memberships', 'section_type' => 'memberships', 'title' => 'Gaming Memberships', 'sort_order' => 6, 'item_limit' => 8],
            ['slug' => 'pre-orders', 'section_type' => 'pre_orders', 'title' => 'Pre-orders', 'sort_order' => 7, 'item_limit' => 8],
            ['slug' => 'recommended', 'section_type' => 'curated_products', 'title' => 'Recommended for You', 'sort_order' => 8, 'item_limit' => 8],
        ];

        $sections = collect($sectionData)->mapWithKeys(function (array $attributes) {
            $section = HomepageSection::updateOrCreate(
                ['slug' => $attributes['slug']],
                $attributes + ['is_enabled' => true],
            );

            return [$section->slug => $section];
        });

        $sections['recommended']->products()->sync([
            $products['starfall-expedition']->id => ['position' => 1],
            $products['driftline-legends']->id => ['position' => 2],
        ]);

        foreach ([
            [
                'slug' => 'frontier-week',
                'headline' => 'Find your next frontier',
                'subheading' => 'Explore this week’s featured digital adventures.',
                'image_url' => 'https://placehold.co/1400x420/302249/FFFFFF?text=Frontier%20Week',
                'target_url' => '/store?category=games',
                'sort_order' => 1,
            ],
            [
                'slug' => 'wallet-top-ups',
                'headline' => 'A little more playtime',
                'subheading' => 'Browse digital credit for your next game night.',
                'image_url' => 'https://placehold.co/1400x420/382145/FFFFFF?text=Wallet%20Top-Ups',
                'target_url' => '/store?category=gift-cards',
                'sort_order' => 2,
            ],
        ] as $banner) {
            PromotionalBanner::updateOrCreate(
                ['slug' => $banner['slug']],
                $banner + [
                    'homepage_section_id' => $sections['featured']->id,
                    'starts_at' => null,
                    'ends_at' => null,
                    'is_active' => true,
                ],
            );
        }
    }
}
