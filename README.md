# PixelVault Marketplace

PixelVault is a learning project for a digital game marketplace. It will use an original brand and temporary product content while taking visual cues from the supplied Loaded homepage reference.

## Planned stack

- **Frontend:** React 19.3, TypeScript, and Vite. Node.js 22.14.0 and npm 10.9.2 are already installed.
- **Backend:** PHP 8.3 or newer and Laravel 13, exposing a JSON REST API.
- **Authentication:** Laravel Sanctum's cookie-based SPA authentication for the first-party React app.
- **Database:** PostgreSQL 18, accessed by Laravel through its PostgreSQL driver.
- **Source control:** Git, with the configured GitHub remote `origin`.

The frontend will render catalog and homepage content returned by the backend. Product details, offers, prices, promotions, and homepage section ordering will be stored or derived on the backend; React will not define marketplace product lists.

## Planned layout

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

Open the Vite URL printed in Terminal 3 (normally `http://localhost:5173`). Vite proxies `/api` requests to Laravel, and the page displays whether the API and PostgreSQL are connected. Stop the project database with `scripts/stop-postgres.ps1` when finished. Local environment files and database data are excluded from Git.

Never put credentials in tracked files. `backend/.env.example` lists required database settings without the local password; the actual generated password remains in the ignored `backend/.env`.

## Milestones

The marketplace now supports browsing, accounts, carts, simulated checkout, and order history. After placing a demo order, choose **Account → Order history → View order** to reopen the receipt and retrieve its demo keys.

See the supplied project brief and learning log for the full milestone sequence.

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
