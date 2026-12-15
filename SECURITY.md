# Security Policy

## Reporting a vulnerability

**Please do not open a public issue for a security vulnerability.**

Report it privately using one of these channels:

1. **GitHub Security Advisories (preferred)**: use the "Report a
   vulnerability" button under this repository's Security tab
   (`https://github.com/RasimAghayev/shopify-integration/security/advisories/new`).
   This opens a private advisory visible only to the maintainer until a fix
   ships.
2. **Email**: contact the repository owner via the email on their GitHub
   profile (`https://github.com/RasimAghayev`) if the advisory flow above is
   not available to you.

Include: affected version/commit, a clear description of the issue, steps to
reproduce (or a proof of concept), and the potential impact. Do not include
real customer data, live Shopify credentials, or other sensitive material in
the report — redact it and describe where it was found (`file:line` +
commit SHA) instead.

## Scope

This policy covers:

- Application code (`backend/`, `frontend/`)
- CI/CD workflows (`.github/workflows/`)
- Docker images and Compose files
- Dependencies (reported upstream vulnerabilities that materially affect
  this project should still be reported here if they need a local
  mitigation)
- Secret handling and configuration

Out of scope: vulnerabilities that require physical access to a
maintainer's machine, or social-engineering attacks against maintainers.

## Response timeline

| Severity | Initial response | Target resolution |
|---|---|---|
| P0 — Critical (RCE, auth bypass, data breach) | Immediate (best effort within hours) | As fast as safely possible |
| P1 — High | Within 24 hours | Within 7 days |
| P2 — Medium | Within 3 days | Within 30 days |
| P3 — Low | Within 7 days | Next scheduled maintenance |

## Process

1. **Acknowledge** — the report is confirmed received.
2. **Triage** — severity is assessed and reproduced.
3. **Fix** — a patch is developed and verified in Docker against the
   existing test suite plus a regression test for the vulnerability where
   practical.
4. **Coordinated disclosure** — the reporter is notified before/at the time
   a fix is released; public disclosure (e.g. a GitHub Security Advisory)
   follows the fix, not before it.
5. **Secret rotation** — if the report involves an exposed secret (API key,
   database credential, webhook signing secret, etc.), that secret is
   treated as compromised and rotated regardless of whether it was actually
   abused.

## Supported versions

Only the `main` branch (latest released state) receives security fixes.
There are no long-term-support branches for this project.
