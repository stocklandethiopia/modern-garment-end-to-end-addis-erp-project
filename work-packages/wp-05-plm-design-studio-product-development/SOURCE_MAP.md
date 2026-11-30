# WP-05 — PLM, design studio and product development source map

**Disposition:** canonical product-development, measurement/pattern, sample/fit and BOM/technical-pack foundations exist; full PLM and external design asset lifecycle remain incomplete.

## Canonical source paths
- Controllers: `backend/app/Http/Controllers/ProductDevelopment/{ProductDevelopmentController,MeasurementPatternController,SampleFitController,BomTechnicalPackController}.php`.
- Service: `backend/app/Services/ProductDevelopment/BomTechnicalPackService.php`.
- Migrations: `2026_11_22_000006_create_product_development_brief_and_style_tables.php`, `000007_create_measurement_spec_and_pattern_grading_tables.php`, `000009_create_sample_room_and_fit_workflow_tables.php`, `000012_create_bom_and_tech_pack_controlled_releases.php`.
- Frontend: `frontend/src/app/features/product-development/`.
- Product definition: `docs/product/plm-design-studio-product-development.md`.

## Collected source/artifacts
- Local source `docs/modules/PRODUCT_CATALOG.md` and product variant import template inform catalog/variant fields only.
- No evidence in the local v0.3 archive of a complete CAD/2D/3D design or pattern system; do not infer that it exists.

## Remaining build / verification
Finish revisioned style/color/size matrices, measurement standards and grade rules, pattern/CAD asset metadata and rights, sample request/fit/approval loop, BOM versioning, costing links, tech-pack generation and released snapshots. Add end-to-end design-to-approved-production-release tests; prevent draft/superseded revision use downstream.

## Current integrated baseline — 30 November 2026

**Authoritative cross-WP reconciliation:** `docs/audit/wp00-wp16-integrated-baseline-reconciliation-2026-11-30.md`. This dated record supersedes older task-count, candidate-PR and branch-status statements earlier in this map without deleting historical evidence.

- Existing task inventory for this package: **8** PROD-WP task IDs; checked complete in the execution plan: **0**; remaining open there: **8**.
- Current package disposition: Product brief, style/measurement/pattern/grade and sample foundations exist; asset/CAD/2D/3D lifecycle, sample room, full tech pack/BOM/costing and immutable engineering release remain open.
- Canonical integration branch: `delivery/autonomous-wp-01-16`; current audited head at this snapshot: `a8342ce5b1c4fb9bf8f993de4d3da31b2a3ccc1d`.
- Application source remains in the single canonical `backend/` and `frontend/` trees. This package map owns scope/source/evidence pointers, not a duplicate application implementation.
- The fixed WP-00→WP-16 order, existing task IDs, R3/GAR identity, architecture and human-only production/legal controls are unchanged.
