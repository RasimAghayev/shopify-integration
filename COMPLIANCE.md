# Compliance Matrix — Shopify Integration

| Standard/Framework | Requirement | Current | Evidence | Status | Gap | Action | Priority |
|---|---|---|---|---|---|---|---|
| ISO 25010 | Security | Anonymous mutating API | routes/api.php | Non-Compliant | No auth | Add auth+RBAC | P0 |
| OWASP Top 10 | A01 Broken Access Control | No auth middleware | routes, FormRequests | Non-Compliant | Open endpoints | Add auth | P0 |
| OWASP API Top 10 | API1 BOLA | No object-level auth | controllers | Non-Compliant | - | Add authz | P0 |
| Twelve-Factor | Config | .env based | .env.example | Partially Compliant | plaintext secrets | Vault | P1 |
| CI/CD | Test gate | Only unit tests | .github/workflows | Partially Compliant | No feature/integration | Expand CI | P1 |
| Observability | Health checks | Static health | HealthController | Partially Compliant | No dep checks | Readiness probe | P2 |