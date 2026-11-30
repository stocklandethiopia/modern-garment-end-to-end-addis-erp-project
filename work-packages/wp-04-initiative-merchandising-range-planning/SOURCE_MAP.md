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

## CAP-031 — INI-004 conditional initiative approval fulfillment (candidate)

Intake: [GitHub issue #51](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/issues/51).
Branch: work/wp04-cap031-ini001-conditional-fulfillment-2026-11-30.
Base: delivery/autonomous-wp-01-16 at f008939d147a77947b13806d3b312613755cc8e6.

Added canonical paths:
- Migration: backend/database/migrations/2026_11_30_000044_create_initiative_condition_fulfillment.php.
- Domain service: backend/app/Services/Merchandising/InitiativeConditionService.php.
- API controller: backend/app/Http/Controllers/Merchandising/InitiativeConditionController.php.
- Initiative integration: backend/app/Http/Controllers/Merchandising/InitiativeController.php and backend/routes/api.php.
- Angular workbench/API: frontend/src/app/features/merchandising/initiatives.component.* and merchandising.service.ts.
- Tests: backend/tests/Feature/InitiativeConditionalApprovalTest.php and merchandising.service.spec.ts.

Behavior: conditional approval requires a review date and one or more actions. Each action becomes a persisted condition. The owner submits evidence; a different active tenant OWNER/ADMIN can verify or return it. The initiative advances to APPROVED only after every condition is verified. The condition history remains visible after approval.

Controls: tenant-leading FKs, forced RLS, narrow runtime grants, immutable condition wording, append-only event records, actor-bound state transitions, exact action-to-condition completeness guards and a transactional outbox event.

Acceptance boundary: this CAP does not complete all of INI-004, the rest of WP-04, CRM, demand/OTB/pricing, or initiative-to-sale E2E. Exact-SHA Laravel/PostgreSQL/RLS, migration static and Angular checks remain required before CAP-031 acceptance.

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
