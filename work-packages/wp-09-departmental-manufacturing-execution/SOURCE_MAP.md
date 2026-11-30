# WP-09 — departmental manufacturing execution and WIP source map

**Disposition:** canonical MES execution foundation exists; full departmental execution, WIP genealogy and cross-stage business replay are not yet proven by the delivery evidence reviewed.

## Canonical source paths
- `backend/app/Http/Controllers/Manufacturing/ManufacturingController.php`
- `backend/app/Services/Manufacturing/ManufacturingExecutionService.php`
- `backend/database/migrations/2026_11_26_000016_create_route_and_manufacturing_execution.php`
- `docs/manufacturing/departmental-manufacturing-execution.md`
- `docs/manufacturing/route-sop-work-instruction-framework.md`

## Collected source/artifacts
- `source-intake/stockland-garment-erp-local-v0.3.0/source/docs/WORKFLOWS.md` and local inventory/operations modules are supporting business reference, not a garment-factory MES.
- `source-intake/stockland-garment-erp-local-v0.3.0/LOCAL_REFERENCE_RUNTIME_VERIFICATION_2026-11-24.md` records the separate Python/SQLite 19-stage route fixture. Its source archives and seven file hashes were verified in run `45397701554`; the 16 Python tests and fixture do not verify Laravel/PostgreSQL, concurrent production execution, or all factory departments.

## Canonical target paths
`backend/app/Services/Manufacturing/`, `backend/app/Http/Controllers/Manufacturing/`, `backend/database/migrations/`, `frontend/src/app/features/manufacturing/`, `backend/tests/Feature/`, and `docs/manufacturing/`.

## Remaining build / verification
Implement and evidence cutting/spreading/marker/bundle split/merge, sewing operations, subcontract issue/return, special processes, finishing, packing/carton traceability, production order WIP, nonconformance/rework and shift/scan ingestion. Test stage order, authorized conditional skip, component genealogy, idempotency, payload reuse rejection, concurrency, holds, accepted-good quantities and exactly-once FG receipt/outbox posting. Port the reference scenarios as canonical test inputs, not as proof.

## Current integrated baseline — 30 November 2026

**Authoritative cross-WP reconciliation:** `docs/audit/wp00-wp16-integrated-baseline-reconciliation-2026-11-30.md`. This dated record supersedes older task-count, candidate-PR and branch-status statements earlier in this map without deleting historical evidence.

- Existing task inventory for this package: **8** PROD-WP task IDs; checked complete in the execution plan: **0**; remaining open there: **8**.
- Current package disposition: MES/material issue, route execution and WIP genealogy foundations exist; the full specialist department-by-department lifecycle, line/operation actuals, yield, rework, subcontract custody and packing acceptance remain open.
- Canonical integration branch: `delivery/autonomous-wp-01-16`; current audited head at this snapshot: `a8342ce5b1c4fb9bf8f993de4d3da31b2a3ccc1d`.
- Application source remains in the single canonical `backend/` and `frontend/` trees. This package map owns scope/source/evidence pointers, not a duplicate application implementation.
- The fixed WP-00→WP-16 order, existing task IDs, R3/GAR identity, architecture and human-only production/legal controls are unchanged.
