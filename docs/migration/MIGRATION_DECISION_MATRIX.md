# Phase 3 — Migration Decision Matrix

Statuses (§11): NOT STARTED · ANALYZING · PLANNED · IN PROGRESS · IMPLEMENTED · TESTING ·
VERIFIED · BLOCKED · APPROVED DEVIATION · NOT APPLICABLE.
Decisions: PRESERVE · MODERNIZE · REPLACE · REPAIR · EXTEND · MERGE · DEPRECATE · REMOVE ·
COMPATIBILITY ADAPT · REBUILD · NOT APPLICABLE.

Verification evidence shorthand: BE = backend suite (120 passed), FE = frontend suite (68) +
lint/typecheck/build, AUD = composer/npm audit 0, Y/P = YAML/bash parse, N/R = not runtime-verified.

| ID | BC | Legacy implementation | Target implementation | Decision | Justification | Risk | Acceptance criteria | Verification | Status |
|---|---|---|---|---|---|---|---|---|---|
| M-01 | BC-01..07 | No auth; any caller could mutate/delete/sync | `api.token` middleware: Bearer `API_ADMIN_TOKEN`, fail-closed 401, health public; throttle 300/min (60/min sync) | REPAIR (**APPROVED DEVIATION**, interim model) | C-01: open destructive API is unacceptable; full user system = new product scope (deferred E) | Med (breaking B-1) | 401 without/with wrong token; 200 with token; health 200 | BE incl. new `ApiAuthTest` | VERIFIED |
| M-02 | BC-11 | Raw `v-html` of Shopify HTML | DOMPurify allowlist (tags/attrs) + ES-lint note | REPAIR | Stored XSS from merchant-controlled content | Low | `<script`/handlers stripped; formatting kept; tests pass | FE (68) + build | VERIFIED |
| M-03 | BC-02,03 | `toEntity` dropped variants/timestamps; `save()` partial, non-transactional | Mapper keeps variants+timestamps; transactional `save()` reconciles variants (non-empty payload), resurrects trashed rows | REPAIR | Data loss on core read/write paths | Med | Detail returns variants; re-sync updates in place, stable product id | BE (repo/use-case tests) | VERIFIED |
| M-04 | BC-01,04,05 | Response shapes ≠ tests/types (flat meta, camelCase bulk, missing `queued_count`) | Implementation adapted to test-defined contract (nested snake_case meta, `data.inventory`, sync `message+data`, bulk fields) | COMPATIBILITY ADAPT (**APPROVED DEVIATION** B-2/B-3) | Tests are the only consistent spec; frontend types already assumed them | Med | 13 baseline-red tests green without weakening assertions | BE + FE | VERIFIED |
| M-05 | BC-03..05,10 | Shopify client: no timeout, stringly errors, no pagination, fabricated SKUs, env `TypeError` | Timeouts (3s/10s), transient-only retry ×3 (`throw:false`, `Throwable`-typed callback), Link-cursor pagination, `rawurlencode`, generic errors, MCP OAuth gate, negative-inventory clamp | REPAIR + MODERNIZE | Reliability + no invented data; MCP without creds must not fake success | Med | Unit/mocked HTTP tests pass; live Shopify NOT called | BE; live = N/R | VERIFIED (live: NOT STARTED) |
| M-06 | BC-01..07 | Mutations never invalidated cache | Fail-soft invalidation of detail+list keys after sync/inventory/delete | REPAIR | Stale reads after writes | Low | Post-mutation reads fresh; cache failure doesn't fail request | BE | VERIFIED |
| M-07 | BC-07 | Soft delete; unknown SKU ambiguous; resync on trashed rows | Hard delete (`forceDelete` incl. trashed) + `ProductNotFoundException` 404 | REPAIR (**APPROVED DEVIATION** B-5) | Soft-delete poisoned resync; silent success hid errors | Med | Delete unknown → 404; re-sync after delete creates clean row | BE | VERIFIED |
| M-08 | BC-01,04,06 | Unbounded `per_page`/`quantity`; any `shopify_id` string | `per_page` 1–100, `page≥1`; `quantity` ≤ int32 max; `shopify_id~^\d+$`, bulk `distinct` | REPAIR | DoS/input-integrity boundshygiene | Low (B-4) | Invalid inputs → 422 field errors | BE | VERIFIED |
| M-09 | BC-04,09 | Queue job unlocked; `retry_after` 90; no `failed_jobs`; `skip_duplicates` unwired | `ShouldBeUnique`+`uniqueFor=300`; `retry_after` 150; migration `000003`; skip-duplicates wired, bulk IDs deduped | REPAIR | Duplicate concurrent syncs + lost failures | Low | Jobs unique per product; failed jobs recorded (schema) | BE; worker runtime N/R | VERIFIED (runtime: PLANNED) |
| M-10 | — (ops) | Prod compose: Docker Hub `:latest`, optional secrets, password-less Redis possible | GHCR digest images via required env; `APP_KEY`/`API_ADMIN_TOKEN`/`DB_PASSWORD`/`REDIS_PASSWORD` fail-fast; Redis `--requirepass` via `$$VAR` shell + authed healthcheck; queue waits `service_healthy`; logging caps; `no-new-privileges` | REPLACE (**APPROVED DEVIATION** B-7) | Baseline prod deploy could not work as written | High if misapplied (missing env = down, by design) | `docker compose config -q` passes with env, fails fast without | Y/P only; compose-up N/R | IMPLEMENTED (runtime: BLOCKED-no-daemon) |
| M-11 | — (CI) | GH CI unit-only + non-blocking lint + version drift; GitLab dummy; deploy no gate, wrong container | Full CI (Pint/PHPStan/audit/full suites/lint/tests/typecheck/audit/Docker smoke, PHP 8.5, PG16, `workflow_call`); deploy `needs: verify`, tags/dispatch only, `compose exec backend … migrate`, separate prod SSH key; GitLab real pipeline mirroring CI | REPLACE + MODERNIZE | Gates must gate; registries/names must agree | Med | Pipelines parse; first real runs pending | Y/P; runner execution N/R | IMPLEMENTED (execution: NOT STARTED) |
| M-12 | BC-03 | `env()` null → typed ctor `TypeError`; unknown currency/status → `ValueError` 500; missing currencies | `''` defaults + casts (`AppServiceProvider`); safe enum fallback USD/DRAFT on DB read; added JPY/NZD/CHF/SEK/PLN | REPAIR | 500s on read paths for legacy/odd data | Low | Domain tests incl. fallback cases pass | BE | VERIFIED |
| M-13 | BC-06 | No DB integrity for price/inventory | CHECK constraints migration `000004` (pgsql; sqlite no-op) + domain guards kept | EXTEND (additive) | Defence in depth below app layer | Low | Migration runs on pgsql; sqlite suite unaffected | BE (sqlite); pgsql N/R | IMPLEMENTED |
| M-14 | BC-01..12 | FE: sync duplicated, `SyncError` duplicated, raw `$fetch` + localhost fallback, generic errors, `Math.random` ids, Modal SSR leak, inline regexes | Single `utils/api.ts` (`apiBaseUrl` fail-fast, Bearer `apiRequest`, `extractApiError`); sync store sole owner; `SyncError` only in `types/sync.ts`; `useId()`; SSR-guarded Modal + cleanup; shared validators (SKU `[\w./-]`, rewritten email); deduped bulk IDs; null-shopifyId guards | MERGE + REPAIR | One contract owner; SSR correctness | Med | FE 68 tests, lint, typecheck, build green | FE | VERIFIED |
| M-15 | — | npm 23 vulns; composer 42 advisories | `npm audit fix(--force)` + overrides (`tar^8.1.8`, `readdir-glob>minimatch^11.0.13`); `composer update` in-constraint (framework v13.46.0); Larastan added | REPAIR | Known-exploitable deps in build/runtime tree | Med (overrides = compatibility risk) | Audits = 0; suites+build green after | AUD+BE+FE | VERIFIED |
| M-16 | — (image) | Prod: source-before-deps, git/unzip/composer in image, `npm install`, root runtime, `chmod 777` | Backend vendor-stage (no composer in final FS, autoload dumped post-copy); FE `npm ci` + `USER node`; entrypoint dev-only least-privilege perms; php-prod `expose_php=Off`, `save_comments=0` | MODERNIZE | Supply-chain + privilege hygiene, layer caching | Low | Dockerfiles lint-by-inspection; builds N/R | Y/P; build N/R | IMPLEMENTED |
| M-17 | — (edge) | nginx: localhost server_name, no headers/limits, PHP fallthrough, missing prod static root | `server_name _`, headers, `client_max_body_size 32m`, `limit_req_zone` on `/api`, `$connection_upgrade` map, `try_files …=404` (PHP loc), dotfile deny, timeouts, commented TLS 443 template; image bakes `backend/public`, context=repo root | MODERNIZE | Edge defence + working prod static root | Low | `nginx.conf` inspection; `nginx -t` N/R | Y/P | IMPLEMENTED |
| M-18 | — (ops) | Scripts 644/hardcoded/v1/destructive; Makefile v1+v2 mix, unguarded `fresh`, mutating lint | Scripts: env-overridable, `set -euo pipefail`, `umask 077`, tmp+atomic mv, `gzip -t`, sha256, pre-restore backup, `DROP … WITH (FORCE)`, `ON_ERROR_STOP --single-transaction`, trap cleanup, `+x`. Makefile: `docker compose` everywhere, full `.PHONY`, `CONFIRM_FRESH=1` guard, `lint:check`, `setup-hooks` | REPAIR | Data-loss + foot-gun removal | Med (restore still destructive by design, now guarded) | `bash -n` clean; scripts unexecuted (no DB) | Y/P | IMPLEMENTED |
| M-19 | — | `.env.prod.example` = dev copy (debug, `secret`); no `.dockerignore`; gitignore gaps | Real prod examples (blank required secrets incl. `API_ADMIN_TOKEN`); 3 `.dockerignore` files; gitignore: dumps/backups/keys/`.docker/` | REPAIR | Secret leakage + debug-in-prod | Low | Files reviewed; examples contain no real secrets | Inspection | VERIFIED |
| M-20 | — | `RedisCache::flush()` wiped store; `remember*` untyped | `flush()` throws `BadMethodCallException`; `remember*` as typed get/compute/put | REMOVE (behaviour) + REPAIR | Prevents catastrophic shared-cache wipe | Low | PHPStan clean; unit tests pass | BE | VERIFIED |
| M-21 | all | Docs claim Laravel 12/Nuxt 3, `master`/`develop` branches | README corrected; this migration doc set; `docs/SECURITY|TESTING|DEPLOYMENT|OPERATIONS|COMPATIBILITY|MIGRATION_GUIDE|API_DOCUMENTATION|DATABASE_DOCUMENTATION|BUSINESS_CAPABILITIES|MODERNIZATION_REPORT.md` | MODERNIZE | Docs must describe actual implementation (§10) | Low | Docs match lockfiles/routes (spot-checked) | Inspection | VERIFIED |

