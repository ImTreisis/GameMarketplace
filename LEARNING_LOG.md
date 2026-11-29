# Learning Log

## Milestone 0 — Project planning

### What we planned

- A separate React + TypeScript + Vite frontend and Laravel REST API, with PostgreSQL as the source of marketplace data.
- Laravel Sanctum cookie sessions for the first-party SPA. The browser sends session and CSRF cookies with API requests; Laravel validates the session before returning protected data.
- Backend-provided homepage sections and catalogue results. React receives JSON and chooses reusable components to display it; it does not choose which products are best sellers or deals.
- Laravel migrations to describe tables, Eloquent models to represent rows and relationships, and seeders/factories to create temporary products, sellers, offers, and keys.
- Laravel to validate checkout and calculate prices from stored seller offers. A database transaction will reserve digital keys and create a paid order together, so partial purchases do not leave inconsistent data.

### Concepts to be able to explain

- **Frontend and backend:** React runs in the browser. It sends HTTP requests; Laravel routes each request to application code, talks to PostgreSQL when needed, and responds with JSON and an HTTP status.
- **REST API:** URLs identify resources, HTTP methods describe actions, and status codes communicate the outcome. For example, `GET /api/products` reads a page of products.
- **Database relationship:** one seller can have many offers, and each offer belongs to one seller and one product. A product can therefore have multiple competing offers.
- **Environment file:** a local `.env` file holds machine-specific settings such as database credentials. It must stay out of Git; `.env.example` describes required variable names without real secrets.

### Environment inspection

- Found: Node.js 22.14.0, npm 10.9.2, Git.
- Not found on PATH: PHP, Composer, PostgreSQL `psql`, Docker.
- Git had an `origin` remote configured on `main`; the Milestone 0 planning commit was pushed successfully.

### Follow-up

The toolchain was installed before Milestone 1 began. See the next entry for the completed setup and database connection.

## Milestone 1 — Project setup

### Files and applications created

- `frontend/` contains the React + TypeScript app and Vite development server. `src/main.tsx` creates the React root, and `src/App.tsx` requests API health and renders loading, connected, or error status.
- `frontend/vite.config.ts` proxies `/api` requests to Laravel during local development. This avoids a separate CORS configuration for the two local development servers.
- `backend/` contains Laravel 13. `bootstrap/app.php` registers `routes/api.php`; that route checks a real PostgreSQL connection and returns JSON.
- `scripts/` contains commands to initialize, start, and stop an isolated local PostgreSQL cluster. The cluster is project-specific, uses port 5433, and leaves the computer's existing PostgreSQL service on 5432 alone.
- Root `.gitignore` excludes `.env` files, generated dependencies, build output, and local database data.

### How the first request travels

1. The React component's `useEffect` calls `fetch('/api/health')` after the page mounts.
2. Vite forwards that request to `http://127.0.0.1:8000/api/health` using its development proxy.
3. Laravel's API route calls the database connection, then returns a JSON response.
4. React checks the HTTP status, parses the JSON as `ApiHealth`, and updates component state with `useState`.
5. React renders a success message or a useful connection error.

### What to be able to explain

- **A React component** is a function that returns UI. `App` owns the connection state and does not contain marketplace product data.
- **`useEffect`** runs a side effect after React renders; here it starts the network request. **`useState`** stores the latest connection status so React can render again when it changes.
- **A Vite proxy** forwards a browser request to a different local server. The browser still calls the same origin, while Laravel receives the API request.
- **An API route** matches an HTTP method and path to backend code. `GET /api/health` checks PostgreSQL and responds with JSON.
- **A migration** is executable schema history. Laravel created its initial users, cache, and job tables in PostgreSQL using the database settings in the ignored `.env` file.
- The PostgreSQL password was randomly generated during local setup and stored only in `backend/.env`; the committed `.env.example` contains no secret.

### Verification

- Laravel migrations completed against PostgreSQL 18.7.
- `php artisan test`: 2 tests passed.
- `npm run build`: TypeScript check and Vite production build passed.
- A live request through the Vite proxy returned `{"status":"ok","application":"PixelVault","database":"connected"}`.

### Next milestone

Design the marketplace tables in Laravel migrations, add Eloquent models and relationships, and seed temporary products, platforms, regions, sellers, offers, banners, and demo keys.

## Milestone 2 — Database design

### Tables and files added

