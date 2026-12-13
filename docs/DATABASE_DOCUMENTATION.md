# Database Documentation

PostgreSQL 16 in Docker/prod; SQLite `:memory:` for tests. Migrations are additive-only.

| Table | Migration | Key columns | Constraints |
|---|---|---|---|
| `products` | `2024_01_01_000001` | `id`, `sku varchar(50) UNIQUE`, `title`, `description text?`, `price int` (minor units, default 0), `currency varchar(3)` default USD, `status varchar(20)` default draft, `inventory_quantity int` default 0, `shopify_id varchar(50)? UNIQUE`, timestamps, `deleted_at?` (legacy soft-delete; runtime now hard-deletes — column retained) | indexes on `status`, `created_at`, `(status, inventory_quantity)`; CHECKs from `000004` |
| `product_variants` | `2024_01_01_000002` | `id`, `product_id FK→products`, `sku varchar(50)`, `price int`, `currency varchar(3)`, `inventory_quantity int`, `shopify_variant_id varchar(50)?`, `weight decimal(10,2)?`, `weight_unit varchar(10)?`, timestamps | `UNIQUE(product_id, sku)`; CHECKs from `000004` |
| `failed_jobs` | `2024_01_01_000003` | Laravel standard (`uuid`, `connection`, `queue`, `payload`, `exception`, `failed_at`) | added by migration (absent at baseline) |
| — | `2024_01_01_000004` | PostgreSQL `CHECK (price>=0)`, `CHECK (inventory_quantity>=0)` on both tables | No-op on SQLite; reversible in `down()` |

Semantics: catalogue rows are Shopify-fed (sync creates/updates by `shopify_id`/SKU, variants
reconciled transactionally); inventory updates write `inventory_quantity`; DELETE hard-removes
the product and its variants. Backup/restore: see `docs/OPERATIONS.md`.
