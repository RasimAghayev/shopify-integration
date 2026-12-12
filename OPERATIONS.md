# Operations — Shopify Integration

## Runbook (minimal)
- Start: `docker compose up -d`
- Logs: `docker compose logs -f`
- Health: `curl /api/v1/health`
- Queue worker: ensure `queue:work` running.

## Observability gaps
- No structured logging standard; no tracing; no metrics endpoint.
- No alerting/SLOs.
- Health check static.

## Backup
Nightly `backup-database.sh`; verify restore in staging (Gate 6).