- Four migrations create reference tables, products and offers, carts/orders/keys, and configurable homepage sections/banners. The earlier Laravel migrations continue to provide users, sessions, password reset tokens, cache, and queued jobs.
- Eloquent models describe the category/product, platform/product, seller/offer, region/offer, cart/item, order/item/key, and homepage-section relationships.
- `CategoryFactory` and `ProductFactory` create additional temporary records. `MarketplaceSeeder` adds original sample products, sellers, prices, regions, demo keys, homepage sections, and banners. It uses upserts so running it again does not duplicate the catalog.
- `docs/DATABASE.md` now describes the implemented schema and its relationships.

### Design choices to explain

- A **foreign key** stores the ID of a related row and lets PostgreSQL reject references to missing records. A product stores `category_id`; a seller offer stores `product_id`, `seller_id`, and `region_id`.
- A **many-to-many relationship** needs a join table. `product_platform` maps products to platforms; one game can appear on several platforms, and one platform supports many games.
- **Region availability belongs to an offer**, because sellers can offer the same product in different regions. A product's regions are derived through its offers.
- `price` and `original_price` use decimal columns. A discount is calculated from those values instead of storing a second percentage that could become inconsistent.
- Available digital inventory is the count of `digital_keys` with no `order_item_id`. Assigning a key links that single key row to an order item; checkout will lock available rows in a transaction in a later milestone.
- Order items store product/seller names and unit price as snapshots, so changing the catalog later does not rewrite an older receipt.
- Homepage section rows control order, enabled state, and item limit. Section type will select the backend query in a later homepage milestone; curated products and active banners are also stored in tables.

### Seeded examples

The database contains 3 categories, 4 platforms, 4 regions, 3 sellers, 9 placeholder products, 14 offers, 28 unique demo keys, 8 homepage sections, and 2 banners. For example, `Starfall Expedition` belongs to Games, is associated with PC/PlayStation/Xbox, has three regional seller offers, and has unassigned sample keys for each offer.

### Verification

- Applied all four migrations to PostgreSQL 18.7.
- Ran `php artisan db:seed` twice; both runs succeeded without duplicating marketplace rows.
- Relationship checks confirmed a product's category, platforms, regions, three seller offers, key inventory, and curated homepage products.
- `php artisan test`: 4 tests passed with 14 assertions. New relationship tests run inside database transactions so their temporary records roll back.
- Laravel Pint checked and formatted the added factory and test files.

### Next milestone

Build the original dark marketplace layout, reusable product cards, and modular homepage sections, then render the section and product content from the API/database.

## Milestone 3 — Dynamic marketplace homepage

### Files and responsibilities

- `backend/app/Http/Controllers/Api/HomepageController.php` accepts the homepage request and returns JSON. `backend/app/Services/HomepageService.php` owns the section queries and converts database models into a response shape for React.
- `backend/routes/api.php` registers `GET /api/homepage` under the `/api` prefix.
- `frontend/src/services/homepage.ts` makes the request and reports HTTP errors. `frontend/src/types/homepage.ts` describes the JSON fields TypeScript expects.
- `frontend/src/App.tsx` handles loading, error, retry, and success states, then renders sections in the order returned by Laravel.
- `frontend/src/components/` contains the announcement/header, database-driven navigation, hero carousel, reusable product card, product section, and footer.
- `frontend/src/style.css` provides the dark purple marketplace design, product grids, responsive breakpoints, loading/error views, and keyboard focus styles.

### How homepage data travels

1. React calls `GET /api/homepage` after the page mounts.
2. Laravel routes the request to `HomepageController`, which calls `HomepageService`.
3. The service reads enabled section rows in `sort_order`, then runs the query selected by each section's stored `type`.
4. Eloquent loads the related category, platforms, active seller offers, sellers, regions, and available-key counts. The service chooses the display offer and calculates its discount.
5. Laravel serializes one JSON response containing the announcement, navigation, and section items. React maps each section type to a reusable visual component.

### What to be able to explain

- A **controller** connects the HTTP route to application work. A **service** keeps the multiple homepage queries out of the controller.
- **Eager loading** fetches relationships in batches. It avoids a new database query for every product card when the UI needs its category, platform, seller, and region.
- The backend decides which products are best sellers, deals, gift cards, memberships, or pre-orders. The frontend only renders the JSON it receives.
- Product-card props provide one reusable component with the current product and chosen offer. The same card can render in every product section.
- `useEffect` starts the request after React renders; `useState` changes the page from loading to error or success. The retry button requests the API again.
- The hero carousel's arrows update local component state to select another banner from the backend-provided banner list.

