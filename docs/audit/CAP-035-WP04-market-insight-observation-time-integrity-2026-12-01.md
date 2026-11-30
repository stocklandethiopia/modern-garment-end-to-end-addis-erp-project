# CAP-035 — WP-04 market-insight observation-time integrity

**GitHub intake:** [Issue #56](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/issues/56)  
**Work package:** WP-04  
**Execution task:** `PROD-WP04-002` — partial implementation slice; task remains open  
**R3 trace:** `INI-001` / `AT-INI-001` — acceptance remains `NOT_VERIFIED`  
**Canonical delivery base:** `5dca0c86885bef33c8dd6348daee0dbf816026a0`  
**Work branch:** `work/wp04-cap035-observation-time-integrity-2026-12-01`

## Finding

`MarketInsightController::store` previously applied only a parseable-date validation to `observed_at`. It did not reject a future timestamp.

`EvidenceSufficiencyService` filters observations against a maximum-age lower bound when a tenant policy configures `max_age_days`. Without an upper bound at capture time, a future-dated observation can pass the freshness lower bound and be included in the qualifying record count. That makes the evidence gate vulnerable to inaccurate timestamps.

## Corrective behavior

- The API rejects an `observed_at` timestamp later than the server's current time.
- Invalid future observations return HTTP 422 on the `observed_at` field.
- Rejected observations are not inserted; market-insight history remains append-only.
- Existing historical observations, current observations, source binding, tenant RLS, evidence confidence/geography/sample checks, source-event payload hashing and retry deduplication remain unchanged.
- No age threshold, confidence threshold, data-rights interpretation or statutory/legal policy is invented by this correction.

## Regression evidence to collect

1. A future-dated observation returns 422 and the database contains no row for that submitted insight.
2. Existing past-dated observations continue to pass the established initiative/evidence-policy tests.
3. Source-event deduplication and conflicting-payload rejection continue to pass.
4. PostgreSQL 18/RLS/backend, Angular build/tests, migration static and combined WP verification pass on one exact PR head.

## Canonical paths

- `backend/app/Http/Controllers/Merchandising/MarketInsightController.php`
- `backend/tests/Feature/InitiativeWorkflowTest.php`
- `docs/api/openapi-market-insights.yaml`
- `work-packages/wp-04-initiative-merchandising-range-planning/SOURCE_MAP.md`
- `docs/architecture/application-folder-code-map.md`
- `docs/work-packages/handover-register.md`

## What this CAP does not complete

`PROD-WP04-002` still requires source rights/permissions and their validity, independent evidence validation, source authenticity checks, and feedback from sell-through, returns, fit and quality. These require their own domain ownership, workflow, security, evidence and integration coverage. INI-001 and WP-04 remain unaccepted.
