# Testing — Shopify Integration

## Strategy
- Unit: Domain value objects/entities; Application use cases with mocked ports.
- Feature/Integration: HTTP endpoints against test DB; currently not run in CI.
- Frontend: Vitest component/store/unit; no E2E (Playwright declared but no specs).

## Test inventory
12 backend PHPUnit files; 4 frontend Vitest files; 68 frontend test declarations; no coverage report.

## Gaps
- CI runs only Unit suite; Feature/Integration not executed.
- Static discrepancies: response keys/envelopes mismatch tests (see REPOSITORY_AUDIT).
- No coverage threshold or report.
- No E2E.

## Commands
```bash
cd backend && php artisan test --filter Unit
cd frontend && npm run test
```
(php/composer not available on audit host; not executed.)