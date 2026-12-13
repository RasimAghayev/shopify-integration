# Phase 8 — Quality Assessment

| Dimension | Baseline | Target | Evidence |
|---|---|---|---|
| Correctness | 13 backend tests red; variants/timestamps lost; contract drift | 120/120 backend, 68/68 frontend | test runs |
| Maintainability | Duplicated sync paths/types; ad-hoc `$fetch`; mutating lint | Single API utility + sync owner; Larastan L6; Pint check-mode | phpstan/pint/eslint clean |
| Testability | sqlite tests existed but CI skipped 2/3 suites | Full suites gating in GH+GitLab CI; TestCase seeds auth token | CI config + local runs |
| Reliability | Unbounded HTTP, no queue uniqueness, stale cache, no failed_jobs | Timeouts/bounded retry, unique jobs, invalidation, failed_jobs, DB CHECKs | code + tests; live worker unverified |
| Security | Open API, XSS, 65 known-vuln advisories total | Authed+throttled API, sanitized HTML, 0 advisories | audits + ApiAuthTest |
| Observability | Laravel logs only; no healthchecks alignment (redis ping pre-auth) | Health endpoints retained; authed Redis check; nginx access/error logs; log caps | config inspection |
| Performance | Unbounded pagination; source-before-deps builds | per_page ≤100 cap; layered Docker builds; build cache in CI | config + build pass |
| Scalability | Queue present but duplicate-prone | Unique jobs per product; stateless web tier (sessions in Redis) | config |
| Availability | Prod deploy broken (registry/container mismatch) | Digest deploys + verify gate; rollback by digest | workflow inspection; first deploy unverified |
| Resource consumption | No log caps | json-file rotation 10m×3 on all services | compose |

## Known quality gaps (not hidden)

- No E2E tests (F-04 deferred). No coverage measurement executed (driver unavailable here).
- No load/performance testing. No accessibility audit of the Nuxt UI was in scope.
- PHPStan level 6 (not max): stricter levels may surface more findings; raising the bar is a
  candidate D-class follow-up once CI has baked at L6.
- `docs/TECHNICAL_DEBT.md` / `REPOSITORY_AUDIT.md` pre-date this migration; items TD-* are
  dispositioned via matrix M-01..M-21 rather than rewritten in place.
