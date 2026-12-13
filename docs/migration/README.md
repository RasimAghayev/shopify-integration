# Legacy Migration & Modernization — Index

**Baseline (legacy):** commit `c840f45` ("ci: add validation pipeline"), branch state before the
"fix all" modernization session.
**Target:** current working tree on branch `kilo/balanced-ember-er2` (uncommitted at time of writing).
**Framing:** this repository was already on a modern stack at baseline (Laravel 13 / Nuxt 4 in
lockfiles). The "legacy" system audited here is therefore the **pre-fix baseline implementation and
its operational defects**, not an old framework version. Framework-version deltas that *did* exist
(Docker PHP 8.5 vs composer `^8.4`, Nuxt lockfile drift, stale docs claiming Laravel 12 / Nuxt 3)
are treated in Phase 2.

> Honesty rule (MASTER PROMPT §12): nothing below claims 100% completeness or formal standards
> compliance without evidence. Statuses use the §11 vocabulary. Items that could not be executed
> in this sandbox (Docker daemon unavailable) are marked accordingly.

## Phase deliverables

| Phase | Document | Status |
|---|---|---|
| 1 | [LEGACY_SYSTEM_INVENTORY.md](LEGACY_SYSTEM_INVENTORY.md) | VERIFIED (code inspection) |
| 1 | [BUSINESS_CAPABILITIES_INVENTORY.md](BUSINESS_CAPABILITIES_INVENTORY.md) | VERIFIED |
| 1 | [ARCHITECTURE_BASELINE.md](ARCHITECTURE_BASELINE.md) | VERIFIED |
| 1 | [DEPENDENCY_INVENTORY.md](DEPENDENCY_INVENTORY.md) | VERIFIED |
| 1 | [DATABASE_INVENTORY.md](DATABASE_INVENTORY.md) | VERIFIED |
| 1 | [API_AND_INTEGRATION_INVENTORY.md](API_AND_INTEGRATION_INVENTORY.md) | VERIFIED |
| 1 | [LEGACY_ISSUES_AND_TECHNICAL_DEBT.md](LEGACY_ISSUES_AND_TECHNICAL_DEBT.md) | VERIFIED |
| 1 | [BASELINE_TEST_REPORT.md](BASELINE_TEST_REPORT.md) | VERIFIED (executed) |
| 2 | [TARGET_VERSION_ANALYSIS.md](TARGET_VERSION_ANALYSIS.md) | VERIFIED (lockfiles + local toolchains) |
| 2 | [BREAKING_CHANGES_REPORT.md](BREAKING_CHANGES_REPORT.md) | VERIFIED |
| 2 | [DEPRECATED_AND_REMOVED_FEATURES.md](DEPRECATED_AND_REMOVED_FEATURES.md) | VERIFIED |
| 2 | [NEW_CAPABILITIES_INVENTORY.md](NEW_CAPABILITIES_INVENTORY.md) | VERIFIED |
| 2 | [COMPATIBILITY_ANALYSIS.md](COMPATIBILITY_ANALYSIS.md) | VERIFIED |
| 3 | [MIGRATION_DECISION_MATRIX.md](MIGRATION_DECISION_MATRIX.md) | IMPLEMENTED (approvals noted) |
| 4 | [TARGET_ARCHITECTURE.md](TARGET_ARCHITECTURE.md) | IMPLEMENTED |
| 4 | [TARGET_BASELINE_REPORT.md](TARGET_BASELINE_REPORT.md) | VERIFIED (tests/build); Docker runtime NOT VERIFIED |
| 6 | [MODERNIZATION_AND_ENHANCEMENT_PLAN.md](MODERNIZATION_AND_ENHANCEMENT_PLAN.md) | IMPLEMENTED / PLANNED split |
| 7 | [DATA_AND_COMPATIBILITY_REPORT.md](DATA_AND_COMPATIBILITY_REPORT.md) | VERIFIED (sqlite tests); pgsql runtime NOT VERIFIED |
| 8 | [TESTING_AND_VERIFICATION_REPORT.md](TESTING_AND_VERIFICATION_REPORT.md) | VERIFIED |
| 8 | [SECURITY_ASSESSMENT.md](SECURITY_ASSESSMENT.md) | VERIFIED (static + audit tooling) |
| 8 | [QUALITY_ASSESSMENT.md](QUALITY_ASSESSMENT.md) | VERIFIED |
| 9 | [FINAL_VERIFICATION_REPORT.md](FINAL_VERIFICATION_REPORT.md) | VERIFIED with open approvals |

Phase-9 operational docs live in [`../`](../): `SECURITY.md`, `TESTING.md`, `DEPLOYMENT.md`,
`OPERATIONS.md`, `COMPATIBILITY.md`, `MIGRATION_GUIDE.md`, `API_DOCUMENTATION.md`,
`DATABASE_DOCUMENTATION.md`, `BUSINESS_CAPABILITIES.md`, `MODERNIZATION_REPORT.md`.
Root `README.md` version references were corrected (Laravel 13 / Nuxt 4).

## Approval-required deviations (MASTER PROMPT §11)

These were implemented under the user's explicit "fix all" instruction and need formal stakeholder
sign-off before production release:

1. **API contract change** — responses now match the test-defined contract (nested `meta`,
   snake_case pagination/bulk fields). Clients written against the old (buggy) shapes break.
2. **Security model change** — all `/api/v1/*` routes except health now require
   `Authorization: Bearer <API_ADMIN_TOKEN>` (fail-closed). Interim shared-secret model.
3. **Delete semantics** — repository delete is now a hard delete and returns 404 for unknown SKUs
   (previously soft-delete + silent success / 404-inconsistent).
4. **Production deployment model** — GHCR digest-pinned images + fail-fast env; deploy no longer
   uses Docker Hub `:latest` or the nonexistent `shopify-backend` container name.

Status for these rows in the matrix: **APPROVED DEVIATION** (user-instructed; formal release
approval still pending).
