# Phase 6 — Modernization & Enhancement Plan

Classes: **A** target-compatibility-required · **B** defect-required · **C** security/reliability-
required · **D** recommended modernization · **E** optional business enhancement.

## Implemented in this migration

| # | Improvement | Class | Business/technical justification | Benefit | Risk/cost |
|---|---|---|---|---|---|
| E-01 | API auth + throttling (M-01) | C | Open destructive API | Closes unauthenticated mutation | Breaking B-1; token mgmt ops burden |
| E-02 | DOMPurify sanitization (M-02) | C | Merchant-controlled HTML in admin browser | XSS closed | Low; allowlist may strip exotic formatting |
| E-03 | Contract repair to test spec (M-04) | B | 13 failing contract tests; UI types already assumed shapes | Single truthful contract | Breaking B-2/B-3 for old-shape clients |
| E-04 | Shopify client timeouts/retry/pagination (M-05) | B/C/D | Unbounded calls hang workers; catalogues >1 page truncated | Bounded, complete syncs | Retry storms bounded (×3, transient-only) |
| E-05 | Cache invalidation (M-06) | B | Stale reads after mutations | Correctness | Fail-soft; trivial cost |
| E-06 | Queue uniqueness + failed_jobs + retry_after (M-09) | C | Duplicate sync storms; silent job loss | Idempotent-ish processing, debuggable failures | Unique-lock TTL tuning (300s) |
| E-07 | PHPStan/Larastan L6 gating | D | Untyped seams hid a real retry bug | Earlier defect detection | Medium one-time fix cost (done: 19 findings) |
| E-08 | ESLint flat config, blocking CI | D | Lint unrunnable at baseline | Style/logic regressions caught | Low |
| E-09 | Digest-pinned GHCR deploys + verify gate (M-10/11) | C/D | Registry mismatch made prod undeployable-as-written | Reproducible, tested releases | Host must hold GHCR pull creds + full env |
| E-10 | Docker hardening (non-root FE, composer-free prod, perms) | C/D | Root runtime + tooling in prod image | Smaller attack surface | Low |
| E-11 | Backup integrity + guarded restore (M-18) | C | Unverified destructive restores | Recoverable backups | Ops discipline (confirm prompt) |
| E-12 | Audit-to-zero (npm overrides, composer update) | C | 1 critical + 7 high npm; 42 composer advisories | Known-vuln-free tree | Override drift — review per Dependabot |

## Evaluated, deferred (approval/design required — NOT implemented)

| # | Enhancement | Class | Why deferred | Acceptance criteria when approved |
|---|---|---|---|---|
| F-01 | Real user auth (Sanctum) + roles, replacing shared secret | E (C long-term) | Product decision: user model, onboarding, UI login | Per-user audit trail; token model retired; migration guide for clients |
| F-02 | Shopify webhook ingestion (products/update etc.) | E | Needs endpoint design + HMAC verification + idempotency keys | Verified signatures; replay-safe; sync equivalence tests vs polling path |
| F-03 | Direct TLS in nginx (443) | E | Edge already terminates; cert lifecycle is ops decision | Certs mounted, HSTS, HTTP→HTTPS redirect tested |
| F-04 | Playwright E2E suite (BC-01..07 golden paths) | D | Fix-all scope was code+infra repair; E2E needs seeded env in CI | Green E2E in CI on PRs |
| F-05 | Drop `deleted_at`, add audit-log table for syncs/deletes | D/E | Data-model change needing business sign-off (retention?) | Migration + backfill plan + rollback |
| F-06 | Product search server-side (BC-12 today filters one page client-side) | E | UX enhancement; current behaviour preserved intentionally | `?search=` param + pagination meta tests |

No deferred item is documented as done anywhere in this doc set.
