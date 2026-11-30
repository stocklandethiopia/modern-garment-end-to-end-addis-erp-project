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

## Exact-head verification receipt

Candidate SHA: `3646f556859b270e323308a4212a1c164b81ff8a` on `work/wp04-cap035-observation-time-integrity-2026-12-01`; PR [#57](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/pull/57), issue [#56](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/issues/56).

- ERP CI [#46521543502](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46521543502) — PASS.
- Combined WP-00–WP-16 [#46521543596](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46521543596) — PASS.
- Migration static integrity [#46521543462](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46521543462) — PASS; 25 migration-checker regression tests and a 46-file migration scan with zero errors and one documented historical 000009 warning.
- PostgreSQL/Laravel: 169 tests / 1,970 assertions passed; PostgreSQL 18 upgrade rehearsal from migration 000032 through migration 000044 applied 12 ordered migrations without `migrate:fresh`.
- Angular: 43 tests across 13 files passed; production build passed.
- PostgreSQL catalogue: 140 tables, 2,029 columns, 2,728 constraints, 539 indexes, 486 foreign-key relationships and 136 forced-RLS tables.
- Combined candidate artifact: `15427447990`; schema-catalogue artifact: `15428315350`.

**Disposition:** exact-head engineering verification passed. PR #57 remains open/draft and unmerged; integration is held for the fixed WP predecessor sequence. This CAP closes only the future-date API defect, not the full PROD-WP04-002 task, AT-INI-001 or WP-04.

The PostgreSQL regression `test_market_insight_rejects_future_observation_timestamps` passed. It asserts HTTP 422 for a future observation timestamp and confirms that zero matching market-insight rows were persisted. Existing initiative/evidence-policy, source-event duplicate and conflicting-payload tests also passed in the same 169-test backend run.

## Canonical paths

- `backend/app/Http/Controllers/Merchandising/MarketInsightController.php`
- `backend/tests/Feature/InitiativeWorkflowTest.php`
- `docs/api/openapi-market-insights.yaml`
- `work-packages/wp-04-initiative-merchandising-range-planning/SOURCE_MAP.md`
- `docs/architecture/application-folder-code-map.md`
- `docs/work-packages/handover-register.md`

## What this CAP does not complete

`PROD-WP04-002` still requires source rights/permissions and their validity, independent evidence validation, source authenticity checks, and feedback from sell-through, returns, fit and quality. These require their own domain ownership, workflow, security, evidence and integration coverage. INI-001 and WP-04 remain unaccepted.
