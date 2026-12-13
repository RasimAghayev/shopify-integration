# Phase 2 — Deprecated & Removed Features

## Removed (with replacement)

| Removed | Why | Replacement |
|---|---|---|
| Duplicate frontend sync ownership (`syncProduct` in product store + `useProducts`) | Two sources of truth, divergent error handling | Sync store only (`useSyncStore`/`useSync`) — MERGE |
| Duplicate `SyncError` type (`types/api.ts`) | Drift between definitions | Single definition in `types/sync.ts` |
| Localhost fallback for `NUXT_PUBLIC_API_BASE` | Silent wrong-environment calls in prod | Fail-fast error in `apiBaseUrl()` |
| `RedisCache::flush()` behaviour (wiped entire cache store) | Dangerous, unused | Throws `BadMethodCallException` with guidance — use key-scoped `forget` |
| GitHub `develop`-branch CI + dead staging deploy job | Branch does not exist | `main` + `feature/**`; tag/dispatch deploys |
| Docker Hub prod images (`${DOCKER_USERNAME}/*:latest`) | Registry mismatch with GHCR builds | GHCR images pinned by digest |
| Dummy GitLab pipeline | Validated nothing | Real lint/test/docker pipeline |
| `chmod -R 777` in entrypoint | World-writable runtime dirs | `chown www-data` + `775` on `storage`/`bootstrap/cache` only |
| Fabricated SKU fallback in Shopify client | Invented identifiers poison catalogue | Explicit exception / skip; IDs come from Shopify only |
| `composer lint` fix-mode in CI/Makefile `lint` | CI mutating code / false confidence | `lint:check` (`pint --test`); `lint-fix` for local fixing |

## Deprecated in practice (kept, documented)

- **Soft-delete column** `products.deleted_at`: retained for reversibility; runtime semantics are
  hard delete. Dropping it is a future approved migration, not done now.
- **Shared-secret Bearer auth**: interim security model. The supported evolution is a real user
  system (Sanctum/session auth + roles) — Phase 6 class E, **not implemented** (no silent scope
  growth). See `docs/SECURITY.md`.
- **In-repo TLS**: nginx ships a commented 443 template; TLS termination stays at the edge.
  Enabling direct TLS requires certs + DNS decisions (ops approval).

## Framework-level deprecations encountered

None forced by a major-version jump (none occurred). Locally handled: `env()` returning `null`
into typed params (fixed with `''` defaults + casts in the service provider), and PHP 8.4+/8.5
runtime behaviours exercised by the full test suite passing on 8.4 CLI with 8.5 Docker images.
