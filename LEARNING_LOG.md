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
