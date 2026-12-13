# Phase 1 — Architecture Baseline

## Style

Backend follows a layered/clean architecture intent:

```
HTTP (controllers/requests/resources)
  → Application use cases (orchestration, exceptions, results)
    → Domain (entities, value objects, repository interface)
      → Infrastructure (Eloquent repo, Shopify client, Redis cache, queue job)
```

Frontend is a Nuxt 4 app (`srcDir: 'src'`) with Pinia stores as the data layer and thin
composables over them. Styling is plain CSS (`src/assets/css/main.css`), no CSS framework.

## Baseline architectural defects (evidence-linked)

See [LEGACY_ISSUES_AND_TECHNICAL_DEBT.md](LEGACY_ISSUES_AND_TECHNICAL_DEBT.md) for the full list.
Headlines:

1. **Contract drift between layers.** Controllers/resources, domain results and the frontend
   types disagreed on response shapes (pagination meta, bulk results, sync errors). 13 backend
   Feature/Integration tests failed at baseline for this and related reasons.
2. **Persistence mapping loss.** `ProductMapper::toEntity()` / repository merge dropped variants
   and timestamps on read paths, so BC-02/BC-03 silently lost data.
3. **No security boundary.** No auth middleware, no throttling on mutating routes, nginx had no
   security headers/rate-limit/body-size limit.
4. **No shared frontend API layer.** Two owners of "sync" (`useProducts`+product store and
   `useSync`+sync store), direct `$fetch` everywhere, hardcoded generic error strings.
5. **Operational fragility.** CI gated on Unit tests only with non-blocking lint; prod compose
   and deploy workflow disagreed on registry and container names; backup/restore scripts were
   non-executable, hardcoded and (restore) unverified/destructive.
6. **Config handling.** Shopify env values flowed into typed constructor params with possible
   `null` from `env()` → `TypeError` (fixed by `''` defaults + casts). Frontend silently
   defaulted the API base to localhost.

## Deployment topology (baseline, intended)

`nginx (:80)` → frontend Nuxt SSR (`:3000`) for pages; `/api` → Laravel (`index.php` via
php-fpm `:9000`); Postgres 16 + Redis 7 internal; queue worker shares the backend image.
TLS was not terminated anywhere in-repo (no 443 listener, no certificates).