## Explicitly NOT APPLICABLE / deferred (no silent omission)

| Item | Decision | Status |
|---|---|---|
| Scheduler/cron jobs | NOT APPLICABLE — none exist in repo | NOT APPLICABLE |
| Manual product CRUD endpoints | NOT APPLICABLE today (Shopify-fed catalogue) | NOT APPLICABLE |
| Shopify webhook ingestion | EXTEND (class E) | NOT STARTED — needs approved design |
| Real user accounts/roles (Sanctum) | EXTEND (class E) | NOT STARTED — interim token M-01 |
| Direct TLS termination in nginx | EXTEND (ops) | NOT STARTED — template provided |
| Playwright E2E suite | EXTEND (class D) | NOT STARTED |
| Dropping `deleted_at` column | DEPRECATE candidate | NOT STARTED — requires data migration approval |
| Production data migration/backfill | — | NOT STARTED — no prod dump available; additive migrations only |

## Approval log

| Change | Approval basis | Formal release sign-off |
|---|---|---|
| B-1..B-9 breaking changes (M-01, M-04, M-07, M-08, M-10, M-11) | User instruction "fix all findings" (this session) | **Pending** — required before production deploy (§11) |
| Transitive npm overrides (M-15) | Audit-to-zero requirement | **Pending** review at first prod release |
| Hard-delete semantics (M-07) | Defect repair; no restore feature existed | **Pending** business confirmation |
