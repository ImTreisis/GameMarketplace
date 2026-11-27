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
README.md   Project overview and setup guide
LEARNING_LOG.md  Concepts covered at each milestone
```

## Prerequisites

Milestone 0 found Node.js 22.14.0 and npm 10.9.2. PHP, Composer, PostgreSQL client tools, and Docker were not found on PATH. Install PHP 8.3+, Composer, and PostgreSQL 18 before Milestone 1; Docker is optional and may be used to run PostgreSQL if preferred.

## Setup

Setup commands will be added as the frontend and Laravel API are created in Milestone 1. Do not put credentials in tracked files. Local environment values will live in ignored `.env` files, with safe example values documented in `.env.example` files.

## Milestones

See the supplied project brief for the full milestone sequence. Work begins with planning (Milestone 0); implementation will proceed one milestone at a time.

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
