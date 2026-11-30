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

## Current integrated baseline — 30 November 2026

**Authoritative cross-WP reconciliation:** `docs/audit/wp00-wp16-integrated-baseline-reconciliation-2026-11-30.md`. This dated record supersedes older task-count, candidate-PR and branch-status statements earlier in this map without deleting historical evidence.

- Existing task inventory for this package: **8** PROD-WP task IDs; checked complete in the execution plan: **0**; remaining open there: **8**.
- Current package disposition: Initiative/market insight, brand/range/assortment/OTB/pricing foundations and selected tests exist; complete commercial scenarios and initiative-to-sale E2E remain open.
- Canonical integration branch: `delivery/autonomous-wp-01-16`; current audited head at this snapshot: `a8342ce5b1c4fb9bf8f993de4d3da31b2a3ccc1d`.
- Application source remains in the single canonical `backend/` and `frontend/` trees. This package map owns scope/source/evidence pointers, not a duplicate application implementation.
- The fixed WP-00→WP-16 order, existing task IDs, R3/GAR identity, architecture and human-only production/legal controls are unchanged.


## CAP-032 — versioned initiative revision and reopening

**Candidate:** [PR #52](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/pull/52)  
**Branch:** `work/wp04-cap032-initiative-market-evidence-2026-11-30`  
**Scope:** bounded implementation slice of existing `PROD-WP04-001`; R3 `INI-004) trace link.

**New canonical source paths**
- API/controller: `backend/app/Http/Controllers/Merchandising/InitiativeController.php`; routes in `backend/routes/api.php`.
- Migration: `backend/database/migrations/2026_11_30_000044_add_versioned_initiative_revision_controls.php`.
- Tests: `backend/tests/Feature/InitiativeVersionLifecycleTest.php`.
- Angular: `frontend/src/app/features/merchandising/{initiatives.component.ts,initiatives.component.html,initiatives.component.css,merchandising.service.ts}`.
- Angular API tests: `frontend/src/app/features/merchandising/merchandising.service.spec.ts`.
- Contract: `docs/api/openapi-merchandising-dashboard.yaml`.

**Implemented behavior in the candidate**
- Draft content revision appends a new `initiative_versions` snapshot with reason and actor; optimistic version check returns 409 for stale clients.
- Content is frozen once submitted to screening. PARKED/REJECTED proposals use a separate reopening action.
- Reopening checks current version and last decision/state consistency, requires a different actor from the park/rejection decision maker, appends a new snapshot and `REOPEN` decision, and returns the initiative to DRAFT without rewriting prior decisions.
- PostgreSQL trigger and scoped column grants require every content change/current-version advance to have exactly one matching new snapshot and permitted status transition.
- Regression coverage exercises immutability, stale update, non-owner/non-admin denial, post-screening freeze, rejected/parked reopening and same-decision-maker denial.

**R3/task trace**
- `INI-004` primary task owner is `PROD-WP04-001`; CAP-032 implements only the revision/reopening sub-scenario. Prototype, range review, launch, hold, redesign and retirement remain outstanding and the R3 acceptance remains `NOT_VERIFIED`.
- `INI-001/002/003/005` are mapped to existing `PROD-WP04-001/003/001/004) respectively; supporting task dependencies are described in the CAP-004 method-trace row.
- `CRM-001–CRM-005` remain task-unmapped under CAP-033 while customer-neutral party/master ownership is reconciled across WP-03/WP-04/WP-07/WP-12. No generic CRM scope or duplicate party master is introduced by this CAP.

**Acceptance boundary:** WP-04 remains in progress; no PROD-WP04 task is marked complete by this partial CAP. The exact-head CI and database test results must be read from PR #52 before implementation verification is recorded.
