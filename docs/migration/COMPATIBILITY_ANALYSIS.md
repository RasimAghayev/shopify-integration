# Phase 2 — Compatibility Analysis

## Matrix (verified in sandbox unless noted)

| Surface | Baseline | Target | Compatible? |
|---|---|---|---|
| PHP CLI tests | 8.4.28 (sandbox-installed) | 8.4.28 | ✅ 120 passed |
| PHP Docker | 8.5-fpm-alpine | 8.5-fpm-alpine | ⚠ NOT runtime-verified (no Docker daemon) — same base image/tag family, Dockerfiles parse-checked only |
| Node | 24 (sandbox) / 26 (Docker) | 24 / 26 | ✅ tests+lint+typecheck+build on 24; 26 is Docker/CI-only here |
| PostgreSQL | 16 (compose) / CI 15 | 16 everywhere | ✅ config-aligned; runtime NOT verified in sandbox (tests use sqlite) |
| SQLite (tests) | `:memory:` | `:memory:` + no-op CHECK migration | ✅ full suite green |
| Redis | 7, no auth | 7, auth required in prod | ✅ config-level; ⚠ live Redis NOT verified (no daemon) |
| API contract | drifted/buggy shapes | test-defined contract | ⚠ **Intentionally breaking** — B-1..B-5 in BREAKING_CHANGES_REPORT |
| DB schema | 2 migrations | +2 additive migrations | ✅ backward-compatible DDL; soft-delete column retained |
| Frontend build | Nuxt 4.6.x lock | Nuxt 4.7.1 lock | ✅ build passes |
| Shopify API version | env `2024-04` example / `2026-01` code default | unified `2026-01` | ✅ config; ⚠ live Shopify NOT verified (no credentials) |

## Compatibility decisions

1. **Contract authority = existing tests.** Where implementation and tests disagreed, the
   implementation changed (tests encoded the intended API; several were also the *only*
   specification of meta/bulk shapes the frontend types already assumed). COMPATIBILITY ADAPT.
2. **Additive-only DB changes.** No column/table drops; hard-delete is a runtime-semantics change,
   not a schema break. Rollback = redeploy previous image; migrations `000003/000004` are safe to
   leave in place.
3. **Env fail-fast over defaults.** Prod compose uses `:?` required vars; dev compose keeps
   explicit dev-only defaults bound to `127.0.0.1`. Misconfiguration now fails at
   `docker compose config` instead of at runtime (or silently insecurely).
4. **Transitive npm overrides** (`tar`, `readdir-glob>minimatch`) are the one deliberate
   compatibility risk: they force patched transitive versions ahead of upstream nitropack.
   Mitigated by full frontend test+build pass; revisit when upstream pins advance
   (Dependabot will surface). Documented in `frontend/package.json` overrides.

## Unverified surfaces (explicit)

Docker image builds/runs, live PostgreSQL/Redis, ghcr.io pull from a prod host, Shopify live
calls, GitHub/GitLab CI execution on their runners, and `nginx -t` inside a container. YAML and
shell syntax were parse-verified locally (node `yaml`, `bash -n`). First CI run on a real runner
and a staging compose-up are the required next verification steps (see FINAL_VERIFICATION_REPORT).
