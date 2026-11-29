# Architecture

## Application shape

The repository will contain two applications:

- `frontend/` is a React single-page application written in TypeScript and built/served by Vite.
- `backend/` is a Laravel application that owns marketplace rules, authentication, validation, and the JSON REST API.
- PostgreSQL stores users, catalog data, seller offers, carts, orders, digital keys, and homepage configuration.

In local development, Vite serves the frontend and Laravel serves the API. The frontend calls Laravel over HTTP. In production, both can be hosted under the same top-level domain so Sanctum can use secure session cookies for the first-party SPA.

For this Windows development setup, Vite proxies `/api` to Laravel at `127.0.0.1:8000`. The project uses its own PostgreSQL cluster on port `5433`; the machine's separately installed PostgreSQL service on `5432` is left unchanged. Cluster data is ignored by Git, and its generated local password is kept in `backend/.env`.

## Request flow

1. A React page or component calls a small frontend API module with a URL and query parameters.
2. The browser sends an HTTP request to a Laravel API route. JSON requests include an `Accept: application/json` header. Cookie-authenticated requests include the session cookie and CSRF token.
3. Laravel middleware handles cross-origin/stateful session rules and authentication where required.
4. A route selects a controller action. The controller validates input and coordinates the appropriate model query or service operation.
5. Eloquent models read or write PostgreSQL rows. Database constraints and transactions protect important relationships and checkout operations.
6. Laravel returns a JSON resource with an appropriate status code. React handles loading, success, empty, and error states and passes the returned data to reusable components.

The first end-to-end request is `GET /api/health`. React fetches it, Vite proxies it, Laravel opens a PostgreSQL connection, and the API returns JSON with the connection status.

## Responsibilities

- **Routes** map an HTTP method and path to an action and middleware.
- **Controllers** translate an HTTP request into application work and an HTTP response.
- **Models** represent database records and define relationships and query behavior.
- **Migrations** version the database structure so it can be created and changed consistently.
- **Seeders/factories** create repeatable temporary development data.
- **Services** hold multi-step domain operations when keeping them in a controller would obscure the flow (checkout is the clearest example).
- **React components** display data and report user actions through props and callbacks. They do not decide backend-owned catalog facts.

## Dynamic homepage

`GET /api/homepage` returns ordered enabled sections and their items. `HomepageController` delegates to `HomepageService`, which uses the section type to query active banners, popular products, discounted offers, category products, pre-orders, or curated products. Eloquent eager-loads categories, platforms, sellers, regions, and available-key counts to avoid fetching each relationship separately for every card. The service selects the offer and calculates its discount before returning JSON. React maps section types to the hero carousel or reusable product-section component; the backend remains responsible for section order and content.

## Authentication and protected actions

The React app and Laravel API use Sanctum's first-party SPA mode. Laravel issues an HTTP-only session cookie and CSRF cookie; Vite proxies both `/api` and `/sanctum` to Laravel, and React sends credentials with auth requests. Laravel middleware protects account, cart, checkout, and order routes. Registration validates and normalizes email addresses, hashes passwords, and starts a session; login regenerates the session ID, while logout invalidates the session and rotates its CSRF token. Passwords and session identifiers are never stored in browser local storage or returned by the API. No payment details are collected; checkout is simulated.

The cart is stored in PostgreSQL: each user has at most one `carts` row, and each selected seller offer has one `cart_items` row per cart. The foreign key and unique constraint enforce these relationships. `CartController` scopes every line lookup through the authenticated user's cart, checks offer and stock availability, and returns current price snapshots and totals computed on the backend. The cart does not reserve digital keys; checkout will recheck stock and price inside its transaction.

## Checkout consistency

Simulated checkout loads the signed-in user's cart, recalculates totals from current database offer prices, and locks the required available keys while creating orders inside a database transaction. A key is assigned in the same transaction as its order item. If any line has insufficient stock or any other step fails, the transaction rolls back so the cart remains available and a key cannot be delivered twice or attached to a partial order. Currency totals are never combined: checkout creates one order per currency present in the cart. The simulated action collects no card or payment information.

## Order history

The account dashboard requests the signed-in user's order summaries from PostgreSQL in pages of 10. Opening a receipt looks up its order number through the user's orders relationship and loads the saved purchase details. For a paid receipt, Laravel reads the keys assigned to those order items. The checkout confirmation and saved receipts share the same response format and React receipt component.

## Search

`GET /api/products` and `GET /api/search` use `ProductCatalogController` for request validation and `ProductCatalogService` for the shared query. PostgreSQL applies category, platform, region, price, and stock filters before sorting and pagination; React only renders the returned page. Prices are matched against active offers that still have an unassigned digital key, and the response shows the lowest matching offer.

Search combines case-insensitive substring matching, PostgreSQL `pg_trgm` similarity matching for misspellings, and product-name initials for acronyms such as `GTA`. A GIN trigram index on `lower(products.name)` supports the name lookup. `GET /api/catalog-filters` provides the available category, platform, and region values for the store form. The browser places search and filter values in the URL so a result page can be refreshed or shared.

## Product detail and seller offers

Product cards link to `/products/{slug}`. `ProductDetailController` returns product information from `GET /api/products/{slug}` and seller listings from `GET /api/products/{slug}/offers`. The offer query excludes inactive offers, inactive sellers, and offers whose digital keys have all been assigned. The API sorts the remaining offers by price so the page can select the lowest price by default. Selecting another radio option updates the visible selected-offer summary in React, and the add-to-cart action submits that offer ID to the protected cart API. The server reloads its current price and available stock rather than trusting browser values.
