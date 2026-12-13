# Security

## Authentication model (current, interim)

All `/api/v1/*` endpoints except `GET /api/v1/health` require:

```
Authorization: Bearer <API_ADMIN_TOKEN>
```

- Backend: `API_ADMIN_TOKEN` env (also required by queue worker). **Fail-closed:** if unset/empty,
  every protected route returns 401.
- Frontend: send the same value as `NUXT_PUBLIC_API_TOKEN`; `src/utils/api.ts` injects it.
- ⚠ This token is a *shared secret*, not per-user auth. Because it ships to the browser
  (`NUXT_PUBLIC_*`), treat the deployment as internal-only (VPN / IP allowlist / edge auth).
  Replacing it with real user accounts (Sanctum + roles) is planned enhancement F-01 — see
  `docs/migration/MODERNIZATION_AND_ENHANCEMENT_PLAN.md`.
- Generate: `openssl rand -hex 32`. Rotate by updating backend+queue+frontend env together
  and restarting; existing tokens stop working immediately.

Throttling: 300 req/min per IP on the API group, 60 req/min on sync routes; nginx also
rate-limits `/api` (10 r/s, burst 20).

## Input & output safety

- Validation bounds enforced server-side (pagination, quantity, shopify_id format, SKU charset).
- Shopify product descriptions are sanitized with DOMPurify (allowlisted tags/attrs) before
  `v-html` rendering — never render raw merchant HTML.
- Upstream Shopify error bodies are never returned to clients (generic messages).

## Secrets & config

- Never commit `.env*` (except `*.example` templates with blank/placeholder values), dumps,
  backups or keys — enforced by `.gitignore`; local pre-commit secret scan via gitleaks
  (`make setup-hooks`, requires gitleaks on PATH).
- Production compose **requires**: `APP_KEY`, `API_ADMIN_TOKEN`, `DB_PASSWORD`,
  `REDIS_PASSWORD`, `BACKEND_IMAGE`, `FRONTEND_IMAGE`, `NGINX_IMAGE`, `API_BASE_URL`.
  Missing values fail fast.
- Shopify credentials (`SHOPIFY_ACCESS_TOKEN` or key/secret pair) are long-lived; rotate in
  Shopify admin + redeploy env on personnel changes or suspected leakage.

## Platform hardening

- Prod images run non-root (frontend `node`, backend `www-data`); no composer/git in the final
  backend filesystem; `expose_php=Off`.
- Dev compose binds all ports to `127.0.0.1`. Prod: `no-new-privileges`, log rotation caps,
  nginx security headers (`nosniff`, `SAMEORIGIN`, `Referrer-Policy`), dotfile deny, 32 MB body cap.
- TLS is terminated at the edge/upstream (see commented 443 template in
  `infrastructure/docker/nginx/nginx.conf`). Do **not** expose the :80 entrypoint on the
  public internet without TLS in front of it.

## Reporting

Security issues: report privately to the maintainers (no public issue with exploit details).
Dependency updates arrive via Dependabot (composer, npm, docker incl. nginx, GitHub Actions).
