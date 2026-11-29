# Repository Guidelines

## Project Structure & Module Organization

This repository is a CodeIgniter 4 municipal government application. Application code lives in `app/`: controllers, models, filters, helpers, configuration, database migrations and seeds, and PHP views. Public entry points and static assets are in `public/`; schema or data scripts are in `database/`; application documentation is under `docs/`; and PHPUnit tests are in `tests/`. Treat `vendor/`, `build/`, and `writable/` as generated or runtime directories. Do not commit secrets from `.env` or user-uploaded/runtime data.

## Build, Test, and Development Commands

- `composer install` installs the PHP dependencies recorded in `composer.lock`.
- `php spark serve` starts the local CodeIgniter development server.
- `php spark migrate` applies database migrations; configure a local database in `.env` first.
- `vendor\bin\phpunit` runs the test suite on Windows (`composer test` is also defined).
- `php spark routes` lists registered routes for debugging.

Use PHP 8.4 and the required extensions documented in `README.md`. For a fresh local setup, copy `env` to `.env` and set the base URL and database credentials. Never place real credentials in commits.

## Coding Style & Naming Conventions

Follow the existing CodeIgniter and PSR-4 conventions: PHP classes use `PascalCase`, methods and local variables use `camelCase`, and namespaces follow the `App\` directory structure. Keep controllers focused on HTTP orchestration, put reusable data access in models, and use migrations for schema changes. Match nearby files' formatting and view conventions; avoid unrelated reformatting.

## Testing Guidelines

Add tests under `tests/`, using descriptive `*Test.php` filenames and methods prefixed with `test`. Run `vendor\bin\phpunit` from the repository root. Database-backed tests require a dedicated test database configured through `.env` or `app/Config/Database.php`; avoid pointing tests at production data. No repository-wide coverage threshold is configured.

## Commit & Pull Request Guidelines

Recent commits use short imperative summaries, for example `Add fleet management routes` and `Paginate business permit import review rows`. Keep each commit focused and use the same style. Pull requests should explain the user-visible change, note migrations or configuration updates, link related issues when available, and include screenshots for UI changes. State which tests were run and any database or environment prerequisites.

## Security & Configuration

Keep `.env` local, validate user input on the server, and enforce authorization in filters/controllers for protected routes. Review upload handling and access controls when changing citizen records or documents.

## System Specification Maintenance

`SPEC.md` is the repository's code-derived system specification. Whenever a change adds, removes, or materially changes a user-facing function, module, route/API endpoint, permission boundary, integration, persistence model, or runtime dependency, update `SPEC.md` in the same change. Keep the module, route/API, integration, technology, security, and verification sections aligned with the implementation; update its reviewed date and change log. Do not document planned behavior as implemented. When source and older module docs disagree, inspect the current code and call out unresolved discrepancies in the spec rather than silently claiming parity. Routine internal refactors with no system-facing or operational impact do not require a spec edit.
