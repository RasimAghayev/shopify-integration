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
- Coverage requires a driver (pcov or xdebug); see "Coverage gate" below.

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

## Coverage gate (#237)

CI (`.github/workflows/ci.yml`) produces coverage on every run and uploads it as a
workflow artifact (`backend-coverage` / `frontend-coverage`, 30-day retention; open the
Actions run → Artifacts). The backend gate is a **ratchet**: it fails only when line
coverage drops below the recorded floor, never at an aspirational target.

| Scope | Baseline (measured) | Enforced floor |
| ----- | ------------------- | -------------- |
| Backend lines (Unit suite, pcov) | 14.13% (264/1868, 2026-12-15, run 49453840527) | 13.0% (`MIN_LINE_COVERAGE` in `ci.yml`) |
| Frontend lines (vitest v8) | 15.65% (57/364, 2026-12-15) | none yet — artifact-only until component/page tests raise the baseline |

Notes:

- The backend baseline reflects the **Unit testsuite only**, because that is what the
  required `Backend Tests` job runs; `phpunit.xml` counts everything under `backend/src`
  except the Eloquent persistence layer. Expanding the covered suite (Feature/Integration
  in CI) will raise the baseline — re-measure and raise the floor in the same PR.
- When coverage improves, raise `MIN_LINE_COVERAGE` to roughly (new baseline − 1pt).
  Never lower the floor without a dated note in the PR explaining why.
- Frontend coverage is report-only for now: most `.vue` components/pages have no tests
  yet (stores/utils carry the current percentage).

Run coverage locally:

```bash
# Backend — requires pcov or xdebug (CI enables pcov via setup-php)
cd backend
vendor/bin/phpunit --testsuite=Unit --colors=never \
  --coverage-text=coverage/coverage.txt \
  --coverage-clover=coverage/clover.xml \
  --coverage-html=coverage/html

# Frontend — @vitest/coverage-v8 (devDependency)
cd frontend
npm run test:unit -- --run --coverage   # report in frontend/coverage/
```

## CI gates (both GitHub and GitLab mirror these)

Pint `--test` · PHPStan · composer audit · backend Unit suite · frontend unit tests ·
type-check · ESLint (blocking) · `npm audit --audit-level=high` · Docker build smoke tests
(backend/frontend/nginx, `push:false`). See `.github/workflows/ci.yml` / `.gitlab-ci.yml`.

## Not covered (known gaps)

Playwright E2E (placeholder script only), live Shopify/PostgreSQL/Redis integration, load
testing. See `docs/migration/TESTING_AND_VERIFICATION_REPORT.md`.
