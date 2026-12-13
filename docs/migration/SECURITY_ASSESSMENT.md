# Phase 8 — Security Assessment

Scope: code + config + dependency review against OWASP Top 10 / API Security Top 10 themes.
This is an engineering assessment, **not** a formal compliance certification.

## Fixed (verified by tests/audits where noted)

| Theme | Finding → fix |
|---|---|
| Broken access control (API1/API5) | No auth → Bearer-token middleware, fail-closed, throttles (300/min, 60/min sync) — `ApiAuthTest` green |
| Injection / XSS (API8, A03) | Raw `v-html` → DOMPurify allowlist; `rawurlencode` on Shopify path IDs; validated inputs (422s) |
| Sensitive data / error leakage | Generic sync error messages (no upstream body passthrough); `expose_php=Off`, display_errors off in prod php.ini; nginx `server_tokens off` |
| Security misconfiguration | Prod env examples hardened (debug off, blank secrets); dev ports bound to 127.0.0.1; log rotation caps; `no-new-privileges`; non-root frontend + prod backend runtime user |
| Supply chain | composer audit 42→0, npm 23→0 (incl. 1 critical `tar` via override — review note below); prod images composer/git-free; `.dockerignore` keeps `.env` out of images; npm/composer `ci`-style installs |
| Secrets handling | `.gitignore` covers keys/dumps/backups; gitleaks pre-commit hook exists (`.githooks/pre-commit`, `make setup-hooks`); no real secrets in examples |
| Rate limiting / DoS | nginx `limit_req_zone` on `/api` (10r/s burst 20), `client_max_body_size 32m`, pagination caps, HTTP client timeouts + bounded retries, unique queue jobs |
| Redis exposure | Prod password now mandatory (was silently optional); authenticated healthcheck |
| Cache poisoning/staleness | Mutation-path invalidation; dangerous `RedisCache::flush()` neutered |

## Residual risks & required decisions

1. **Shared-secret Bearer model is interim.** The token is a `NUXT_PUBLIC_*` value (visible to
   browsers by design) — anyone with frontend access can extract it. Acceptable only for an
   internal deployment behind network controls. **Production use requires either network-level
   restriction (VPN/IP allowlist/reverse-proxy auth) or implementing F-01 (real user auth).**
   Formal decision + sign-off required (M-01 APPROVED DEVIATION).
2. **Transitive npm overrides** (`tar ^8.1.8`, `readdir-glob>minimatch ^11.0.13`) force patched
   versions into nitropack's tree. Tests+build pass; upstream may lag. Re-review on each
   Dependabot cycle; remove overrides when upstream pins catch up.
3. **No TLS in-repo**: traffic encryption depends on the edge terminator (template provided).
4. **No audit logging** of auth failures/deletes beyond app logs; consider structured security
   logging before internet exposure.
5. **Shopify credentials** are long-lived bearer secrets by Shopify's model; rotation procedure
   is manual (documented in OPERATIONS.md). Webhook HMAC (F-02) adds a future trust surface.
6. Unverified-in-sandbox items (Docker builds, live services) may introduce runtime-only
   security-relevant misconfigurations — staging verification checklist in FINAL report.

## Dependency vulnerability status (executed)

`composer audit`: **0 advisories**. `npm audit`: **0 vulnerabilities**. CI blocks on
`composer audit` and `npm audit --audit-level=high`.
