# Phase 1 — Baseline Test Report (pre-fix, `c840f45`)

Executed in-sandbox (PHP 8.4.28 CLI, Node 24) against the unmodified baseline before fixes.
This is the "legacy behaviour" evidence base for regression comparison.

## Backend (`php artisan test`, sqlite `:memory:` via `phpunit.xml` overrides)

| Suite | Result |
|---|---|
| Unit | 82 passed |
| Feature | **9 failed / 11 passed** |
| Integration | **4 failed / 10 passed** |

Failure themes (all contract/mapping defects, I-03/I-06): nested-`meta` expectation,
`data.inventory` shape, sync `message`+`data`, bulk `queued_count`, bulk-immediate snake_case
fields, delete-404, variants-on-read. The failing tests were treated as the **intended contract**
specification (documented decision in the matrix, M-04).

## Frontend

| Check | Baseline |
|---|---|
| `npm run test:unit -- --run` | 68 passed (4 files) |
| `npm run lint` | **FAIL** — no ESLint config existed |
| `npm run type-check` | passed (types drifted from API but internally consistent) |
| `npm audit` | **23 vulnerabilities** (1 critical, 7 high, 13 moderate, 2 low) |

## Dependency audits (baseline)

- `composer audit`: **42 advisories affecting 9 packages** (incl. framework-line issues fixed by
  in-constraint update to laravel/framework v13.46.0).
- Docker: no daemon in sandbox → images/compose **NOT verified at baseline or target**; YAML
  parse-verified only. This limitation carries into the final report.

## Post-fix comparison (target, executed)

| Check | Baseline | Target |
|---|---|---|
| Backend all suites | 82P / 13F | **120 passed** (343 assertions) |
| Pint `--test` | n/a (fix-mode in Makefile) | pass |
| PHPStan L6 + Larastan | not configured | clean |
| Frontend unit | 68 passed | 68 passed |
| Frontend lint | broken | clean |
| Frontend type-check | pass | clean |
| Frontend build | not re-run at baseline | pass (Nuxt 4.7.1) |
| npm audit | 23 | **0** |
| composer audit | 42 / 9 pkgs | **0** |

Regression verdict: baseline-passing tests still pass; the 13 baseline failures now pass against
the corrected implementation (no test weakening — one frontend test fixture was updated only to
the snake_case meta keys the API actually sends).