### Verification

- Homepage feature test verifies database-sourced announcement, navigation, banners, products, seller offer, discount, and key availability.
- `php artisan test`: 5 tests passed with 24 assertions.
- `npm run build`: TypeScript check and Vite production build passed.
- Laravel Pint passed its style check.
- Opened the Vite page in a browser and confirmed the API populated the homepage; checked desktop and mobile layouts. Temporary preview servers were stopped after the check.
- Search, store filters, product-page links, and cart/purchase actions are staged for their later milestones; their visible controls remain disabled until those backend features are implemented.

### Next milestone

Implement the searchable catalogue API and store page, with backend filtering, sorting, pagination, and typo-tolerant search.

## Milestone 4 — Product catalogue and search

### Files and responsibilities

- `backend/app/Http/Controllers/Api/ProductCatalogController.php` validates query-string input and exposes catalog, search, and filter-option endpoints.
- `backend/app/Services/ProductCatalogService.php` builds one shared Eloquent query, filters eligible products and offers, sorts, paginates, and shapes the JSON response.
- `backend/database/migrations/2026_11_27_120400_enable_product_fuzzy_search.php` enables PostgreSQL `pg_trgm` and creates a GIN index on normalized product names.
- `frontend/src/services/catalog.ts` requests catalog results and filter options. `frontend/src/components/StorePage.tsx` reads the current URL, loads data, displays filters/results, and builds pagination links.
- The global `SearchBar` sends searches to `/store`; platform/category navigation sends the chosen filter to the same page. `ProductCard` is reused for catalog results.

### How search and filtering travel

1. Submitting the header search or store filter form places values such as `q`, `platform`, `min_price`, and `sort` in the URL.
2. The store reads those query parameters and calls `/api/search` when a search term is present, otherwise `/api/products`.
3. Laravel validates the values and passes them to `ProductCatalogService`.
4. Eloquent asks PostgreSQL to filter products and eligible seller offers. An offer is eligible only when it is active and has an unassigned digital key. Price filters apply to that same offer set.
5. PostgreSQL sorts and paginates the products before Laravel formats the page as JSON. The response includes current page, total pages, page size, and total matches.
6. React displays the returned products and links to the previous or next page while preserving the current filters in the URL.

### What to be able to explain

- A query string is the part after `?` in a URL. It makes a search or filter state refreshable and shareable.
- Request validation rejects unknown sort options, invalid filters, reversed price ranges, and page sizes above 48 before querying products.
- `whereHas` filters products based on related offers, platforms, categories, regions, and available keys. `withMin` finds the cheapest eligible offer for price sorting.
- `paginate` sends the page boundary to PostgreSQL. It does not download every product and ask React to filter them.
- PostgreSQL `pg_trgm` compares groups of three adjacent characters, which lets search find close spellings. The GIN index helps PostgreSQL find candidate names efficiently. A separate initials check supports acronyms such as `GTA`.
- A feature test creates temporary product, offer, and key rows inside a database transaction; the transaction rolls back after each test.

### Verification

- Applied the PostgreSQL trigram extension and product-name index migration.
- Feature tests cover platform/category/region/price filters, popularity sorting, pagination, misspellings, acronyms, and invalid inputs.
- `php artisan test`: 9 tests passed with 46 assertions.
- `npm run build` and Laravel Pint passed.

### Next milestone

Build product detail pages and display all available seller offers for each product.

## Milestone 5 — Product details and seller offers

### Files and responsibilities

- `backend/app/Http/Controllers/Api/ProductDetailController.php` returns active product details and filters its seller listings to offers that can currently be fulfilled.
- `backend/routes/api.php` adds slug-based routes for product details and offers.
- `frontend/src/services/products.ts` loads the product and its offer list. `frontend/src/types/product.ts` defines those response shapes.
- `frontend/src/components/ProductPage.tsx` presents the description, platforms, rating, release details, available offers, and selected-offer summary.
- `frontend/src/components/ProductCard.tsx` links the cover art and product name to the detail page. The product page shares the global header and footer.
- `backend/tests/Feature/ProductDetailApiTest.php` verifies detail fields, offer availability, price order, and not-found behavior.

### How product details and offers travel

