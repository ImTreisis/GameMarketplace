# Database Design

PostgreSQL is the source of truth for marketplace content and purchases. Laravel migrations define the schema; Eloquent models describe how application code navigates between rows. Prices use fixed-precision `decimal(10, 2)` columns, so money is not stored in imprecise floating-point values.

## Tables

Laravel's starter migrations also create `users`, `password_reset_tokens`, `sessions`, `cache`, and `jobs`. The marketplace migrations add these tables:

| Table | Stores | Relationships and rules |
| --- | --- | --- |
| `categories` | Games, gift cards, memberships | One category has many products; `slug` is unique |
| `platforms` | PC, PlayStation, Xbox, and Nintendo platform names | Many-to-many with products through `product_platform` |
| `regions` | Global, UK, Europe, and North America availability labels | One region has many seller offers |
| `sellers` | Marketplace seller names and active state | One seller has many offers |
| `products` | Product name, slug, description, image URL, rating, popularity, preorder flag, and release date | Belongs to one category; has many offers; many-to-many with platforms |
| `product_platform` | One product/platform pairing per row | Composite primary key prevents duplicate pairings |
| `seller_offers` | One seller's price for a product in one region | Belongs to one product, seller, and region; one combination per product/seller/region |
| `carts` | One active cart per user | `user_id` is unique; belongs to one user |
| `cart_items` | Selected offer and quantity in a cart | Duplicate offer lines in one cart are prevented by a unique constraint |
| `orders` | Owner, order number, status, currency, total, and order/payment dates | One user has many orders; each order total is denominated in its stored currency |
| `order_items` | Purchased offer and snapshots of product name, seller name, unit price, and quantity | Belongs to one order and one seller offer; can receive multiple keys when quantity is greater than one |
| `digital_keys` | Unique dummy key and optional order-item assignment | Belongs to one seller offer; `order_item_id = null` means available |
| `homepage_sections` | Section type, title, enabled state, order, and item limit | Backend uses the section type to choose the appropriate query |
| `homepage_section_products` | Manually curated products and their order within a section | Many-to-many join between sections and products |
| `promotional_banners` | Banner headline, image, link, active dates, and order | Can belong to a homepage section; date and active state determine whether it should display |

## Why regions belong to offers

Region availability can differ between sellers. For example, one seller can offer a product globally while another seller's offer is UK-only. A region therefore belongs to `seller_offers`; a product's available regions can be derived through its offers. This avoids a separate product-region row claiming availability that no seller actually offers.

## Relationships, using the seeded data

- **One-to-many:** `Games` has many products, including `Cyberpunk 2077`. Each product belongs to one category.
- **Many-to-many:** The Steam chart snapshot links each selected game to PC. The `product_platform` table supports multiple platform rows per product.
- **One-to-many:** `Cyberpunk 2077` has demo offers from PixelVault Direct and GameGrid. Each offer belongs to one seller and one region and stores its own price.
- **One-to-many:** a user's cart has cart items; each cart item points to the selected seller offer.
- **One-to-many:** a user has orders, and each order has order items. An order item stores purchase-time name and price snapshots so later catalog edits do not change order history.
- **Digital key inventory:** an unassigned `digital_keys` row is available stock. Assigning it sets its one `order_item_id`; the row cannot be assigned to two order items. Checkout will also lock inventory rows inside a transaction to avoid concurrent sales.
- **Configurable homepage:** a section row controls its title, visibility, order, and item limit. Section types such as `best_sellers`, `deals`, and `gift_cards` are intended to select backend queries. Curated sections use `homepage_section_products`, and hero content uses active `promotional_banners`.

## Data integrity

- Foreign keys prevent references to missing categories, products, sellers, regions, carts, or orders.
- Unique constraints protect product/category/platform/seller slugs, user email, order number, key values, and repeated offer combinations.
- Deleting a product, seller, or region that has active offers is restricted. Cart entries cascade when a cart is removed; product/platform and section/product links cascade when either side is removed.
- A discount is derived from `original_price` and `price`; it is not stored as a second potentially inconsistent percentage.
- Available stock is counted from unassigned digital-key rows instead of a separate counter that could drift out of sync.
- Checkout locks unassigned keys and assigns them to order items in the same transaction that creates the order, preventing duplicate delivery and partial orders.
- `php artisan db:seed` is safe to rerun: reference records and products are upserted, demo keys are inserted once, and the curated section list is synchronized.

## Seed data

`MarketplaceSeeder` installs the sample gift cards, memberships, and homepage configuration. It also calls `TrendingGamesSeeder`, which loads the eight highest-ranked paid base games in the [Steam UK Top Sellers snapshot](https://store.steampowered.com/charts/topselling/GB) captured on 29 November 2026. Each game starts with two demo GBP offers. The homepage section uses the original chart positions. Retired placeholder products stay in the database for purchases that reference their offers.

Run the schema and sample content with:

```powershell
cd backend
php artisan migrate --seed
```

To apply the game snapshot to an existing development database, run `php artisan db:seed --class=TrendingGamesSeeder` from `backend`. The snapshot file defines the chart positions and initial demo prices. Rerunning the seeder preserves existing offer prices and key assignments.
