# Phase 1 — API & Integration Inventory

## HTTP API (`/api/v1`, Laravel)

| Route | Method | Baseline auth | Target auth | Contract (target) |
|---|---|---|---|---|
| `/health` | GET | public | public | `{status:"ok"}` |
| `/products` | GET | none | Bearer + throttle 300/min | `{data:[...], meta:{total,page,per_page,last_page}}` (nested) |
| `/products/{sku}` | GET | none | Bearer + throttle | `{data:{...variants:[...]}}` |
| `/products/{sku}` | DELETE | none | Bearer + throttle | hard delete; 404 unknown SKU |
| `/sync/product` | POST | none | Bearer + throttle 60/min | `{message, data}`; `shopify_id` must match `^\d+$` |
| `/sync/bulk` | POST | none | Bearer + throttle 60/min | `{message, queued_count}`; IDs distinct-validated |
| `/sync/bulk/immediate` | POST | none | Bearer + throttle 60/min | `{success_count, failed_count, total, errors:[{shopify_id,error}]}` (snake_case) |
| `/inventory` | PUT | none | Bearer + throttle | `{data:{inventory}}`; `quantity` 0..2147483647 |

Validation (target): pagination `page>=1`, `per_page` 1–100; SKU max 50 chars matching
`[A-Z0-9._/-]+` (case-insensitive); shopify IDs digits only.
Error mapping (target, global): domain validation → 422 `{error,message,errors}`,
not-found → 404, sync failures → 400/404/429/502 via `ProductSyncFailedException::statusCode()`,
unauthenticated → 401 (fail-closed when `API_ADMIN_TOKEN` unset, health exempt).

## External integration: Shopify

Two paths in `ShopifyClient`:

1. **Admin REST API** — `SHOPIFY_ACCESS_TOKEN` (`shpat_*`) + `SHOPIFY_STORE_DOMAIN`,
   version `SHOPIFY_API_VERSION` (default `2026-01`). Cursor pagination via `Link` header.
2. **MCP Global Catalog API** — `https://discover.shopifyapps.com/global/mcp`, OAuth client
   credentials (`SHOPIFY_API_KEY`/`SHOPIFY_API_SECRET`, `SHOPIFY_SAVED_CATALOG`). Gated:
   without OAuth credentials it now fails explicitly instead of fabricating data.

Target client hardening: connect/total timeouts (3s/10s), retry ×3 on transient failures only
(connection errors, 429, 5xx; `throw:false` so callers map final status), `rawurlencode` on
path segments, generic error messages to callers (no upstream body leakage), negative Shopify
inventory clamped to 0 at ingest. Mock mode (`SHOPIFY_USE_MOCK`) retained for dev/tests.

## Other integrations / processes

- **Redis**: cache + queue + sessions (prod/dev compose). Prod now requires `REDIS_PASSWORD`.
- **PostgreSQL 16**: system of record.
- **Queue worker**: `php artisan queue:work` consuming `SyncProductJob`
  (`ShouldBeUnique`, `uniqueFor=300` in target).
- **Cron/scheduler**: none in repo (no `app/Console/Kernel` schedules found) — NOT APPLICABLE.
- **Webhooks**: secret configured (`SHOPIFY_WEBHOOK_SECRET`), no ingestion endpoint — NOT APPLICABLE
  to current capabilities; recorded as future EXTEND candidate (Phase 6, class E).
- **Mail**: Laravel mail config present (mailhog in dev) but no business flow uses it.

## Frontend ↔ API coupling (baseline defects)

Stores built URLs from `NUXT_PUBLIC_API_BASE` with a localhost fallback, sent no auth header,
and expected camelCase bulk/meta fields the API never sent. Target: single `src/utils/api.ts`
(`apiBaseUrl` fail-fast, `apiRequest` Bearer injection, `extractApiError`) used by both stores.
