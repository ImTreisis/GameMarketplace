# PixelVault Marketplace

PixelVault is a digital game marketplace demo with a searchable catalogue, multiple seller offers, accounts, a persistent cart, and simulated checkout that delivers sample keys.

## Stack

- **Frontend:** React, TypeScript, and Vite. The locked Vite release supports Node.js 20.19+ on the 20.x line or 22.12+ on the 22.x line and later releases.
- **Backend:** PHP 8.3 or newer and Laravel 13, exposing a JSON REST API.
- **Authentication:** Laravel Sanctum's cookie-based SPA authentication for the first-party React app.
- **Database:** PostgreSQL 18, accessed by Laravel through its PostgreSQL driver.
- **Source control:** Git, with the configured GitHub remote `origin`.

React renders products, offers, prices, promotions, and homepage sections returned by Laravel. PostgreSQL stores the marketplace data and purchase history.

## Repository layout

```text
frontend/   React + TypeScript + Vite application
backend/    Laravel API, models, migrations, seeders, and feature tests
docs/       Architecture, database, and API notes
scripts/    Local PostgreSQL setup and lifecycle commands
README.md   Project overview and setup guide
LEARNING_LOG.md  Concepts covered at each milestone
```

## Installed toolchain

The machine has Node.js 22.14.0, npm 10.9.2, PHP 8.6.0, Composer 2.11.3, and PostgreSQL 18.7. The PHP PostgreSQL and mbstring extensions are enabled. PHP, Composer, and PostgreSQL were added to the user PATH. Laravel 13, React, TypeScript, and Vite are scaffolded in Milestone 1.

## Local setup

The project uses an isolated PostgreSQL cluster in the ignored `.local/postgres-data/` folder on port `5433`. This keeps the already installed PostgreSQL service and its port `5432` data untouched. Run the setup script once to create the project database and a random local password; the password is written only to `backend/.env`.

```powershell
.\scripts\setup-postgres.ps1
```

Start the applications in separate PowerShell windows:

```powershell
# Terminal 1: start PostgreSQL if it is stopped
.\scripts\start-postgres.ps1

# Terminal 2: start Laravel
cd backend
composer install
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8000

# Terminal 3: start React + Vite
cd frontend
npm install
npm run dev
```

Open the Vite URL printed in Terminal 3 (normally `http://localhost:5173`). Vite proxies `/api` and `/sanctum` requests to Laravel. Use the same browser hostname throughout a session so the browser keeps using the same cookies. The frontend's `/api/health` path checks Laravel and PostgreSQL connectivity. Stop the project database with `scripts/stop-postgres.ps1` when finished.

Never put credentials in tracked files. `backend/.env.example` lists required database settings without the local password; the actual generated password remains in the ignored `backend/.env`.

## Try the demo

The **Top Trending Games** section uses a snapshot of [Steam's UK Top Sellers chart](https://store.steampowered.com/charts/topselling/GB) from 29 November 2026. The rankings are a point-in-time snapshot, and the displayed GBP prices and delivered keys are sample data.

1. Search for a game and open its product page. Select a seller offer and add it to your cart.
2. Create an account or sign in when prompted. Use the cart to review quantities and open checkout.
3. Choose **Place simulated order**. The confirmation shows the sample digital keys.
4. Open **Account → Order history → View order** to retrieve the same keys later.

## Verification and builds

With the project PostgreSQL database running and migrated, run these commands from the repository root.

```powershell
cd backend
php artisan test
php vendor/bin/pint --test
cd ../frontend
npm ci
npm run build
```

Vite writes the production frontend to `frontend/dist`. For a local build preview, start Laravel as shown above and run `npm run preview -- --host 127.0.0.1 --port 5173 --strictPort` from `frontend` in place of the development server.

When hosting the build, serve the frontend and Laravel endpoints under the same HTTPS origin. Forward `/api/*` and `/sanctum/*` to Laravel's `public` entry point and serve the frontend's `index.html` for client routes such as `/account/orders/{orderNumber}`. Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL`, `SANCTUM_STATEFUL_DOMAINS`, and `SESSION_SECURE_COOKIE=true` in the deployment environment. After installing the backend dependencies and migrating the deployment database, run `php artisan optimize` to cache configuration, events, routes, and views.

On Render, use the Docker runtime, set the root directory to `backend`, and leave **Docker Command** blank to use the image's startup script. Set `DB_CONNECTION=pgsql` and paste the Render Postgres Internal Database URL into `DB_URL`. For a free web service, set `RUN_MIGRATIONS=true` in Render's Environment page. Set `SEED_DEMO_DATA=true` for the first deploy if you want the demo catalogue, then remove it. The script seeds only marketplace data. On a paid web service, use the pre-deploy command `php artisan migrate --force` and leave `RUN_MIGRATIONS` unset.

See the learning log for implementation notes and the final verification results.

## Project notes

- [Architecture](docs/ARCHITECTURE.md)
- [Database plan](docs/DATABASE.md)
- [API plan](docs/API.md)
- [Learning log](LEARNING_LOG.md)

## Version references

- [Laravel 13 release notes](https://laravel.com/docs/13.x/releases)
- [Laravel Sanctum SPA authentication](https://laravel.com/docs/13.x/sanctum)
- [React versions](https://react.dev/versions)
- [Vite getting started and Node requirements](https://vite.dev/guide/)
- [PostgreSQL 18 documentation](https://www.postgresql.org/docs/18/)
