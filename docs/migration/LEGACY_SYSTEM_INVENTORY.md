# Phase 1 — Legacy System Inventory

Baseline: `c840f45`. Method: full source inspection + executed baseline tests
(see [BASELINE_TEST_REPORT.md](BASELINE_TEST_REPORT.md)). No source was modified during discovery.

## System identity

| Item | Baseline fact |
|---|---|
| Purpose | Internal admin integration syncing Shopify products into a local catalogue (PostgreSQL), with a Nuxt admin UI for browsing, syncing, inventory updates and deletion |
| Repository | Monorepo: `backend/` (Laravel API), `frontend/` (Nuxt SPA/SSR), `infrastructure/docker/nginx/`, `infrastructure/scripts/`, GitHub + GitLab CI |
| Backend size | 51 PHP files under `backend/src` + `backend/app` |
| Frontend size | 26 `.vue`/`.ts` files under `frontend/src` |
| Tests | 13 backend test files; 4 frontend test files (68 tests) |
| Runtime (Docker) | PHP 8.5-FPM Alpine, Node 26 Alpine, PostgreSQL 16 Alpine, Redis 7 Alpine, nginx Alpine — via `infrastructure/docker-compose.yml` (dev) / `infrastructure/docker-compose.prod.yml` (prod) |
| Branch model (actual) | `main` is origin HEAD; no `master`/`develop` branches existed, despite CI/docs referencing them |

## Backend structure (baseline)

- `src/Domain/Product/` — entities (`Product`, `ProductVariant`), value objects (`Sku`, `Price`,
  `Currency`, `ProductStatus`), `ProductRepositoryInterface`. Clean-architecture intent.
- `src/Application/UseCases/Product/` — `SyncProductFromShopify`, `BulkImportProducts`,
  `GetProductDetails`, `GetProductList`(via controller/repository), `UpdateInventory`, `DeleteProduct`.
- `src/Infrastructure/` — Eloquent persistence (`ProductModel`, `ProductVariantModel`,
  `EloquentProductRepository`), Shopify client (`ShopifyClient`, `MockShopifyClient`),
  Redis cache wrapper (`RedisCache`), queue job (`SyncProductJob`), `ProductMapper`.
- `src/Presentation/Http/` — API controllers, form requests, API resources, (no auth middleware).
- `app/Providers/AppServiceProvider.php` — DI bindings, Shopify client factory.
- `routes/api.php` — `/api/v1/*` routes, **no authentication at baseline**.

## Frontend structure (baseline)

- `src/pages/` — `index`, `products/index`, `products/[sku]`, `sync/index`.
- `src/stores/` — Pinia: `product`, `sync`. `src/composables/` — `useProducts`, `useSync`
  (duplicate sync ownership at baseline).
- `src/components/` — `ui/` (Button, Input, Modal, StatusBadge), `products/`, `sync/`.
- `src/types/` — `product.ts`, `api.ts`, `sync.ts` (duplicate `SyncError` definitions).
- `src/utils/` — `formatters`, `validators`. No shared API client; stores called `$fetch` directly.
- No ESLint config file at baseline (`npm run lint` could not run).

## Cross-cutting baseline facts

- **Auth:** none on the API. Any network caller could list/delete products and trigger syncs.
- **Queue:** Redis queue, `SyncProductJob`; `retry_after` (90s) < job timeout stacking risk;
  no `failed_jobs` table migration; job not unique-locked.
- **Cache:** Redis-backed Laravel cache; sync/inventory/delete paths did **not** invalidate
  product detail/list cache entries (stale reads).
- **Frontend config:** `NUXT_PUBLIC_API_BASE` fell back silently to `http://localhost/api`.
- **CI:** GitHub CI ran only the Unit suite for backend, lint was `continue-on-error: true`,
  PHP 8.4 (Docker uses 8.5), Postgres 15 (Docker/prod use 16), branch filter included nonexistent
  `develop`. GitLab CI was a 7-line dummy (`echo CI_VALIDATION_OK`).
- **Deploy:** build workflow pushed GHCR images, but prod compose pulled
  `${DOCKER_USERNAME}/si-backend:latest` from Docker Hub; deploy step exec'd into container
  `shopify-backend` which does not exist (service is `backend` / container `si-backend`).
- **npm/composer audits at baseline:** npm 23 vulnerabilities (1 critical, 7 high);
  composer 42 advisories affecting 9 packages.
