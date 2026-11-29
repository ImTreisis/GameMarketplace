# API Plan

The API will return JSON. Read operations use `GET`; actions that create or update resources use `POST`, `PATCH`, or `DELETE`. Laravel request validation will reject invalid input, and protected endpoints will require a Sanctum-authenticated session. Exact response fields will be documented with each implementation milestone.

| Method and path | Purpose | Access |
| --- | --- | --- |
| `GET /api/health` | Confirm Laravel responds and can open its PostgreSQL connection | Public |
| `GET /api/homepage` | Return announcement, navigation data, and enabled homepage sections populated by backend queries | Public |
| `GET /api/products` | Return active, in-stock products with server-side filters, sorting, and pagination | Public |
| `GET /api/products/{slug}` | Return details for an active product by its URL slug | Public |
| `GET /api/products/{slug}/offers` | Return active seller offers with available digital keys, sorted by price | Public |
| `GET /api/search?q={term}` | Search product names with partial, acronym, and typo-tolerant matching | Public |
| `GET /api/catalog-filters` | Return category, platform, and region options for the store filters | Public |
| `GET /api/categories` | List product categories | Public |
| `GET /api/platforms` | List platforms for filters and labels | Public |
| `GET /api/regions` | List regions for filters and availability | Public |
| `POST /api/register` | Create a user account | Public, validated |
| `POST /api/login` | Start an authenticated session | Public, validated |
| `POST /api/logout` | End the current session | Authenticated |
| `GET /api/cart` | Read the signed-in user's cart | Authenticated |
| `POST /api/cart/items` | Add a seller offer and quantity to the cart | Authenticated, validated |
| `PATCH /api/cart/items/{item}` | Change an item's quantity | Authenticated, validated |
| `DELETE /api/cart/items/{item}` | Remove a cart item | Authenticated |
| `POST /api/checkout/simulate` | Create paid demo order(s), assign digital keys, and empty the cart transactionally | Authenticated |
| `GET /api/orders?page=1` | List the signed-in user's order summaries | Authenticated |
| `GET /api/orders/{orderNumber}` | Read a saved receipt and its delivered keys | Owner only |

## Request and response behavior

The first endpoint returns a small JSON object such as `{"status":"ok","application":"PixelVault","database":"connected"}`. It opens the configured database connection before returning success, so this response verifies Laravel-to-PostgreSQL communication as well as the API process.

`GET /api/homepage` returns `announcement`, database-backed `navigation.platforms` and `navigation.categories`, plus an ordered `sections` array. Each section has an ID, slug, type, title, and items. Hero items contain banner copy and image/link fields. Product-section items contain product details and the backend-selected seller offer, including price, original price, discount percentage, region, and available key count. Disabled sections and inactive or out-of-date banners are excluded.

`GET /api/products` accepts `category`, `platform`, `region`, `min_price`, `max_price`, `sort`, `page`, and `per_page`. For example, `/api/products?category=games&platform=pc&region=GB&min_price=10&max_price=50&sort=price_asc&page=1&per_page=12` combines all filters before sorting and pagination. `sort` accepts `popular`, `newest`, `price_asc`, or `price_desc`; page size is capped at 48. The JSON response contains `data` and `meta` with current page, last page, page size, and total matches.

`GET /api/search?q=Phantm%20Circut` uses the same filters, sorting, and pagination. PostgreSQL performs case-insensitive substring matching and `pg_trgm` similarity matching; a trigram index supports the name search. One-word acronyms such as `GTA` are compared with product-name initials. Search validation requires a non-empty query of at most 100 characters.

`GET /api/products/{slug}` returns the active product's description, artwork, rating, release date, pre-order flag, category, and platforms. `GET /api/products/{slug}/offers` returns only active offers from active sellers with at least one unassigned digital key. Offers include seller, region, current/original price, discount percentage, and key count; the lowest price is first. Missing or inactive products return `404`.

`POST /api/register` accepts `name`, `email`, `password`, and `password_confirmation`, creates a user, and immediately signs them in with a `201` response containing the public user fields. `POST /api/login` accepts `email` and `password`, and returns the same user shape. Invalid fields or credentials return `422`. Both endpoints are limited to six attempts per minute. `GET /api/user` returns the signed-in user's `id`, `name`, and `email`; `POST /api/logout` invalidates the session. The browser first requests `/sanctum/csrf-cookie` and sends the resulting XSRF token on state-changing requests. Passwords and session identifiers are never returned in API JSON.

`GET /api/cart` returns the authenticated user's cart, creating an empty cart on first read. `POST /api/cart/items` accepts `seller_offer_id` and an optional `quantity` (default `1`); adding an offer already in the cart increases its line quantity. Inactive offers, inactive products or sellers, and insufficient stock are rejected with `422`. `PATCH /api/cart/items/{item}` sets a line's quantity; `DELETE /api/cart/items/{item}` removes it. Cart item IDs are always looked up through the authenticated user's cart, so another user's line returns `404`. Each response contains product/seller/region labels, the current database offer price, line totals, available stock, item count, and subtotal grouped by currency. Cart writes never accept a price or total from React.

`POST /api/checkout/simulate` accepts no payment details, price, or total. Laravel locks the current user's cart, seller offers, and the required unassigned key rows in a database transaction. It recalculates totals using current offer prices, creates a paid demo order per currency, assigns keys to each order item, and clears the cart only after all lines succeed. An empty cart, inactive listing, or insufficient key stock returns `422`; the transaction rolls back so the cart and keys remain unchanged. A successful `201` response includes order numbers, totals, item snapshots, and the delivered demo key strings for the signed-in owner.

- Laravel will return `200` for successful reads, `201` for newly created resources, `204` for successful deletes with no response body, `401` for unauthenticated requests, `404` for missing resources, and `422` for validation errors where appropriate.
- Product listing filters and sorting are query parameters sent to Laravel. PostgreSQL performs filtering and ordering before pagination; React does not filter only the current page.
- The browser will request `/sanctum/csrf-cookie` before login and send cookies for stateful SPA authentication. Account and order APIs return only data belonging to the authenticated user.
- Checkout accepts the user's cart selection, not a trusted total. Laravel reloads offer prices and stock, calculates the total, and allocates keys inside a transaction.

### Order history and receipts

`GET /api/orders` returns up to 10 orders per page, newest first. Each entry in `data` contains the order number, status, currency, total, placement date, and purchased quantity. `meta` contains `current_page`, `last_page`, and `total`. An account without purchases gets an empty list.

`GET /api/orders/{orderNumber}` returns one receipt under `data`. Its items include the saved product and seller names, unit price, quantity, and assigned demo keys for paid orders. Signed-out requests return `401`. An unknown order number or an order belonging to a different user returns `404`. Receipt responses use `Cache-Control: private, no-store`.

### Validation and failure responses

Registration normalizes email addresses before checking uniqueness. The default bcrypt configuration accepts passwords of at least eight characters and up to 72 bytes, with no null characters. Invalid registration or cart fields return `422`. An invalid cart item identifier or an item that does not belong to the signed-in user returns `404`. Registration and login require a browser session and return `419` if one is missing. Laravel also returns `419` when a stateful write lacks the required CSRF proof.
