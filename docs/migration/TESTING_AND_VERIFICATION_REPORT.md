# Phase 8 — Testing & Verification Report

## Strategy executed

Legacy-vs-target behavioural comparison was performed as: **baseline suite results (13 red) →
same suites against target (all green)**, with assertions unweakened (only change: one frontend
fixture's meta keys to the API's snake_case). Equivalent-input comparison is therefore the
pre-existing test suites plus new auth tests.

## Results (all executed 2026-12-13 sandbox session)

| Suite | Command | Baseline | Target |
|---|---|---|---|
| Backend Unit+Feature+Integration | `php artisan test` | 82P / 13F | **120 passed, 343 assertions** |
| New API auth tests | in suite (`ApiAuthTest`) | — (no auth) | pass (401 no/wrong token, 200 with token, health public) |
| Pint | `vendor/bin/pint --test` | fix-mode only | **pass** |
| PHPStan L6 + Larastan | `vendor/bin/phpstan analyse` | unconfigured | **clean** (19 findings fixed incl. real bug) |
| Frontend unit | `npm run test:unit -- --run` | 68 pass | **68 pass** |
| ESLint | `npm run lint` | broken (no config) | **clean** |
| Type-check | `npm run type-check` | pass | **clean** |
| Frontend build | `npm run build` | not run | **pass** (Nuxt 4.7.1) |
| npm audit | `npm audit` | 23 vulns | **0** |
| Composer audit | `composer audit` | 42 adv. / 9 pkgs | **0** |
| YAML/shell syntax | node yaml + `bash -n` | — | **pass** |
| Docker builds / compose-up / E2E / live Shopify+PG+Redis | — | — | **NOT RUN** (no daemon/credentials) |

## Coverage notes (honest limits)

- No coverage % is claimed: `--coverage` requires a driver (pcov/xdebug) not exercised here;
  `make test-coverage` (min 80) is wired but **unverified**.
- No Playwright E2E exists (script placeholder upstream) — deferred F-04.
- Contract verification = backend Feature tests asserting exact response keys/shapes +
  frontend store tests consuming them. No separate contract-test harness.
- Performance/load testing: **not performed** (no staging). Rate limits/timeouts bound the
  known unbounded behaviours; p95 claims: none.

## CI gating (target)

GitHub CI now runs, as blocking jobs: Pint `--test`, PHPStan + composer audit, **full**
backend suite, frontend tests + typecheck + `npm audit --audit-level=high`, ESLint (no
`continue-on-error`), and Docker build smoke tests for all three images. Deploy requires
`verify` (`workflow_call`) to pass. GitLab CI mirrors lint/test/docker-build. First-runner
execution remains to be observed (NOT VERIFIED on real runners).
