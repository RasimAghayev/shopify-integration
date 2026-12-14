# Operations

## Day-2 commands (Makefile, Compose v2)

| Task | Command |
|---|---|
| Dev up/down/logs | `make up` / `make down` / `make logs` |
| Tests / quality | `make test` · `make lint` (check) · `make lint-fix` · `make analyse` · `make quality` |
| Prod up/down/logs | `make prod-up` / `make prod-down` / `make prod-logs` |
| Prod deploy (manual host) | `make prod-deploy` (config check → pull → up → migrate → caches) |
| Clear prod caches | `make prod-cache-clear` |
| Backup DB | `make prod-backup` → `infrastructure/scripts/backup-database.sh` |
| Git hooks (gitleaks) | `make setup-hooks` |

## Backups

`infrastructure/scripts/backup-database.sh` (env: `BACKUP_DIR`, `COMPOSE_FILE`, `DB_USERNAME`,
`DB_DATABASE`, `RETENTION_DAYS=7`): `pg_dump` → gzip to temp → atomic rename → `gzip -t` →
`.sha256` checksum written → older backups pruned. Files are `db_YYYYMMDD_HHMMSS.sql.gz`,
`umask 077`. Schedule nightly via host cron; copy off-host (not implemented in-repo).

Restore: `infrastructure/scripts/restore-database.sh <file.sql.gz>` — verifies gzip+checksum, creates a
**pre-restore backup first**, requires typing `yes` (or `CONFIRM_RESTORE=yes`), drops with
`WITH (FORCE)`, recreates, restores with `ON_ERROR_STOP=1 --single-transaction`.

## Health & observability

- `GET /api/v1/health` → `{"status":"ok"}` (public, for LB/uptime checks).
- nginx `GET /health` → `200 OK` (container HEALTHCHECK target).
- Container healthchecks: backend php-fpm, frontend wget spider,
  Postgres `pg_isready`, Redis authenticated `PING`.
- Logs: Laravel (`storage/logs`, stack channel) + container json-file (10 MB × 3 rotation);
  nginx access/error logs inside the nginx container. No external APM/metrics stack in-repo.

## Queue operations

- Worker: `php artisan queue:work --tries=3 --timeout=90 …` (prod container `si-queue`).
- Jobs are unique per product (`ShouldBeUnique`, 300 s lock); failures land in `failed_jobs`.
- Inspect/retry: `php artisan queue:failed`, `php artisan queue:retry all` (host/container).
- `retry_after` = 150 s (must stay > job timeout envelope).

## Credential rotation

- `API_ADMIN_TOKEN`: generate new value, update host `.env` (backend+queue+frontend use the
  same var in prod compose), `docker compose -f infrastructure/docker-compose.prod.yml up -d` to roll;
  old token invalid immediately. Rotate on staff departure / suspected leak.
- Shopify token/secret: rotate in Shopify admin, update host env, roll containers.
- `DB_PASSWORD`/`REDIS_PASSWORD`: changing DB password requires Postgres role update +
  volume consideration — do not rotate blindly; see runbook owner.

## PostgreSQL major upgrade (16 → 19)

**Status: rehearsed and executed.** Rehearsal run
<https://github.com/RasimAghayev/shopify-integration/actions/runs/49417505227>
passed end-to-end (migrate + probe rows on PG16 → dump/restore → migrate +
row-count compare + Unit tests on PG19); compose images were then bumped to
`postgres:19-alpine`. CI services run `postgres:19-alpine`, so migrations and
the test suite are continuously proven on 19.

Chosen path: **dump/restore** (`pg_dump -Fc` → `pg_restore`), not `pg_upgrade`
(no in-place binary upgrade with Docker volumes; dump/restore is slower but
simple, verifiable, and rollback-friendly).

1. **Backup first**: `infrastructure/scripts/backup-database.sh` (verified gzip +
   checksum). Confirm the artifact exists and `scripts/restore-database.sh` can
   read it. This backup is the rollback point.
2. **Maintenance window**: stop writers (queue worker + backend traffic). Redis
   queue survives; in-flight jobs re-run after the window or land in `failed_jobs`.
3. **Dump**: `pg_dump` (PG16 client or container) in custom format (`-Fc`) from
   the 16 volume.
4. **Swap image**: `postgres:16-alpine` → `postgres:19-alpine` in
   `infrastructure/docker-compose.yml` and `docker-compose.prod.yml`; fresh data
   directory (never point PG19 at a PG16 data dir).
5. **Restore**: `pg_restore` into PG19; run `php artisan migrate --force`
   (expect no pending migrations, or only additive ones from the target release).
6. **Verify**: row counts on key tables (products etc.) match pre-dump counts;
   run the backend suite against PG19; smoke-test API read/write paths.
7. **Rollback** (if verification fails): restore the step-1 backup into a fresh
   PG16 volume, flip the image tag back, restart. Keep the PG16 volume untouched
   until step 6 passes.

Rehearsal evidence: the dispatch-only `pg-upgrade-rehearsal.yml` workflow runs
steps 3–6 against throwaway PG16/PG19 services (migrate + probe data on 16 →
dump/restore to 19 → migrate + row-count compare + Unit tests on 19). Run it
from the branch/PR that bumps the image, and attach the green run to the PR.