1. A visitor selects a product card, which opens `/products/{slug}`.
2. React requests `/api/products/{slug}` for the product record and `/api/products/{slug}/offers` for current listings.
3. Laravel looks up the active product by slug and uses its offers relationship to find active offers from active sellers with unassigned digital keys.
4. PostgreSQL returns the listings in price order with the seller, region, discount, and stock count.
5. React selects the lowest-priced offer by default. Choosing another radio option updates the selected offer summary without changing any price or stock data in the backend.

### What to be able to explain

- A **slug** is a readable URL identifier such as `starfall-expedition`; it lets a link identify a product without exposing a database query.
- A product can have many seller offers. Each offer points to one seller and one region and has its own price and digital-key inventory.
- An active product can still have no purchasable offers. The API returns an empty offer list when stock is exhausted instead of implying that the item is available.
- `whereHas` lets Laravel ask PostgreSQL for offers that meet related seller and key conditions; eager loading then retrieves seller and region labels for the response.
- A radio input is appropriate when the customer must choose one seller listing. React state tracks the chosen offer ID, and the page summary reads the matching offer from API data.

### Verification

- Product API tests confirm details, platform/category data, active and in-stock offer filtering, seller price ordering, discount calculations, and `404` behavior.
- `php artisan test`, `npm run build`, and Laravel Pint passed.

## Milestone 6 — Authentication and protected account

### Files and responsibilities

- `backend/app/Http/Controllers/Api/AuthController.php` validates registration and login, starts and ends Laravel sessions, and returns only safe user fields.
- `backend/bootstrap/app.php` enables Sanctum's stateful API middleware. `backend/config/sanctum.php` and `.env.example` include the local Vite host so local SPA requests use Laravel sessions.
- `backend/routes/api.php` adds rate-limited registration/login and authenticated `/api/user` and logout endpoints.
- `frontend/src/services/auth.ts` obtains the CSRF cookie and sends credentialed requests without storing auth tokens in local storage.
- `frontend/src/components/AuthPage.tsx` provides sign-in and registration forms. `AccountPage.tsx` displays the signed-in user and provides sign-out; `App.tsx` routes these paths.
- `backend/tests/Feature/AuthenticationApiTest.php` covers validation, password hashing, session login, protected access, and logout.

### How the browser session works

1. The browser requests `/sanctum/csrf-cookie` through the Vite proxy. Laravel sets a CSRF cookie.
2. React reads the XSRF cookie and sends its decoded value as `X-XSRF-TOKEN`, along with cookies, when registering, signing in, or signing out.
3. Laravel validates the request and credentials. On successful sign-in it regenerates the session ID and returns only the account's public fields.
4. The browser automatically sends the session cookie on later requests. The API checks it with `auth:sanctum`; `/api/user` returns `401` to signed-out visitors.

### What to be able to explain

- A password hash is one-way; Laravel checks an entered password against the stored hash without returning the hash to the browser.
- A session cookie refers to server-managed login state. Regenerating the session ID on sign-in and invalidating it on logout reduces session fixation risk.
- CSRF protection uses a token tied to the browser session. The frontend sends the XSRF token on state-changing requests.
- A React route can hide or redirect account content for signed-out users, but Laravel's `auth:sanctum` middleware is the actual security boundary.
- Sanctum SPA authentication uses same-site session cookies for this first-party frontend; it does not require a long-lived personal access token in browser storage.

### Verification

- `php artisan test`: 16 tests passed with 87 assertions, including registration, email uniqueness, password confirmation and hashing, login success and failure, protected account reads, and logout.
- `npm run build` and `vendor/bin/pint --test` passed.

### Next milestone

Connect the selected seller offer to a persistent cart for the signed-in user.

## Milestone 7 — Persistent shopping cart

### Files and responsibilities

- `backend/app/Http/Controllers/Api/CartController.php` reads and changes the signed-in user's cart, verifies offers and stock, and calculates current line and currency subtotal values.
- `backend/routes/api.php` adds authenticated cart read, add, quantity update, and remove endpoints.
- `frontend/src/services/api.ts` shares credentialed, CSRF-protected JSON requests between account and cart actions. `services/cart.ts` and `types/cart.ts` define the cart API and response shape.
- `frontend/src/components/AddToCartButton.tsx` adds the selected offer from cards and product detail pages, sending guests to sign-in and returning them to their page afterward.
- `frontend/src/components/CartPage.tsx` presents items, seller and region, quantity controls, current totals, and unavailable-stock notices.
- `backend/tests/Feature/CartApiTest.php` verifies persistence, price calculations, quantity changes, removal, authentication, user isolation, and stock checks.

