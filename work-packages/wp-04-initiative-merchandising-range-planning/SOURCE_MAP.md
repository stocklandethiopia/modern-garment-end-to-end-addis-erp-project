# WP-04 — initiative, market insight, merchandising, range and assortment source map

**Disposition:** a real, tested canonical slice exists; full initiative-first merchandising, controls and user journeys remain partial.

## Canonical source paths
- Controllers: `backend/app/Http/Controllers/Merchandising/{InitiativeController,InsightSourceController,MarketInsightController,EvidencePolicyController,MerchandisingPlanningController,MerchandisingReportingController,OtbPlanningController,CommercialPricingController,AssortmentAccountTermsController}.php`
- Services: `backend/app/Services/Merchandising/{EvidencePolicyService,EvidenceSufficiencyService,MerchandisingDashboardService,AssortmentAccountTermsService}.php`
- Migrations: `2026_11_22_000004_create_initiative_and_market_insight_tables.php`, `000005_create_brand_range_assortment_planning_tables.php`, `000008_create_initiative_evidence_requirement_policies.php`, `000011_create_assortment_account_terms.php`.
- Frontend: `frontend/src/app/features/merchandising/` (initiative, market insight, dashboard, evidence policy, planning, range components/services).
- Tests: `backend/tests/Feature/{InitiativeWorkflowTest,BrandRangeWorkflowTest,DemandOtbPricingWorkflowTest}.php`.
- Product definition: `docs/product/initiative-merchandising-range-planning.md`.

## Collected source/artifacts
- `source-intake/.../source/docs/modules/PRODUCT_CATALOG.md`, `WHOLESALE_CUSTOMERS.md`, `WORKFLOWS.md`, `REQUIREMENTS_TRACEABILITY.csv`.
- Reference contracts under `source-intake/.../source/reference-sources/OPEN_SOURCE_REFERENCE_KIT/stockland-adaptation/contracts/` are input patterns, not canonical implementation.

## Remaining build / verification
Complete owner-portfolio/initiative lifecycle, evidence provenance and sufficiency, collection/season/range/assortment governance, commercial account terms, OTB/forecast reconciliation, pricing/promotion and decision permissions. Exercise rejection, revision, expiry, conflicting approvals, idempotent events and tenant adversarial tests. A source screen or table does not establish acceptance.

## CAP-034 — INI-004 conditional initiative approval fulfillment (merged implementation slice)

