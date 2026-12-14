# Phase 4 — Target Architecture

```
                ┌────────────────────────────────────────────┐
 Browser ──────▶│ nginx (1.28-alpine, :80 → host ${HTTP_PORT})│
                │  headers · rate-limit /api · dotfile deny  │
                └──────┬──────────────────────┬──────────────┘
              pages    │                      │ /api
                       ▼                      ▼
              ┌────────────────┐   ┌──────────────────────────────┐
              │ Nuxt 4.7 SSR   │   │ Laravel 13 API (php-fpm 8.5) │
              │ Pinia stores   │   │ controllers→use-cases→domain │
              │ utils/api.ts   │──▶│ api.token Bearer (fail-closed)│
              │ Bearer token   │   │ throttle · exception mapping  │
              └────────────────┘   └──────┬───────────┬───────────┘
                                          │           │
                              ┌───────────▼──┐  ┌─────▼──────────────┐
                              │ PostgreSQL 16│  │ Redis 7            │
                              │ products     │  │ cache·queue·session│
                              │ variants     │  │ (password in prod) │
                              │ failed_jobs  │  └─────▲──────────────┘
                              └──────────────▲───────┘
                                             │ SyncProductJob (unique)
                              ┌──────────────┴───────────────────┐
                              │ queue-worker (same backend image)│
                              └──────────────────────────────────┘
   Shopify Admin REST (shpat_) ──or── MCP catalog (OAuth) ──▶ ShopifyClient
   MockShopifyClient when SHOPIFY_USE_MOCK=true (dev/tests)
```

## Architectural rules (target)

1. **Layers unchanged, boundaries enforced**: HTTP → Application → Domain ← Infrastructure.
   Presentation never talks to Eloquent models directly; domain knows no framework types.
2. **One API client on the frontend**: all calls go through `utils/api.ts`; stores own state,
   the sync store solely owns sync operations. No component performs `$fetch`.
3. **Contract by test**: response shapes are pinned by backend Feature tests + frontend types;
   any shape change is a breaking change requiring §11 approval (B-list).
4. **Fail-fast configuration**: required secrets have no insecure defaults in prod compose;
   frontend API base has no localhost fallback; backend auth fails closed (401) when unconfigured.
5. **Images**: backend frontend nginx built by CI, pushed to GHCR, deployed **by digest**;
   prod compose contains no build instructions. Dev compose binds `127.0.0.1` only.
6. **Data**: additive migrations only; money = integer minor units; deletes are hard deletes.

## Environments

| Env | Compose | Auth token | Debug | Notes |
|---|---|---|---|---|
| dev | `infrastructure/docker-compose.yml` | `dev-token` default (overridable) | on | bind-mounted source, ports localhost-only |
| prod | `infrastructure/docker-compose.prod.yml` | required via host env | off | digest images, Redis password, log caps, `no-new-privileges` |
| test | phpunit sqlite `:memory:` | `test-api-token` (TestCase) | off | no services required |
| CI | GH/GitLab workflows | `.env.example` copy + key:generate (TestCase overrides token) | off | PG16/Redis services for parity; tests run sqlite |
