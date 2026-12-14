# Phase 2 — New Capabilities Inventory (target stack)

Capabilities **adopted in this migration** are marked ✅; evaluated-but-deferred are ⏸ with reason.
Classification letters refer to Phase 6 (A=compatibility-required, B=defect-required,
C=security/reliability-required, D=recommended modernization, E=optional enhancement).

| Capability | Class | Status | Notes |
|---|---|---|---|
| Laravel global exception mapping (422/404/401/429/502 + sync status codes) | B/C | ✅ | `bootstrap/app.php` + `ProductSyncFailedException::statusCode()` |
| Form-request bounds (pagination, quantity, shopify_id regex/distinct) | B | ✅ | Requests under `Presentation/Http/Requests` |
| DB CHECK constraints (price/inventory ≥ 0) | C | ✅ | Migration `000004`, pgsql-only, no-op sqlite |
| `failed_jobs` table + `ShouldBeUnique` queue jobs | C | ✅ | Migration `000003`; `uniqueFor=300`; `retry_after` 150 > timeout envelope |
| Shopify cursor pagination via `Link` header | D | ✅ | `nextPageInfo()` in `ShopifyClient` |
| Bounded HTTP client (timeouts, transient-only retry) | C | ✅ | 3s connect / 10s total, retry ×3, `throw:false` |
| Cache invalidation on mutation (detail+list, fail-soft) | B | ✅ | After successful save/update/delete |
| PHPStan level 6 + Larastan in CI | D | ✅ | `phpstan.neon`; 19 findings fixed during adoption (incl. 1 real retry-signature bug) |
| ESLint flat config (`@nuxt/eslint`) blocking in CI | D | ✅ | `eslint.config.mjs`; sole `v-html` use is DOMPurify-sanitized |
| DOMPurify sanitization | C | ✅ | Allowlisted tags/attrs on product detail page |
| Shared typed frontend API layer (auth injection, error extraction) | C/D | ✅ | `src/utils/api.ts` |
| `useId()` SSR-stable element ids | A/D | ✅ | Input component |
| GHCR digest pinning + `workflow_call` reuse of CI in deploy | C/D | ✅ | `build-deploy.yml` `verify` job `uses: ./.github/workflows/ci.yml` |
| Docker layer caching (deps-before-source; composer-free prod FS) | D | ✅ | Backend vendor stage; `npm ci` frontend |
| nginx rate-limit zone, security headers, body-size cap, dotfile deny | C | ✅ | `nginx.conf` |
| Backup integrity (gzip -t, sha256, atomic tmp+rename, pre-restore backup, single-transaction restore) | C | ✅ | `infrastructure/scripts/*.sh` |
| Shopify webhooks ingestion | E | ⏸ Deferred | Endpoint + HMAC verification design needed; no business case today |
| Real user auth (Sanctum/roles) replacing shared secret | E | ⏸ Deferred | Interim token documented; needs product decision |
| Direct TLS termination in nginx (443) | E | ⏸ Deferred | Template provided; edge termination is current ops choice |
| E2E (Playwright) suite | D/E | ⏸ Deferred | Script exists upstream; writing E2E was out of fix-all scope — unit/component coverage retained |
