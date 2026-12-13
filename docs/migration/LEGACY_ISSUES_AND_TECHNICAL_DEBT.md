# Phase 1 — Legacy Issues & Technical Debt

Severity: C=Critical, H=High, M=Medium, L=Low. "Disposition" points at the decision matrix row.
Pre-existing tracking: `docs/TECHNICAL_DEBT.md` (TD-01..TD-21) and `docs/REPOSITORY_AUDIT.md`
were used as cross-reference; TD-02 (stale composer lock) is resolved by the in-constraint update.

| # | Sev | Issue (baseline evidence) | Disposition |
|---|---|---|---|
| I-01 | C | No API authentication/authorization; destructive routes open | M-01 REPAIR (Bearer token, interim) |
| I-02 | C | Stored XSS: raw `v-html` of Shopify description (BC-11) | M-02 REPAIR (DOMPurify allowlist) |
| I-03 | H | Variants + timestamps dropped on DB read (`toEntity`/merge) | M-03 REPAIR |
| I-04 | H | `save()` not transactional; variant reconciliation absent; trashed-row resync broken | M-03/M-07 REPAIR |
| I-05 | H | Delete: soft-delete only, unknown-SKU inconsistency, resync duplicates | M-07 REPAIR → hard delete |
| I-06 | H | API contract drift (meta nesting, bulk snake_case, sync `message/data`) — 13 tests red | M-04 COMPATIBILITY ADAPT (impl → test-defined contract) |
| I-07 | H | Shopify client: no timeouts, unbounded/no retry policy, no cursor pagination, unencoded IDs, fabricated SKU fallback, leaky errors | M-05 REPAIR/MODERNIZE |
| I-08 | H | Prod deploy broken: Docker Hub `:latest` vs GHCR builds; `docker exec shopify-backend` (no such container); no test gate; staging job targeted nonexistent `develop` | M-10/M-11 REPLACE (digest-pinned GHCR + `verify` job) |
| I-09 | H | GitLab CI dummy (echo only) | M-11 REPLACE (real pipeline) |
| I-10 | H | GitHub CI: Unit-only backend gate, lint non-blocking, PHP 8.4≠Docker 8.5, PG15≠16, dead `develop` branch | M-11 MODERNIZE |
| I-11 | M | Cache never invalidated on sync/inventory/delete (stale reads) | M-06 REPAIR |
| I-12 | M | Pagination `per_page` unbounded; `quantity` unbounded; `shopify_id` unvalidated (any string) | M-08 REPAIR |
| I-13 | M | Queue: no unique lock, `retry_after` 90 < timeout×tries, missing `failed_jobs` table, `skip_duplicates` unwired | M-09 REPAIR |
| I-14 | M | Env typing: `env()` null into typed params (`TypeError`); currency/status `ValueError` 500s on unknown DB values; missing currencies (JPY/NZD/CHF/SEK/PLN) | M-12 REPAIR |
| I-15 | M | Frontend: duplicate `syncProduct`/`SyncError`, camelCase type drift, `Math.random` SSR hydration id, Modal `document` SSR/unmount leak, localhost API fallback, swallowed API errors | M-14/MERGE/REPAIR |
| I-16 | M | ESLint had no config → lint unrunnable | M-14 REPAIR (`@nuxt/eslint` flat config) |
| I-17 | M | npm 23 vulns (1C/7H), composer 42 advisories | M-15 REPAIR (audit fixes + overrides) |
| I-18 | M | Dockerfiles: prod copied source before deps (poor caching), git/unzip/composer shipped in prod, `npm install` not `npm ci`, prod ran as root, entrypoint `chmod -R 777` | M-16 MODERNIZE |
| I-19 | M | nginx: `server_name localhost`, no headers/limits/body-size, `try_files` in PHP location fell through, prod static root missing in image | M-17 MODERNIZE |
| I-20 | M | backup/restore: mode 644, hardcoded paths/users, `docker-compose` v1, restore destructive + unverified, temp-file leak on failure | M-18 REPAIR |
| I-21 | L | Makefile: mixed compose v1/v2, incomplete `.PHONY`, unguarded `fresh` (`down -v`), `lint` mutated code (Pint fix) | M-18 REPAIR |
| I-22 | L | `.env.prod.example` identical to dev (debug on, `secret` password); no `.dockerignore`; `.gitignore` missed dumps/backups/keys | M-19 REPAIR |
| I-23 | L | `RedisCache::flush()` wiped whole store (unused but dangerous); `remember*` generics untyped | M-20 REMOVE-guarded (throws) + REPAIR |
| I-24 | L | Docs stale: README says Laravel 12 / Nuxt 3; branches `master`/`develop` referenced but nonexistent | M-21 MODERNIZE (docs updated) |
| I-25 | M | Redis prod: `--requirepass ${REDIS_PASSWORD:-}` could start password-less; healthcheck unauthenticated | M-17 REPAIR (required password, shell-expanded) |
