# Security — Shopify Integration

Evidence-based security posture for the Laravel API + Nuxt admin UI. No authentication/authorization is implemented on mutating endpoints (see `backend/routes/api.php` and FormRequests `authorize() => true`). Treat as **non-production** until P0 items close.

## Threat model (STRIDE summary)
- Spoofing: no caller identity; all requests anonymous.
- Tampering: no input authorization; inventory/sync mutations open.
- Repudiation: no audit log of who changed what.
- Info disclosure: API errors may leak stack traces; health static.
- DoS: no rate limiting; unbounded pagination not enforced at route.
- Elevation: N/A (no roles).

## Controls present
- FormRequest validation for sync/bulk/inventory.
- Unique DB constraints on SKU/Shopify ID.
- Soft deletes.
- Redis cache tags for sync invalidation (partial).
- Gitleaks working-tree scan: 0 findings.

## Controls missing (P0)
- Authentication (Sanctum/JWT) and role-based authorization.
- Rate limiting / throttling.
- CSRF/XSS hardening for Nuxt.
- TLS termination (Nginx HTTP only).
- Secrets management via vault; `.env` plaintext.
- Audit logging.
- Dependency SCA/image scanning.

## Secrets management
- `.env.example` placeholders; APP_KEY blank. No committed secrets (gitleaks 0). Full-history scan pending.

## Standards mapping
OWASP ASVS L1 gaps: V2 (auth), V3 (session), V4 (access control), V5 (validation partial), V7 (logging), V9 (comms/TLS), V10 (malicious code), V13 (API), V14 (config).

## Recommended actions
See FINAL_AUDIT_REPORT.md roadmap P0.