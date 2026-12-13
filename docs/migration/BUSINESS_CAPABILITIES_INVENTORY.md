# Phase 1 — Business Capabilities Inventory

Business Case IDs (BC-xx) are used as stable keys in
[MIGRATION_DECISION_MATRIX.md](MIGRATION_DECISION_MATRIX.md).

| ID | Capability | Actor / trigger | Baseline behaviour (as-found) | Notes / defects |
|---|---|---|---|---|
| BC-01 | List products (paginated) | Admin UI | `GET /api/v1/products?page&per_page` | `meta` shape inconsistent with contract tests; unbounded `per_page` |
| BC-02 | View product detail (+ variants) | Admin UI | `GET /api/v1/products/{sku}` | Variants dropped on DB reads (`toEntity` merge bug) |
| BC-03 | Sync single Shopify product | Admin UI / API caller | `POST /api/v1/sync/product {shopify_id}` | Variants/timestamps lost on save; typed env `TypeError` risk; no timeouts unbounded |
| BC-04 | Bulk sync (queued) | Admin UI | `POST /api/v1/sync/bulk {shopify_ids[]}` | Response shape mismatch; duplicate IDs not deduped server-side |
| BC-05 | Bulk sync (immediate) | Admin UI | `POST /api/v1/sync/bulk/immediate` | snake_case response expected by tests/UI contract; implementation used mismatched keys |
| BC-06 | Update inventory quantity | API caller | `PUT /api/v1/inventory {sku, quantity}` | No upper bound on quantity; stale cache afterwards |
| BC-07 | Delete product | Admin UI | `DELETE /api/v1/products/{sku}` | Soft-delete only; resync of trashed row poisoned/duplicated; unknown SKU behaviour inconsistent |
| BC-08 | Health check | Ops / LB | `GET /api/v1/health` | Public; retained |
| BC-09 | Background sync processing | System | Queue worker consumes `SyncProductJob` | Not unique-locked; `retry_after` too low; no failed_jobs table |
| BC-10 | Mock catalogue mode | Developers | `SHOPIFY_USE_MOCK=true` swaps in `MockShopifyClient` | Fabricated SKU fallback in live client at baseline |
| BC-11 | Product description rendering | Admin UI | `v-html` on Shopify description | **Stored XSS vector** (merchant-controlled HTML) |
| BC-12 | Search/filter products in UI | Admin user | Client-side filter over fetched page | Preserved as-is |

Explicit non-capabilities at baseline (important for Phase 3):

- No user accounts, login, roles or per-user authorization.
- No webhooks ingestion route (secret config exists, no endpoint).
- No product create/update (manual CRUD) endpoint — catalogue is Shopify-fed + inventory/delete only.
- No audit log of syncs/deletes beyond Laravel logs.
