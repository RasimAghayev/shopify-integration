# Business Capabilities (target)

Canonical inventory with baseline defects: `docs/migration/BUSINESS_CAPABILITIES_INVENTORY.md`
(BC-01..BC-12). Target behaviour:

- **BC-01/02** Browse products (paginated, `per_page` ≤100) and view detail **with variants**.
- **BC-03** Sync one Shopify product by numeric ID (queued job or immediate path; transactional
  save, variants reconciled, timestamps preserved).
- **BC-04/05** Bulk sync queued (`queued_count`) or immediate (per-item success/failure report);
  duplicate IDs are de-duplicated/validated.
- **BC-06** Set inventory quantity by SKU (bounded, cache-invalidating).
- **BC-07** Delete product by SKU — hard delete, 404 if unknown.
- **BC-08** Public health check.
- **BC-09** Background processing via unique, retry-bounded queue jobs with a `failed_jobs` trail.
- **BC-10** Mock catalogue mode for dev/tests (`SHOPIFY_USE_MOCK=true`).
- **BC-11** Product descriptions render sanitized HTML only (DOMPurify allowlist).
- **BC-12** Client-side search/filter in the UI (unchanged).

Non-capabilities (unchanged, intentional): no user accounts/roles (shared-secret API token —
see `docs/SECURITY.md`), no manual product CRUD, no webhook ingestion (deferred F-02),
no audit-log UI.
