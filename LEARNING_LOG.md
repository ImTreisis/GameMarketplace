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
- Git has an `origin` remote configured and the current branch is `main`, with no local commits. Network name resolution prevented checking or pushing to GitHub during this milestone.

### Next milestone

Install PHP 8.3+, Composer, and PostgreSQL 18 (or decide to run PostgreSQL in Docker), then scaffold the frontend and Laravel backend and connect Laravel to PostgreSQL.
