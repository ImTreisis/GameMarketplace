# API Plan

The API will return JSON. Read operations use `GET`; actions that create or update resources use `POST`, `PATCH`, or `DELETE`. Laravel request validation will reject invalid input, and protected endpoints will require a Sanctum-authenticated session. Exact response fields will be documented with each implementation milestone.

| Method and path | Purpose | Access |
| --- | --- | --- |
| `GET /api/health` | Confirm Laravel responds and can open its PostgreSQL connection | Public |
| `GET /api/homepage` | Return announcement, navigation data, and enabled homepage sections populated by backend queries | Public |
| `GET /api/products` | Return a paginated catalog; accepts search, platform, category, region, price range, sort, and page parameters | Public |
| `GET /api/products/{product}` | Return product details | Public |
| `GET /api/products/{product}/offers` | Return available seller offers for a product | Public |
| `GET /api/search?q={term}` | Search product names, with partial and typo-tolerant matching | Public |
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
| `POST /api/checkout/simulate` | Recalculate and complete a simulated purchase, creating an order and assigning demo keys | Authenticated, transactional |
| `GET /api/orders` | List the signed-in user's orders | Authenticated |
| `GET /api/orders/{order}` | Read an order and its delivered keys, only for its owner | Authenticated |

## Request and response behavior

The first endpoint returns a small JSON object such as `{"status":"ok","application":"PixelVault","database":"connected"}`. It opens the configured database connection before returning success, so this response verifies Laravel-to-PostgreSQL communication as well as the API process.

`GET /api/homepage` returns `announcement`, database-backed `navigation.platforms` and `navigation.categories`, plus an ordered `sections` array. Each section has an ID, slug, type, title, and items. Hero items contain banner copy and image/link fields. Product-section items contain product details and the backend-selected seller offer, including price, original price, discount percentage, region, and available key count. Disabled sections and inactive or out-of-date banners are excluded.

- Laravel will return `200` for successful reads, `201` for newly created resources, `204` for successful deletes with no response body, `401` for unauthenticated requests, `404` for missing resources, and `422` for validation errors where appropriate.
- Product listing filters and sorting are query parameters sent to Laravel. PostgreSQL performs filtering and ordering before pagination; React does not filter only the current page.
- The browser will request `/sanctum/csrf-cookie` before login and send cookies for stateful SPA authentication. Account and order APIs return only data belonging to the authenticated user.
- Checkout accepts the user's cart selection, not a trusted total. Laravel reloads offer prices and stock, calculates the total, and allocates keys inside a transaction.
