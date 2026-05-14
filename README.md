# Momars Migration Workspace

This repository now targets the buyer-required structure:

- `backend/`: Laravel 12 application, API, authentication, migrations, tests, and production database setup.
- `frontend/`: Vue 2 + Vuetify application.

## Primary commands

Run the new frontend from the repo root:

```bash
npm run dev
```

Build the new frontend from the repo root:

```bash
npm run build
```

Serve Laravel from the repo root:

```bash
npm run serve:backend
```

Run Laravel migrations:

```bash
npm run migrate:backend
```

Run backend tests:

```bash
npm test
```

## Database structure

The canonical database implementation is now the Laravel migration set inside `backend/database/migrations`.

- Local validation can still use SQLite.
- Delivery and production should use MySQL.
- The Laravel migration set is now the only active schema source in the workspace.

## MySQL setup

1. Copy `backend/.env.mysql.example` to `backend/.env`.
2. Fill in the MySQL host, database, username, and password.
3. Run `php artisan key:generate` inside `backend/`.
4. Run `php artisan migrate --force` inside `backend/`.

If `php` is not available in your system `PATH`, set `PHP_BIN` to the PHP executable path before using the root backend scripts.

## Current migration status

Already moved into the new structure:

- Laravel auth and API layer
- Laravel migrations for the core schema
- Vue admin dashboard
- Vue admin assessments
- Vue final exam management
- Vue people management
- Vue notifications and activity log management
- Vue results and attendance management

Still pending before final legacy removal:

- Public site pages from the old React app
- Student, trainee, reciter, and final user-facing pages in Vue
- Final production deployment wiring
