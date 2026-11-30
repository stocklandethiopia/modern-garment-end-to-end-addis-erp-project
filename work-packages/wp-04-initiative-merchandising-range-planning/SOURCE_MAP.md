# WP-04 — initiative, market insight, merchandising, range and assortment source map

**Disposition:** a real, tested canonical slice exists; full initiative-first merchandising, controls and user journeys remain partial.

## Canonical source paths
- Controllers: `backend/app/Http/Controllers/Merchandising/{InitiativeController,InsightSourceController,MarketInsightController,EvidencePolicyController,MerchandisingPlanningController,MerchandisingReportingController,OtbPlanningController,CommercialPricingController,AssortmentAccountTermsController}.php`
- Services: `backend/app/Services/Merchandising/{EvidencePolicyService,EvidenceSufficiencyService,MerchandisingDashboardService,AssortmentAccountTermsService}.php`
- Migrations: `2026_11_22_000004_create_initiative_and_market_insight_tables.php`, `000005_create_brand_range_assortment_planning_tables.php`, `000008_create_initiative_evidence_requirement_policies.php`, `000011_create_assortment_account_terms.php`, `2026_11_30_000044_create_initiative_condition_fulfillment.php`, and `2026_11_30_000045_add_versioned_initiative_revision_controls.php`.
- Frontend: `frontend/src/app/features/merchandising/` (initiative, market insight, dashboard, evidence policy, planning, range components/services).
- Tests: `backend/tests/Feature/{InitiativeWorkflowTest,BrandRangeWorkflowTest,DemandOtbPricingWorkflowTest}.php`.
- Product definition: `docs/product/initiative-merchandising-range-planning.md`.

## Collected source/artifacts
- `source-intake/.../source/docs/modules/PRODUCT_CATALOG.md`, `WHOLESALE_CUSTOMERS.md`, `WORKFLOWS.md`, `REQUIREMENTS_TRACEABILITY.csv`.
- Reference contracts under `source-intake/.../source/reference-sources/OPEN_SOURCE_REFERENCE_KIT/stockland-adaptation/contracts/` are input patterns, not canonical implementation.

## Remaining build / verification
Complete owner-portfolio/initiative lifecycle, evidence provenance and sufficiency, collection/season/range/assortment governance, commercial account terms, OTB/forecast reconciliation, pricing/promotion and decision permissions. Exercise rejection, revision, expiry, conflicting approvals, idempotent events and tenant adversarial tests. A source screen or table does not establish acceptance.

## CAP-034 — INI-004 conditional initiative approval fulfillment (current WP-04 CAP; merged originally via PR #53)

Intake: [GitHub issue #51](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/issues/51).
Branch: work/wp04-cap034-initiative-lifecycle-2026-11-30.
Base: delivery/autonomous-wp-01-16 at 5dca0c86885bef33c8dd6348daee0dbf816026a0.
Integrated candidate head: c1a25b8378376c8482d0496f0852784871446f31 (PR #54).

Added canonical paths:
- Migration: backend/database/migrations/2026_11_30_000044_create_initiative_condition_fulfillment.php (merged and immutable); version control guard/grants: backend/database/migrations/2026_11_30_000045_add_versioned_initiative_revision_controls.php.
- Domain service: backend/app/Services/Merchandising/InitiativeConditionService.php.
- API controller: backend/app/Http/Controllers/Merchandising/InitiativeConditionController.php.
- Initiative integration: backend/app/Http/Controllers/Merchandising/InitiativeController.php and backend/routes/api.php.
- Angular workbench/API: frontend/src/app/features/merchandising/initiatives.component.* and merchandising.service.ts.
- Tests: backend/tests/Feature/InitiativeConditionalApprovalTest.php and merchandising.service.spec.ts.

Behavior: conditional approval requires a review date and one or more actions. Each action becomes a persisted condition. The owner submits evidence; a different active tenant OWNER/ADMIN can verify or return it. The initiative advances to APPROVED only after every condition is verified. The condition history remains visible after approval.

Controls: tenant-leading FKs, forced RLS, narrow runtime grants, immutable condition wording, append-only event records, actor-bound state transitions, exact action-to-condition completeness guards and a transactional outbox event.

Acceptance boundary: this CAP does not complete all of INI-004, the rest of WP-04, CRM, demand/OTB/pricing, or initiative-to-sale E2E. Exact-head ERP, combined-WP and migration-static checks PASS: #46504486203, #46504486131 and #46504486286. Backend 174 tests / 2,010 assertions; PostgreSQL upgrade 13 ordered migrations from 000032 through 000045; schema 140 tables / 2,029 columns / 2,728 constraints / 539 indexes / 486 FKs / 136 forced RLS. Combined artifact 15420625754 SHA-256 395ac2dd36cf1f42a01e0d7d5e88f1022c37b3e5c50302651c7f64ca8faa1bdd. PR #54 remains draft/unmerged until fixed predecessor handovers permit integration; full INI-004 and WP-04 acceptance remain open.

## Current integrated baseline — 30 November 2026

**Authoritative cross-WP reconciliation:** `docs/audit/wp00-wp16-integrated-baseline-reconciliation-2026-11-30.md`. This dated record supersedes older task-count, candidate-PR and branch-status statements earlier in this map without deleting historical evidence.

- Existing task inventory for this package: **8** PROD-WP task IDs; checked complete in the execution plan: **0**; remaining open there: **8**.
- Current package disposition: Initiative/market insight, brand/range/assortment/OTB/pricing foundations and selected tests exist; complete commercial scenarios and initiative-to-sale E2E remain open.
- Canonical integration branch: `delivery/autonomous-wp-01-16`; current audited head at this snapshot: `a8342ce5b1c4fb9bf8f993de4d3da31b2a3ccc1d`.
- Application source remains in the single canonical `backend/` and `frontend/` trees. This package map owns scope/source/evidence pointers, not a duplicate application implementation.
- The fixed WP-00→WP-16 order, existing task IDs, R3/GAR identity, architecture and human-only production/legal controls are unchanged.


## CAP-032 — Versioned initiative revision and independent reopening

- Controller: `InitiativeController::revise` and `InitiativeController::reopen`.
- Migration 000045 enforces matching version snapshots and grants only required content columns to `app_runtime`.
- API routes: POST initiative revisions and POST initiative reopen.
- Angular revision/reopen controls, service methods and regression tests are in the canonical initiative workbench.
- Acceptance requires stale-version rejection, draft-only changes, append-only snapshots/decisions and independent maker-checker reopening.

## CAP-034 — Combined initiative lifecycle candidate

CAP-034 combines the merged conditional approval workflow with the CAP-032 revision/reopening slice. Preserve migration 000044 exactly; add only 000045. Exact candidate head c1a25b8378376c8482d0496f0852784871446f31 passed ERP, combined-WP and migration-static checks (#46504486203, #46504486131, #46504486286). Full INI-004 and PROD-WP04-001 remain open; integration is held by the fixed predecessor sequence.
