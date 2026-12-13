# Phase 2 — Target Version Analysis

**Sources used:** `backend/composer.json` + `composer.lock`, `frontend/package.json` +
`package-lock.json`, Dockerfiles/compose pins, and executed local toolchains (PHP 8.4.28 CLI in
sandbox; Docker targets PHP 8.5). No vendor release-note claims are made beyond what the
lockfiles/toolchains in this repo prove.

## Target stack (verified in-repo)

| Layer | Target | Evidence |
|---|---|---|
| PHP | `^8.4` composer; **8.5** Docker/CI | `backend/composer.json`, `backend/docker/Dockerfile` (`php:8.5-fpm-alpine`), CI `php-version: 8.5` |
| Laravel | `^13.0`, lock **v13.46.0** | `composer.lock` after in-constraint `composer update` |
| Larastan/PHPStan | Larastan `^3.9`, PHPStan `^2.1`, level 6 | `phpstan.neon` includes `vendor/larastan/larastan/extension.neon` |
| Nuxt | `^4.6.3`, lock **4.7.1** | `frontend/package.json`, `package-lock.json` |
| Vue / Pinia | Vue `^3.4`, Pinia `^3`, `@pinia/nuxt ^0.11`, vue-router `^5` | `package.json` |
| Node | **26** (Docker/CI) | Dockerfiles, workflows (sandbox Node 24 also runs tests/build) |
| PostgreSQL | **16-alpine** | compose + CI aligned |
| Redis | **7-alpine** | compose + CI |
| nginx | **1.28-alpine pin** (⚠ tag unverified — Docker Hub rate-limited; Dependabot watches it) | `infrastructure/docker/nginx/Dockerfile` |

## What "target" means for this migration

The baseline lockfiles were already on Laravel 13 / Nuxt 4 — there was **no major framework
jump to perform**. The real target-version work was adopting the *current supported operational
conventions* around those versions:

- PHP 8.5 parity across Docker **and** CI (was 8.4-only CI).
- Lockfile freshness within existing constraints (composer audit 42→0; npm 23→0 with two
  documented transitive overrides, §Phase 6).
- Native tooling: Pint `--test` in CI (not fix-mode), PHPStan+Larastan level 6, ESLint flat
  config via `@nuxt/eslint`, `npm ci` in Docker/CI.
- Laravel-native mechanisms used correctly: form-request validation bounds, `ShouldBeUnique`
  queue jobs, cache invalidation via the cache repository, global exception mapping,
  `failed_jobs` table, DB CHECK constraints.
- Nuxt 4 conventions: `useId()` (SSR-stable ids), runtime config without localhost fallback,
  single typed API utility (`$fetch` wrapper) instead of per-store ad-hoc calls.

## Intermediate-version note

Because baseline already resolved Laravel 13/Nuxt 4, no intermediate-major migration path
(e.g. Laravel 11→12→13) existed inside this repo's lockfiles. Any future major bump must redo
Phase 2 against that version's official upgrade guide before touching source (gate retained in
MIGRATION_GUIDE).
