# WP-11 — quality, compliance, CAPA and HSE source map

**Disposition:** quality inspections, state control and CAPA foundation exist; full apparel QC stages, buyer sampling, compliance evidence and HSE workflows remain incomplete.

## Canonical source paths
- `backend/app/Http/Controllers/Quality/QualityController.php`
- `backend/app/Services/Quality/QualityControlService.php`
- `backend/database/migrations/2026_11_26_000017_create_quality_capa_and_release_gates.php`
- `docs/quality/quality-compliance-capa-hse.md`
- Consolidated PR #39 candidate correction: `backend/database/migrations/2026_11_29_000038_repair_quality_inspection_review_state.php` and `backend/tests/Feature/QualityInspectionReviewStateTest.php`, ordered after WP-03/WP-15 controls.

## Collected source/artifacts
- Local v0.3 contains basic returns/damage controls, not full garment incoming/inline/end-line/final/shipment QC.
- Python reference fixture contains rejection/independent reinspection examples; it is not canonical quality-release evidence.

## Remaining build / verification
Build AQL/sample plan versioning and qualified approval, incoming fabric/trim/chemical checks, first-piece/in-line/end-line/final/shipment inspection, defect classification, hold/release, independent reinspection, CAPA, buyer compliance, restricted chemical/SDS/expiry, worker HSE and environmental evidence. Confirm reviewer separation, immutable evidence, no default AQL plan, failed audit blocks release, accepted quantity reconciliation and downstream production/WMS/finance hold. Re-run exact-SHA migrations, RLS and feature tests after migration-train reconciliation.




## Superseding integrated migration-train evidence — 29 November 2026

The former PR #27 quality-state candidate and its test are integrated into PR #39 as migration 000038. ERP CI [#46263877381](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46263877381) and combined WP verification [#46263877375](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46263877375) passed on exact head `7068f5853896df384fa892e509b4cac9ca829b27`; backend 153 tests / 1,827 assertions passed, including `QualityInspectionReviewStateTest`, reviewer-scope and RLS suites. The old PR #1→main preview formatting finding was corrected by the consolidated import and formatter run. Remaining work is complete AQL/sample-plan versioning, incoming/inline/end-line/final/shipment inspections, buyer compliance, chemical/SDS/expiry, reinspection/rework, full CAPA effectiveness, worker HSE and environmental workflows. WP-11 remains active implementation.

## Current integrated baseline — 30 November 2026

**Authoritative cross-WP reconciliation:** `docs/audit/wp00-wp16-integrated-baseline-reconciliation-2026-11-30.md`. This dated record supersedes older task-count, candidate-PR and branch-status statements earlier in this map without deleting historical evidence.

- Existing task inventory for this package: **7** PROD-WP task IDs; checked complete in the execution plan: **0**; remaining open there: **7**.
- Current package disposition: PR #39 quality-state/migration work is integrated; inspection/NC/CAPA foundations exist. Full incoming/inline/end-line/final/shipment/AQL, rework, compliance and HSE/SDS workflows plus independent UAT remain open.
- Canonical integration branch: `delivery/autonomous-wp-01-16`; current audited head at this snapshot: `a8342ce5b1c4fb9bf8f993de4d3da31b2a3ccc1d`.
- Application source remains in the single canonical `backend/` and `frontend/` trees. This package map owns scope/source/evidence pointers, not a duplicate application implementation.
- The fixed WP-00→WP-16 order, existing task IDs, R3/GAR identity, architecture and human-only production/legal controls are unchanged.
