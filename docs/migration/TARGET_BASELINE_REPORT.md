# Phase 4 — Target Baseline Report

The target baseline was **not** created by importing legacy code into a fresh scaffold
(Phase 4 ideal); the existing Laravel 13/Nuxt 4 codebase *was* the target-version foundation, so
the baseline was validated in place after modernization. This deviation from the generic
MASTER PROMPT flow is recorded here explicitly.

## Independent build/run evidence (target)

| Check | Result | Evidence |
|---|---|---|
| Backend test suite | ✅ 120 passed (343 assertions) | `php artisan test` (full: Unit+Feature+Integration) |
| Pint | ✅ pass | `vendor/bin/pint --test` |
| PHPStan L6 + Larastan | ✅ clean | `vendor/bin/phpstan analyse` (2GB) |
| Composer audit | ✅ 0 advisories | `composer audit --format=summary` |
| Frontend unit tests | ✅ 68 passed | `npm run test:unit -- --run` |
| ESLint | ✅ clean | `npm run lint` |
| Type-check | ✅ clean | `npm run type-check` |
| Nuxt production build | ✅ succeeds | `npm run build` (Nuxt 4.7.1) |
| npm audit | ✅ 0 vulnerabilities | `npm audit` |
| YAML (compose ×2, workflows ×2, dependabot, GitLab) | ✅ parse | node `yaml` parser |
| Shell scripts | ✅ syntax | `bash -n` (+x set) |
| Docker image builds / compose-up / live PG+Redis / live Shopify | ⚠ **NOT VERIFIED** | no Docker daemon in sandbox (`which docker` empty) |

## Baseline gate verdict

- **Code baseline: PASSES** all executable gates.
- **Runtime baseline: BLOCKED** on Docker availability — first actions on a Docker host:
  `docker compose build && docker compose up -d && make test` (dev), then prod
  `docker compose -f infrastructure/docker-compose.prod.yml config -q` with a full host `.env`.
  Status for M-10/M-11/M-16/M-17 runtime aspects: IMPLEMENTED, verification NOT STARTED.
