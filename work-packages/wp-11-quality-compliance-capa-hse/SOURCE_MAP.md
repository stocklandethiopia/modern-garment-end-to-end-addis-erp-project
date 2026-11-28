# WP-11 — quality, compliance, CAPA and HSE source map

**Disposition:** quality inspections, state control and CAPA foundation exist; full apparel QC stages, buyer sampling, compliance evidence and HSE workflows remain incomplete.

## Canonical source paths
- `backend/app/Http/Controllers/Quality/QualityController.php`
- `backend/app/Services/Quality/QualityControlService.php`
- `backend/database/migrations/2026_11_26_000017_create_quality_capa_and_release_gates.php`
- `docs/quality/quality-compliance-capa-hse.md`
- Candidate correction on PR #27: `backend/database/migrations/2026_11_27_000038_repair_quality_inspection_review_state.php`, `backend/tests/Feature/QualityInspectionReviewStateTest.php` on branch `work/fix-private-document-storage-rls-inventory-2026-11-27`. This is not yet integrated into delivery and its migration number must be harmonized.

## Collected source/artifacts
- Local v0.3 contains basic returns/damage controls, not full garment incoming/inline/end-line/final/shipment QC.
- Python reference fixture contains rejection/independent reinspection examples; it is not canonical quality-release evidence.

## Remaining build / verification
Build AQL/sample plan versioning and qualified approval, incoming fabric/trim/chemical checks, first-piece/in-line/end-line/final/shipment inspection, defect classification, hold/release, independent reinspection, CAPA, buyer compliance, restricted chemical/SDS/expiry, worker HSE and environmental evidence. Confirm reviewer separation, immutable evidence, no default AQL plan, failed audit blocks release, accepted quantity reconciliation and downstream production/WMS/finance hold. Re-run exact-SHA migrations, RLS and feature tests after migration-train reconciliation.


## Candidate verification checkpoint — 29 November 2026
PR #27 head `b6e5486324e0eca18c065b253d1640ea7e6f2416` previously passed its own ERP CI #46080661268 and component/WP-01 verification #46080661241, but it remains a candidate branch, not integrated delivery. Its quality-state migration is `000038` and must be sequenced in CAP-030 before integration. **Current reproduced promotion-preview finding (INV-004 / CAP-021):** PR #1 ERP CI run #46192676906 checked synthetic merge `c8eb2933a1749b267e504b34c62b374e718730b4` and Pint reported one format issue in `backend/tests/Feature/QualityInspectionReviewStateTest.php`. This test and its paired migration `2026_11_27_000038_repair_quality_inspection_review_state.php` are present on `main` at `4828ddcc772bd2e8606c6cae05383b054d1a6457` but absent from canonical delivery at `3f647c6936e335fa4dc42c47f288370f5910fb33`; the run is a PR-to-main preview, not a delivery-branch failure. Correct the test format in the controlled WP-11 integration after CAP-030 migration sequencing, then rerun Pint, clean PostgreSQL migrations and feature tests on the exact integrated SHA. Do not merge the test or migration separately.
PR #27 head