### How the cart works

1. A signed-in customer selects an offer and React sends its `seller_offer_id` and quantity to Laravel.
2. Laravel scopes the request to the user's cart, reloads the offer and available digital keys from PostgreSQL, and rejects unavailable or over-stock quantities.
3. PostgreSQL stores the selected offer and quantity in `cart_items`. Its unique constraint ensures a cart has only one line for an offer; repeat adds increase that line's quantity.
4. When the cart is opened, Laravel loads current product, seller, region, price, and stock details and calculates line totals and subtotals. The browser displays those values but does not provide prices to the server.
5. Cart rows persist between visits because they are connected to the account in PostgreSQL. Adding an item does not reserve its keys; checkout must check stock again.

### What to be able to explain

- A foreign key ties each cart to an account and each cart line to one seller offer. Unique constraints prevent duplicate carts and duplicate offer lines.
- The frontend sends an offer ID and quantity, while Laravel looks up price and stock itself. This prevents browser edits from changing the amount charged.
- A cart is not an inventory reservation. Another purchase can consume stock while an item is in the cart, so checkout must check available keys again inside a transaction.
- Cart line IDs are scoped through the current user's cart. Knowing another user's ID does not grant permission to edit or remove it.
- Money stays in decimal database columns and is summarized separately by currency, so unlike currencies are never added together.

### Verification

- `php artisan test`: 20 tests passed with 127 assertions, including cart persistence, repeated add, server-calculated totals, stock limits, quantity changes, removal, unauthenticated access, and cross-user isolation.
- `npm run build` and `vendor/bin/pint --test` passed.

### Next milestone

Build the simulated checkout flow, create orders transactionally, and assign demo digital keys.

## Milestone 8 — Simulated checkout and digital delivery

### Files and responsibilities

- `backend/app/Http/Controllers/Api/CheckoutController.php` rechecks current prices and active listings, locks available keys, groups orders by currency, writes order snapshots, assigns keys, and clears the cart inside a transaction.
- `backend/database/migrations/2026_11_29_120000_add_currency_to_orders_table.php` adds an order currency code so separate currency totals are not combined.
- `backend/app/Models/Order.php` allows the currency snapshot to be saved.
- `backend/routes/api.php` adds the authenticated simulated checkout endpoint.
- `frontend/src/components/CheckoutPage.tsx` reviews cart lines and totals, submits the demo order, and displays order numbers and delivered sample keys.
- `frontend/src/services/checkout.ts` and `frontend/src/types/order.ts` define the checkout request and confirmation shape. `ProductCard.tsx` adds a Buy action that goes through the cart and checkout.
- `backend/tests/Feature/CheckoutApiTest.php` covers the successful delivery flow, multi-currency order totals, authentication, empty carts, and rollback on missing stock.

### How simulated checkout works

1. The signed-in user reviews the cart and confirms a simulated purchase. React sends no price, total, card number, or payment credentials.
2. Laravel starts a database transaction, locks the cart, reloads and locks the current seller offers, and locks the exact unassigned digital keys needed for each line.
3. If any offer is inactive or there are too few keys, Laravel returns a validation error. PostgreSQL rolls the transaction back, preserving the cart and all keys.
4. If every line is available, Laravel calculates totals from current database prices, creates paid demo order records with product/seller/price snapshots, assigns keys to order items, and removes cart lines in the same transaction.
5. The confirmation response is shown to the signed-in buyer and includes order numbers and the delivered sample key strings. Mixed currencies create separate orders so amounts remain correctly denominated.

### What to be able to explain

- A database transaction makes checkout all-or-nothing: order rows, key assignments, and cart removal either all commit or all roll back.
- `SELECT ... FOR UPDATE` locks the inventory rows so simultaneous checkouts cannot both assign the same digital key.
- Checkout reads price and stock from PostgreSQL at purchase time. It does not trust totals sent by browser code or rely on the earlier cart summary.
- Order items save product name, seller name, and unit price snapshots. Later catalogue edits therefore do not rewrite past receipts.
- The checkout is simulated: the “paid” state is a demo status, and the application does not request or store real payment data.

### Verification