Intake: [GitHub issue #51](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/issues/51).
Original work branch: `work/wp04-cap031-ini001-conditional-fulfillment-2026-11-30` (provisional CAP-031 label; reclassified as CAP-034 to preserve CAP-031 for WP-12/WP-15). PR #53 merged to canonical delivery at `5dca0c86885bef33c8dd6348daee0dbf816026a0`.

Added canonical paths:
- Migration: backend/database/migrations/2026_11_30_000044_create_initiative_condition_fulfillment.php.
- Domain service: backend/app/Services/Merchandising/InitiativeConditionService.php.
- API controller: backend/app/Http/Controllers/Merchandising/InitiativeConditionController.php.
- Initiative integration: backend/app/Http/Controllers/Merchandising/InitiativeController.php and backend/routes/api.php.
- Angular workbench/API: frontend/src/app/features/merchandising/initiatives.component.* and merchandising.service.ts.
- Tests: backend/tests/Feature/InitiativeConditionalApprovalTest.php and merchandising.service.spec.ts.

Behavior: conditional approval requires a review date and one or more actions. Each action becomes a persisted condition. The owner submits evidence; a different active tenant OWNER/ADMIN can verify or return it. The initiative advances to APPROVED only after every condition is verified. The condition history remains visible after approval.

Controls: tenant-leading FKs, forced RLS, narrow runtime grants, immutable condition wording, append-only event records, actor-bound state transitions, exact action-to-condition completeness guards and a transactional outbox event.

Acceptance boundary: this CAP does not complete all of INI-004, the rest of WP-04, CRM, demand/OTB/pricing, or initiative-to-sale E2E. PR #53 was merged at delivery SHA `5dca0c86885bef33c8dd6348daee0dbf816026a0`; it implements only the conditional-approval sub-workflow. PR #54 combines it with CAP-032 revision/reopening and passed exact-head ERP CI #46506288404, combined WP #46506288408 and migration-static #46506288419 at `97c03bc0dc510b5e20a6ddd7dc99aafe31dc3e76`. PR #54 remains draft/unmerged for WP-02/WP-03 predecessor sequencing. Neither PR accepts all of INI-004 or WP-04.

## Current integrated baseline — 30 November 2026

**Authoritative cross-WP reconciliation:** `docs/audit/wp00-wp16-integrated-baseline-reconciliation-2026-11-30.md`. This dated record supersedes older task-count, candidate-PR and branch-status statements earlier in this map without deleting historical evidence.

- Existing task inventory for this package: **8** PROD-WP task IDs; checked complete in the execution plan: **0**; remaining open there: **8**.
- Current package disposition: Initiative/market insight, brand/range/assortment/OTB/pricing foundations and selected tests exist; complete commercial scenarios and initiative-to-sale E2E remain open.
- Canonical integration branch: `delivery/autonomous-wp-01-16`; current audited head at this snapshot: `a8342ce5b1c4fb9bf8f993de4d3da31b2a3ccc1d`.
- Application source remains in the single canonical `backend/` and `frontend/` trees. This package map owns scope/source/evidence pointers, not a duplicate application implementation.
- The fixed WP-00→WP-16 order, existing task IDs, R3/GAR identity, architecture and human-only production/legal controls are unchanged.


## CAP-035 — market-insight observation-time integrity

**Intake:** [GitHub issue #56](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/issues/56).  
**Task:** `PROD-WP04-002` — bounded corrective slice only; task remains PARTIAL.  
**R3 linkage:** `INI-001` source-backed market-signal intake; full AT-INI-001 remains `NOT_VERIFIED`.  
**Base:** canonical delivery `5dca0c86885bef33c8dd6348daee0dbf816026a0`.

**Finding:** the market-insight API previously accepted any parseable `observed_at` date, including a future timestamp. The evidence-sufficiency evaluator applies maximum-age lower bounds; without a future-date rejection, a future observation could appear fresh enough to satisfy a configured evidence rule.

**Correction:** reject `observed_at > server now` at the API boundary. Valid historical/current observations retain the existing tenant/source, confidence, geography, sample/denominator, privacy-basis, idempotency and append-only controls.

**Canonical paths:** `backend/app/Http/Controllers/Merchandising/MarketInsightController.php`; PostgreSQL feature regression in `backend/tests/Feature/InitiativeWorkflowTest.php`; standalone source/API contract `docs/api/openapi-market-insights.yaml`; CAP receipt `docs/audit/CAP-035-WP04-market-insight-observation-time-integrity-2026-12-01.md`.

**Acceptance boundary:** this closes only the future-date defect. Market-source rights validation, independent evidence validation, source verification, sell-through/returns/fit/quality feedback ingestion and the remaining `PROD-WP04-002` workflow are still outstanding. No R3 acceptance or WP-04 task is marked complete.


## CAP-032 — versioned initiative revision and controlled reopening

**Intake / integration candidate:** [PR #54](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/pull/54).  
**Owner task:** `PROD-WP04-001`, partial slice only.  
**R3:** `INI-004 / AT-INI-004`; complete acceptance remains `NOT_VERIFIED`.

PR #54 adds expected-version draft revision, immutable initiative version snapshots, stale-write HTTP 409, post-screening freeze, and independent reopening of PARKED/REJECTED initiatives with a new version and REOPEN decision. The controller, migration `000045`, PostgreSQL tests, Angular workbench/API, OpenAPI and evidence maps are in that candidate. Exact-head checks at `97c03bc0dc510b5e20a6ddd7dc99aafe31dc3e76` passed: ERP CI #46506288404, combined WP #46506288408 and migration static #46506288419. PR #54 remains draft/unmerged pending the WP-02/WP-03 predecessor gates; this partial slice does not accept INI-004 or PROD-WP04-001.

## CAP-033 — CRM/party-master ownership crosswalk (parked)

R3 CRM-001–CRM-005 are assigned to WP-04 in the CAP-004 register but do not yet have approved PROD task mappings. The domain crosses existing WP-03 enterprise party/identity, WP-04 buyer/account commercial context, WP-07 supplier qualification/procurement and WP-12 customer/order ownership. Do not build a duplicate generic CRM or second Party master. Next action: trace authoritative current party/account/supplier/customer models and ownership boundaries across those packages; map each R3 requirement to existing task IDs and acceptance owners, then implement only non-overlapping missing behavior. Parked; no runtime acceptance is claimed.

## CAP-035 — market-insight observation-time integrity

Candidate SHA: `3646f556859b270e323308a4212a1c164b81ff8a` on `work/wp04-cap035-observation-time-integrity-2026-12-01`; PR [#57](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/pull/57), issue [#56](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/issues/56).

- ERP CI [#46521543502](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46521543502) — PASS.
- Combined WP-00–WP-16 [#46521543596](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46521543596) — PASS.
- Migration static integrity [#46521543462](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46521543462) — PASS; 25 migration-checker regression tests and a 46-file migration scan with zero errors and one documented historical 000009 warning.
- PostgreSQL/Laravel: 169 tests / 1,970 assertions passed; PostgreSQL 18 upgrade rehearsal from migration 000032 through migration 000044 applied 12 ordered migrations without `migrate:fresh`.
- Angular: 43 tests across 13 files passed; production build passed.
- PostgreSQL catalogue: 140 tables, 2,029 columns, 2,728 constraints, 539 indexes, 486 foreign-key relationships and 136 forced-RLS tables.
- Combined candidate artifact: `15427447990`; schema-catalogue artifact: `15428315350`.

**Disposition:** exact-head engineering verification passed. PR #57 remains open/draft and unmerged; integration is held for the fixed WP predecessor sequence. This CAP closes only the future-date API defect, not the full PROD-WP04-002 task, AT-INI-001 or WP-04.
