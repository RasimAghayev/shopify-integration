# Testing

## Backend (Laravel/PHPUnit)

```bash
cd backend
composer install
cp .env.example .env && php artisan key:generate
php artisan test                      # Unit + Feature + Integration (120 tests)
php artisan test --testsuite=Unit     # unit only
vendor/bin/pint --test                # style check (CI mode)
vendor/bin/phpstan analyse            # level 6 + Larastan
```

- Tests run on SQLite `:memory:` (`phpunit.xml`); no services needed.
- `tests/TestCase.php` sets `services.api.admin_token=test-api-token` and sends the Bearer
  header — new HTTP tests must extend `Tests\TestCase` (not plain `TestCase` from Laravel).
- `php artisan test --coverage --min=80` is wired via `make test-coverage` but requires a
  coverage driver (pcov/xdebug); not measured in the migration session.

## Frontend (Vitest + ESLint + vue-tsc)

```bash
cd frontend
npm ci
npm run test:unit -- --run   # 68 tests, 4 files
npm run lint                 # ESLint flat config (eslint.config.mjs)
npm run type-check           # nuxt typecheck
npm run build                # production build smoke test
npm audit                    # must stay at 0
```

Lint note: `vue/no-v-html` is disabled project-wide because the single `v-html` usage
(product description) is DOMPurify-sanitized; do not add new `v-html` without sanitization.

## CI gates (both GitHub and GitLab mirror these)

Pint `--test` · PHPStan · composer audit · full backend suite · frontend unit tests ·
type-check · ESLint (blocking) · `npm audit --audit-level=high` · Docker build smoke tests
(backend/frontend/nginx, `push:false`). See `.github/workflows/ci.yml` / `.gitlab-ci.yml`.

## Not covered (known gaps)

Playwright E2E (placeholder script only), live Shopify/PostgreSQL/Redis integration, load
testing. See `docs/migration/TESTING_AND_VERIFICATION_REPORT.md`.
