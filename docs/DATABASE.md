# Database Plan

PostgreSQL is the source of truth. Laravel migrations will create and update tables; Eloquent models will describe their relationships. Prices will use fixed-precision decimal columns (or integer minor units, if implementation review favors that) rather than floating-point values.

## Planned tables

| Table | Stores | Main relationships |
| --- | --- | --- |
| `users` | Account name, email, and password hash | One user has one cart and many orders |
| `categories` | Games, gift cards, memberships, and other catalog groupings | One category has many products |
| `products` | Name, slug, description, image URL, category, rating, and release/creation metadata | One product has many offers and can support many platforms and regions |
| `platforms` | PC, PlayStation, Xbox, Nintendo, and other platform labels | Many-to-many with products through a pivot table |
| `product_platform` | Product/platform associations | Joins products to platforms |
| `regions` | Availability regions such as Global, UK, and Europe | Many-to-many with products or offers (final scope decided during schema work) |
| `product_region` | Product/region associations, if availability is product-wide | Joins products to regions |
| `sellers` | Marketplace seller display name and status | One seller has many offers |
| `seller_offers` | Seller-specific price, stock, region, and product listing | Belongs to one product and one seller; may be selected by cart/order items |
| `carts` | Active cart owner and lifecycle data | One user has one active cart |
| `cart_items` | Offer and quantity selected in a cart | Belongs to one cart and one seller offer |
| `orders` | User, status, total, and placed/paid timestamps | One user has many orders and one order has many items |
| `order_items` | Purchased offer snapshot, product/seller labels, and charged unit price | Belongs to one order and one offer; has at most one delivered key |
| `digital_keys` | Dummy key value, offer/product association, and availability/sale state | An available key can be assigned to at most one order item |
| `homepage_sections` | Section type, title, enabled flag, and display position | Has configured section items or query configuration |
| `homepage_section_items` | Optional explicit product/banner ordering within a section | Joins section to its configured content when selection is editorial |
| `promotional_banners` | Image, text, link, active dates, and display metadata | Can populate hero/promotional sections |

## Relationship examples

- **One-to-many:** a seller has many `seller_offers`; each offer belongs to one seller.
- **One-to-many:** a product has several offers from different sellers.
- **Many-to-many:** a product can be sold on multiple platforms, and each platform has many products; `product_platform` records each pairing.
- **One-to-many:** a user places many orders; every order belongs to one user.
- **One-to-many:** an order has multiple order items; every item belongs to one order.
- **One-to-one in practice:** a sold digital key is linked to one order item, and an order item receives no more than one key.

## Data integrity decisions

- Foreign keys prevent dependent rows from pointing at missing users, products, sellers, or orders.
- Unique constraints will protect values such as product slugs, user emails, and each digital key string.
- A database constraint or transactional row lock will prevent the same key from being allocated twice.
- Order items keep a snapshot of the purchased price and identifying labels, so later catalog edits do not rewrite purchase history.
- Database migrations and seeders will build and populate the schema. Temporary data will include products, platforms, regions, multiple sellers per product, discounted offers, banners, and unused demo keys.

The exact columns, nullability, indexes, and delete behavior will be finalized alongside the Laravel migrations in Milestone 2.
