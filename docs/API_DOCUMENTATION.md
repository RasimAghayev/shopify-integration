# API Documentation (target contract)

Base: `NUXT_PUBLIC_API_BASE` (e.g. `http://localhost/api`); all paths below are under `/v1`.
Auth: `Authorization: Bearer <API_ADMIN_TOKEN>` on everything except `GET /v1/health`.
Errors: `{ "error": string, "message": string, "errors"?: {field: [messages]} }` —
401 unauthenticated, 404 not found, 422 validation, 429 rate-limited, 400/404/429/502 sync failures.

| Method & path | Body / params | Success |
|---|---|---|
| `GET /v1/health` | — | `200 {"status":"ok"}` |
| `GET /v1/products?page=1&per_page=10` | `page≥1`, `per_page` 1–100 | `200 {"data":[…],"meta":{"total":n,"page":n,"per_page":n,"last_page":n}}` |
| `GET /v1/products/{sku}` | SKU ≤50 chars `[A-Z0-9._/-]` | `200 {"data":{…, "variants":[…]}}` |
| `DELETE /v1/products/{sku}` | — | `204`/success payload; hard delete; `404` unknown |
| `POST /v1/sync/product` | `{"shopify_id":"123"}` digits only | `{"message":…, "data":{product}}` |
| `POST /v1/sync/bulk` | `{"shopify_ids":["…"], "skip_duplicates"?:bool}` distinct | `{"message":…, "queued_count":n}` |
| `POST /v1/sync/bulk/immediate` | same as bulk | `{"success_count":n,"failed_count":n,"total":n,"errors":[{"shopify_id":"…","error":"…"}]}` |
| `PUT /v1/inventory` | `{"sku":"…","quantity":0}` ≤2147483647 | `{"data":{"inventory":n}}` |

Money (`price.amount`) is integer **minor units** (cents). Product `status`: `active|draft|archived`
(unknown legacy DB values fall back to `draft` on read). Currencies include
USD/EUR/GBP/JPY/NZD/CHF/SEK/PLN (unknown values fall back to USD on read).

Full behavioural spec = backend Feature tests (`backend/tests/Feature/Api/`), which assert
these exact shapes.
