# Compatibility

Canonical detail: `docs/migration/COMPATIBILITY_ANALYSIS.md` and
`docs/migration/BREAKING_CHANGES_REPORT.md`. Summary:

## Supported versions (target)

- PHP `^8.4` (composer); Docker/CI use **8.5**. Laravel `^13.0` (lock v13.46.0).
- Node **26** Docker/CI (tests/build also verified on Node 24). Nuxt `^4.6.3` (lock 4.7.1), Vue 3.
- PostgreSQL **16**, Redis **7**, nginx **1.28-alpine** (pin; tag existence unverified at
  migration time — Dependabot watches it).

## Breaking changes vs the pre-fix baseline (approval required)

B-1 Bearer auth on all API routes except health (fail-closed) · B-2 nested snake_case pagination
`meta` · B-3 snake_case bulk/sync payloads · B-4 tightened validation bounds · B-5 hard-delete
semantics + 404s · B-6 SKU charset widened (`.`, `/`) · B-7 prod compose requires GHCR digest
images + mandatory secrets/Redis password · B-8 GitLab pipeline job names · B-9 `make lint` is
check-only.

DB compatibility is additive-only (new `failed_jobs` table + CHECK constraints; `deleted_at`
column retained). Frontend in-repo was migrated to the new contract in the same change set.

## Known compatibility risks

- npm transitive overrides (`tar`, `readdir-glob>minimatch`) — patched versions forced ahead of
  upstream nitropack pins; suites+build pass. Revisit when upstream catches up.
- Docker/runtime and live Shopify/Postgres/Redis were **not** executable in the migration
  sandbox; first staging bring-up is a required verification step.
