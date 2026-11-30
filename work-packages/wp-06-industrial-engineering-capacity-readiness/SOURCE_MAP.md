# WP-06 — industrial engineering, capacity and readiness source map

**Disposition:** canonical IE/workforce control tables and an IE service/controller exist; a full approved method-study, line-balance and production-readiness workbench is not demonstrated in the current delivery tree.

## Canonical source paths
- Controller/service: `backend/app/Http/Controllers/Planning/IndustrialEngineeringController.php`, `backend/app/Services/Planning/IndustrialEngineeringService.php`.
- Migration: `backend/database/migrations/2026_11_26_000019_create_ie_capacity_and_workforce_controls.php`.
- Specification: `docs/engineering/industrial-engineering-capacity-standard.md`.
- Adjacent dependencies: WP05 measurement/operation standards; WP08 route/SOP; WP10 workforce skills and attendance; WP09 production actuals.

## Collected source/artifacts
- Local v0.3 source describes employee, attendance and payroll records but does not demonstrate garment IE time studies, SAM/SMV, operation bulletins or line balancing.
- Stand-in reference notes mention approved SAM as a planning control, but do not prove canonical IE execution.

## Remaining build / verification
Build effective-dated method studies with observed cycle samples, rating/allowances and approvals; SAM/SMV snapshots; operation bulletins, machine/skill requirements, line balancing, capacity simulations, bottleneck/rework impacts and readiness gate. Test that unapproved methods cannot drive targets or release and that historical standards remain reproducible.

## Current integrated baseline — 30 November 2026

**Authoritative cross-WP reconciliation:** `docs/audit/wp00-wp16-integrated-baseline-reconciliation-2026-11-30.md`. This dated record supersedes older task-count, candidate-PR and branch-status statements earlier in this map without deleting historical evidence.

- Existing task inventory for this package: **6** PROD-WP task IDs; checked complete in the execution plan: **0**; remaining open there: **6**.
- Current package disposition: IE standards/work-centre/shift/capacity/skill foundations exist; calibrated studies, complete SAM/SMV, line balance, role UI, concurrency and factory acceptance remain open.
- Canonical integration branch: `delivery/autonomous-wp-01-16`; current audited head at this snapshot: `a8342ce5b1c4fb9bf8f993de4d3da31b2a3ccc1d`.
- Application source remains in the single canonical `backend/` and `frontend/` trees. This package map owns scope/source/evidence pointers, not a duplicate application implementation.
- The fixed WP-00→WP-16 order, existing task IDs, R3/GAR identity, architecture and human-only production/legal controls are unchanged.
