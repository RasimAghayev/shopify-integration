# Phase 7 — Data & Compatibility Validation

## Schema validation

- Migrations `000001`–`000004` run cleanly on SQLite (test suite green) — `000004` CHECK
  constraints are PostgreSQL-only by design (SQLite cannot add CHECKs post-hoc; guarded no-op).
- **PostgreSQL execution of `000004` is NOT VERIFIED in this sandbox** (no Docker/PG service).
  SQL is plain `ALTER TABLE … ADD CONSTRAINT … CHECK (price >= 0)` etc.; first staging
  `migrate` must confirm. Rollback: `ALTER TABLE … DROP CONSTRAINT …` (documented in the
  migration's `down()`).

## Data integrity checks performed

- Repository tests: variant reconciliation (add/update/remove on re-sync), trashed-row
  resurrection on save, hard-delete incl. trashed rows, stable product IDs across updates.
- Domain/validation tests: SKU charset+length, price/inventory non-negative guards,
  currency/status fallback on read (no `ValueError` 500s), shopify_id digits-only, distinct bulk.
- Frontend tests: store pagination meta (snake_case), sync/bulk result mapping, validators.

## Contract compatibility

See [BREAKING_CHANGES_REPORT.md](BREAKING_CHANGES_REPORT.md) B-1..B-9. Summary: the only
consumers in-repo (Nuxt frontend) were migrated in the same change set; external API consumers
(if any exist outside this repo) must adopt the test-defined contract + Bearer token.

## Integration validation status

| Integration | Status |
|---|---|
| Shopify Admin REST / MCP | ⏸ NOT VERIFIED live (no credentials in sandbox). Client paths covered by unit tests with mocked HTTP; MCP correctly refuses without OAuth creds |
| PostgreSQL 16 | ⏸ NOT VERIFIED live (sqlite tests only) |
| Redis 7 (cache/queue/session + prod password) | ⏸ NOT VERIFIED live |
| Queue worker end-to-end (`SyncProductJob`) | ⏸ NOT VERIFIED live; job class + schema verified |
| GHCR pull on prod host | ⏸ NOT VERIFIED — host needs long-lived GHCR read credentials (the old workflow's `GITHUB_TOKEN` login at deploy time was removed as it expires; see DEPLOYMENT.md) |
| Backup → restore round-trip | ⏸ NOT VERIFIED live; scripts syntax-checked, design reviewed (pre-backup, checksum, single-transaction) |

## Rollback & recovery

1. **Code/images:** redeploy previous GHCR digest (digests are immutable identifiers);
   prod compose env vars are host-side, unchanged by image rollback.
2. **DB:** migrations are additive (`failed_jobs`, CHECKs). Leaving them in place after a code
   rollback is safe. CHECK constraints could reject writes the old code allowed (negative
   values) — old code's domain guards already rejected those, so no new data-loss window.
3. **Data loss event:** `infrastructure/scripts/backup-database.sh` (nightly recommended) → restore via
   `infrastructure/scripts/restore-database.sh` (guarded; creates pre-restore backup first).
