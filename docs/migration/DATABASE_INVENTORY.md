# Phase 1 — Database Inventory

## Tables (migrations)

| Migration | Table | Columns (key facts) | Constraints/indexes |
|---|---|---|---|
| `2024_01_01_000001` | `products` | `id`, `sku varchar(50) unique`, `title`, `description text null`, `price int default 0` (minor units), `currency varchar(3) default USD`, `status varchar(20) default draft`, `inventory_quantity int default 0`, `shopify_id varchar(50) null unique`, timestamps, `softDeletes` | indexes: `status`, `created_at`, `(status, inventory_quantity)` |
| `2024_01_01_000002` | `product_variants` | `id`, `product_id FK`, `sku varchar(50)`, `price int`, `currency varchar(3)`, `inventory_quantity int`, `shopify_variant_id varchar(50) null`, `weight decimal(10,2) null`, `weight_unit varchar(10) null`, timestamps | `unique(product_id, sku)`, index `shopify_variant_id` |
| `2024_01_01_000003` *(new in migration)* | `failed_jobs` | Laravel standard failed-jobs table | required by queue `retry_after`/failed-job handling; missing at baseline |
| `2024_01_01_000004` *(new)* | — (constraints on `products`/`product_variants`) | PostgreSQL `CHECK (price >= 0)`, `CHECK (inventory_quantity >= 0)` ×2 tables | No-op on SQLite (tests); additive, non-destructive |

## Data-semantics findings carried into Phase 3

- Money is integer minor units everywhere (frontend `formatPrice` divides by 100 — documented).
- `products.deleted_at` exists (soft delete) but target semantics are **hard delete**
  (repository `forceDelete` incl. trashed rows) to prevent resync poisoning — see decision M-07.
  The column is retained (harmless, reversible) rather than dropped.
- No CHECK constraints at baseline → negative price/inventory were DB-possible; domain objects
  guarded some paths only. Target adds DB-level CHECKs (M-13).
- Baseline had **no production data dump available in this environment**; data validation is
  therefore schema + test-data based (sqlite `:memory:`) plus restore-script safeguards.
  Any production data migration remains an ops task gated by approval — see
  [DATA_AND_COMPATIBILITY_REPORT.md](DATA_AND_COMPATIBILITY_REPORT.md).
