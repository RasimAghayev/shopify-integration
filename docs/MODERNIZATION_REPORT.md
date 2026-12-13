# Modernization Report

Summary of the legacy-baseline (`c840f45`) → modernized-target evolution.
Detail: `docs/migration/` (decision matrix M-01..M-21 is the authoritative record).

## Outcome in numbers (executed)

- Backend tests: 82 passed + 13 failed → **120 passed** (full Unit+Feature+Integration).
- Frontend: 68 passed throughout; lint went from *broken* to *clean*; type-check clean; build passes.
- Vulnerabilities: npm 23 (1C/7H) → **0**; composer 42 advisories → **0**.
- Static analysis: none gating → **PHPStan L6 + Larastan clean** (19 findings fixed, incl. a
  real retry-callback signature bug); Pint check-mode enforced in CI.
- CI/CD: unit-only/non-blocking/dummy pipelines → full blocking gates on GitHub **and** GitLab,
  digest-pinned GHCR deploys with a verify gate, working container/service names.

## What kind of migration was this?

Not a framework-major jump (baseline lockfiles already had Laravel 13 / Nuxt 4). It was a
**correctness + security + operability modernization**: contract repair to the test-defined API,
authn/throttling, data-integrity (variants, transactions, CHECKs, queue hygiene), Shopify client
hardening, frontend single-API-layer + XSS sanitization, and a complete CI/CD/compose repair.
Honest framing matters: calling this a "version upgrade" would misdescribe the work.

## Behaviour changes requiring sign-off

See `docs/migration/BREAKING_CHANGES_REPORT.md` (B-1..B-9): Bearer auth (fail-closed), nested
snake_case contract, tightened validation, hard-delete semantics, digest-pinned prod deploys.
Implemented under the user's "fix all" instruction; **formal release approval still pending**.

## Deferred (explicitly not done)

Real user auth (F-01), Shopify webhooks (F-02), in-nginx TLS (F-03), Playwright E2E (F-04),
audit-log/`deleted_at` removal (F-05), server-side search (F-06). Docker/live-service
verification also remains (no daemon in the migration sandbox) — see FINAL_VERIFICATION_REPORT.