- `php artisan test`: 23 tests passed with 157 assertions, including checkout totals, order and item creation, key assignment, cart clearing, and transaction rollback when stock changes after adding an item.
- Applied and verified the order-currency migration. `npm run build` and `vendor/bin/pint --test` passed.

### Next milestone

Build the account dashboard with order history and access to previously delivered keys.

## Milestone 9 — Account dashboard and order history

### Files and responsibilities

- `backend/app/Http/Controllers/Api/OrderController.php` lists purchase summaries in pages of 10 and retrieves one receipt by order number through the signed-in user's orders.
- `backend/app/Http/Resources/OrderReceiptResource.php` formats both checkout confirmations and saved receipts. It includes keys assigned to paid order items.
- `frontend/src/components/AccountPage.tsx` shows the account profile and order history, and opens individual receipts. `OrderReceipt.tsx` displays the same order details and keys on the checkout and account screens.
- `frontend/src/services/orders.ts` calls the protected Laravel endpoints. The dashboard keeps the page number in the URL so a refresh returns to the same page.

### How the account retrieves past purchases

1. React sends the account's session cookie with its order history request. Laravel looks up purchases using the authenticated user's `orders` relationship.
2. PostgreSQL sorts and paginates the orders and sums the item quantities for each summary. The history response contains summary fields only.
3. When a buyer selects an order, Laravel looks up the order number within that account and loads the saved order items. For paid orders, it follows each item's key assignments.
4. React renders the receipt from this response. The names and prices come from the snapshots saved at checkout, so changes to product listings or seller names leave past receipts intact.

### What to be able to explain

- Authentication tells Laravel who is making the request. The order query also checks which records belong to that account before loading their items or keys.
- A list needs summary fields to help customers find an order. Loading keys only for the selected paid receipt limits when key strings reach the browser.
- The link uses the order number printed on the receipt. A missing order and an order owned by someone else both return `404`.
- Receipt responses tell HTTP caches to discard them with `Cache-Control: private, no-store`.

### Verification

- `php artisan test` passed with 26 tests and 198 assertions. Coverage includes pagination, owner isolation, paid key retrieval, unpaid receipts, and saved prices and names after catalog updates.
- The production frontend build and Laravel Pint passed. The existing orders and key assignments supplied all required data.

### Next milestone

Check major user flows and responsive layouts, address remaining validation and error handling gaps, and prepare the final production builds and documentation.

## Milestone 10 — Testing and final improvements

### Files and responsibilities

- `AuthController.php` requires a browser session for sign-in and registration, normalizes email before checking uniqueness, handles duplicate inserts, and validates passwords against bcrypt's byte limit.
- `CartController.php` validates item identifiers and uses the same cart row lock for quantity updates, removals, and checkout. It reports zero sellable stock for inactive listings.
- `CartPage.tsx` displays the cart returned by each write and lets the customer reduce a line to the available quantity in one action.
- `CheckoutPage.tsx` keeps a guest's selected offer in the URL until it reaches the cart, and lets the customer retry a checkout load that failed. The storefront header and footer links now return to the homepage from any page.

### What to be able to explain

- Email normalization must run before uniqueness validation so different spellings of the same address take the same database path.
- Cart writes and checkout share a row lock. That lets checkout finish reading and clearing a consistent cart before another request changes it.
- React's development mode can run an effect twice. Checkout checks whether the effect is still current before adding the offer or removing the URL parameter.
- Feature tests check the API and database rules, while a separate browser pass checks actual cookies, redirects, and layout.

### Verification

- Laravel passed 31 tests with 232 assertions. The additional regression tests cover missing browser sessions, case variants of duplicate emails, invalid bcrypt input, malformed cart identifiers, and stock that changes after an item is added.
- Live requests returned `200` for API health, `401` for signed-out order history, and `419` for a checkout request missing CSRF proof.
- The browser pass covered typo search, seller selection, registration from Buy, cart quantity changes and removal, simulated checkout, key delivery, saved receipts, sign-out, and return to the receipt after sign-in.
- The storefront was checked at viewport widths of 1280 and 360 pixels. Cart, checkout, and receipt layouts were checked at 360 pixels. The compiled app rendered the mobile storefront and opened the saved receipt.
- The frontend production build, Laravel Pint, and Laravel production cache generation passed. The browser pass used an isolated seeded PostgreSQL database. Its temporary data and local verification servers were removed after the checks.
