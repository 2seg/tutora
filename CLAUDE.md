# Tutora

Laravel 13 + Inertia/Vue 3 app, run locally with Laravel Sail.

## Running commands
- All PHP and Node commands run inside the Sail containers through `./vendor/bin/sail`. Never run `npm` or `php` on the host: `node_modules` is built for Linux.
- The `queue` service runs a worker with `queue:listen`; follow it with `./vendor/bin/sail logs -f queue`.

## Coding Guidelines
- Follow existing project conventions.
- Write clean, reusable, and maintainable code.
- Avoid unnecessary dependencies.
- Write tests for new features.

## Tests
- Unit tests live in `tests/Unit` and extend `UnitTestCase`.
- Feature tests live in `tests/Feature` and extend `FeatureTestCase`.
- Backend (PHPUnit): `./vendor/bin/sail artisan test`
- Single backend test: `./vendor/bin/sail artisan test --filter=<TestName>`
- Frontend (Vitest): `./vendor/bin/sail npm test`
- Single frontend test file: `./vendor/bin/sail npx vitest run <path>`

## Static analysis
- PHPStan: `./vendor/bin/sail composer analyse`
- A feature is done only when PHPStan analysis passes in addition to the tests.

## App
- URL: http://localhost
- Seeded login: `dev@tutora.test` / `password`
