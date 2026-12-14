# Migration Guide — Legacy Baseline → Modernized Target

Full evidence trail: `docs/migration/` (start at its `README.md`).

## What changed (one screen)

1. **API security**: Bearer-token auth (`API_ADMIN_TOKEN`) + throttling on everything except
   `/api/v1/health`; global exception mapping (401/404/422/429/502).
2. **Contract repair**: implementation now matches the test-defined contract (nested
   `meta{per_page,last_page}`, `data.inventory`, sync `message+data`, bulk `queued_count`,
   bulk-immediate snake_case). **Breaking** for old-shape clients.
3. **Data integrity**: variants/timestamps preserved on read/write, transactional saves with
   variant reconciliation, hard delete + 404, cache invalidation, DB CHECK constraints,
   `failed_jobs` table, unique queue jobs (`retry_after` 150).
4. **Shopify client**: timeouts, transient-only retries, cursor pagination, encoded IDs,
   no fabricated SKUs, MCP OAuth gate, generic errors.
5. **Frontend**: DOMPurify-sanitized descriptions, single typed `utils/api.ts` (auth + errors),
   sync logic merged into the sync store, ESLint working, fail-fast API base URL.
6. **Supply chain**: composer audit 42→0, npm audit 23→0 (documented overrides), Larastan L6.
7. **Infra/CI/CD**: GHCR digest-pinned prod deploys with a `verify` gate; real GitHub + GitLab
   pipelines (full suites, blocking lint, PHP 8.5/PG16 parity, Docker smoke builds);
   hardened Dockerfiles/nginx; safe backup/restore scripts; `docker compose` v2 Makefile.

## Upgrade steps for an existing deployment

1. Review `docs/migration/BREAKING_CHANGES_REPORT.md`; obtain sign-off for B-1..B-9.
2. Prepare host `.env` with **all** required vars (see `docs/DEPLOYMENT.md`) — generation:
   `openssl rand -hex 32` for `API_ADMIN_TOKEN`/`REDIS_PASSWORD`; `php artisan key:generate`
   for `APP_KEY` (once, then keep stable).
3. `docker compose -f infrastructure/docker-compose.prod.yml config -q` (must pass silently).
4. Take a backup: `./infrastructure/scripts/backup-database.sh`.
5. Pull digest-pinned images, `up -d`, `php artisan migrate --force` (additive only).
6. Smoke: `curl localhost:8000/health` (nginx), `curl -H "Authorization: Bearer …" /api/v1/health`,
   load UI, run one sync.
7. Rollback if needed: redeploy previous digests; additive migrations are safe to leave.

## Rules for the next major-version bump

Redo Phase 2 (target analysis) from official upgrade guides before touching source; keep
contract changes behind explicit approval; never reintroduce insecure env defaults in prod.
