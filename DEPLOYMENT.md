# Deployment — Shopify Integration

## Topology
Nginx -> (PHP-FPM Laravel API, Nuxt server); PostgreSQL; Redis; queue worker.

## Compose
- `docker-compose.yml` dev; `docker-compose.prod.yml` prod (mutable `latest` images).
- No `.dockerignore`; backend image copies whole context.
- No TLS listener in Nginx config.

## Required env
See `backend/.env.example`, `backend/.env.prod.example`, `frontend/.env.example`.

## Health
`GET /api/v1/health` returns `{"status":"ok"}` (static; does not check DB/Redis).

## Backup/restore
`scripts/backup-database.sh`, `scripts/restore-database.sh` (fixed paths; restore drops DB). Encryption/off-host/verification not evidenced.