# Phase 2 — Breaking Changes Report

All breaking changes below were introduced by the fix-all modernization (user-instructed).
Each requires formal release approval before production (MASTER PROMPT §11) — status:
**APPROVED DEVIATION (pending formal sign-off)**.

| # | Change | Who breaks | Migration path |
|---|---|---|---|
| B-1 | **Auth required**: all `/api/v1/*` except `/health` need `Authorization: Bearer <API_ADMIN_TOKEN>`; unset token ⇒ 401 fail-closed | Any existing API caller / frontend deployment without the token env | Set `API_ADMIN_TOKEN` (backend/queue) and `NUXT_PUBLIC_API_TOKEN` (frontend) to the same secret; see `docs/SECURITY.md` |
| B-2 | **Pagination meta**: `meta` is now nested under the response with snake_case `per_page`/`last_page` | Clients reading the old flat/camelCase shape | Consume `{data, meta:{total,page,per_page,last_page}}`; frontend types updated |
| B-3 | **Bulk/sync payloads**: bulk-immediate returns `success_count/failed_count/total`; queued bulk returns `queued_count`; sync returns `message`+`data` | Clients reading old keys | Adopt snake_case contract (frontend updated) |
| B-4 | **Validation tightened**: `per_page` 1–100, `quantity` ≤ 2147483647, `shopify_id` digits-only + distinct in bulk | Clients sending out-of-range/non-numeric IDs (previously accepted then failed obscurely downstream) | Fix caller inputs; errors now 422 with field messages |
| B-5 | **Delete semantics**: hard delete (incl. previously soft-deleted rows), 404 for unknown SKU | Anything expecting soft-delete/restore or silent-200 deletes | No restore feature existed; treat delete as final |
| B-6 | **SKU charset**: `.` and `/` now allowed (max 50 kept); spaces/symbols still invalid | None expected (widening only, aligned with DB column) | — |
| B-7 | **Prod deployment**: GHCR digest-pinned images via env (`BACKEND_IMAGE` etc.), required secrets, Redis password mandatory | Existing prod hosts using Docker Hub `:latest` / unset secrets | Follow `docs/DEPLOYMENT.md`; host `.env` must supply all `?`-marked vars (`docker compose config -q` preflight) |
| B-8 | **GitLab CI replaced**: dummy echo pipeline → real lint/test/build pipeline | Any external system depending on the dummy `CI_VALIDATION_OK` job (none known) | Use new job names |
| B-9 | **Makefile `lint`** is now check-only (`pint --test`); use `make lint-fix` to mutate | Developers expecting auto-fix from `make lint` | Intentional; documented in Makefile help |

Non-breaking by design: health endpoint, route paths, DB schema (additive migrations only),
mock mode, frontend routes/pages.
