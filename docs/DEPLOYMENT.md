# Deployment

## Images & registry

CI builds three images and pushes them to **GHCR**, tagged by branch/semver/sha:

- `ghcr.io/<owner>/shopify-backend` (target `production`, `./backend`)
- `ghcr.io/<owner>/shopify-frontend` (target `production`, `./frontend`)
- `ghcr.io/<owner>/shopify-nginx` (context = repo root `.`, file `infrastructure/docker/nginx/Dockerfile`)

Production deploys **by digest** (`image@sha256:…` outputs of the build jobs). There is no
Docker Hub / `:latest` path anymore.

## Production compose (host requirements)

Host runs Docker Compose v2 with a `.env` beside `infrastructure/docker-compose.prod.yml` containing **all**:

```
BACKEND_IMAGE=ghcr.io/<owner>/shopify-backend@sha256:<digest>
FRONTEND_IMAGE=ghcr.io/<owner>/shopify-frontend@sha256:<digest>
NGINX_IMAGE=ghcr.io/<owner>/shopify-nginx@sha256:<digest>
APP_KEY=base64:…
API_ADMIN_TOKEN=<openssl rand -hex 32>
DATABASE_URL-free DB settings: DB_DATABASE, DB_USERNAME (defaults shopify_integration/shopify)
DB_PASSWORD=<strong>
REDIS_PASSWORD=<strong>
API_BASE_URL=https://<your-api-host>/api
APP_URL=https://<your-api-host>
SHOPIFY_*=… (token/domain/version, or key/secret for MCP)
HTTP_PORT=8000         # host port for nginx :80 (TLS terminated upstream)
```

Start/verify:

```bash
docker compose -f infrastructure/docker-compose.prod.yml config -q   # fails fast if any required var missing
docker compose -f infrastructure/docker-compose.prod.yml pull
docker compose -f infrastructure/docker-compose.prod.yml up -d
docker compose -f infrastructure/docker-compose.prod.yml exec -T backend php artisan migrate --force
```

GHCR pull credentials: images may be private — the **host** must be logged in to ghcr.io with a
long-lived read token (`docker login ghcr.io`). (The previous workflow logged in with the
ephemeral `GITHUB_TOKEN` during deploy; that pattern was removed.)

## Automated deploy (GitHub Actions)

`build-deploy.yml` triggers on `main` pushes, `v*` tags, and manual dispatch. The `verify` job
reuses `ci.yml` (`workflow_call`) and must pass before any build; builds output digests; the
`deploy-production` job (main/tags only, `production` environment) SSHes with
`PRODUCTION_SSH_PRIVATE_KEY` and exports the three digest-pinned images, then runs
`config -q → pull → up -d → migrate --force → config:cache → route:cache → restart queue-worker`.
Secrets: `PRODUCTION_HOST`, `PRODUCTION_USER`, `PRODUCTION_SSH_PRIVATE_KEY`. Host-side `.env`
supplies the application secrets above. Whether this host exists/access is reachable is an ops
prerequisite — the workflow itself is parse-verified only (see migration final report).

## Local development

```bash
cp backend/.env.example backend/.env   # + php artisan key:generate inside container via make setup
cp frontend/.env.example frontend/.env
make setup        # up + install + migrate + seed  (ports on 127.0.0.1 only)
make up           # http://localhost:3000  ·  http://localhost/api/v1/health
```

Dev defaults (`dev-token`, DB password `secret`) are **dev-only** and bound to localhost.
`make fresh` is destructive and requires `CONFIRM_FRESH=1`.
