# WP-08 — versioned route, SOP and work-instruction framework source map

**Disposition:** route/MES migration and manufacturing service are present; the configurable route graph, conditional-stage execution, SOP versioning and exception control require a complete verified slice.

## Canonical source paths
- `backend/app/Http/Controllers/Manufacturing/ManufacturingController.php`
- `backend/app/Services/Manufacturing/ManufacturingExecutionService.php`
- `backend/database/migrations/2026_11_26_000016_create_route_and_manufacturing_execution.php`
- `docs/manufacturing/route-sop-work-instruction-framework.md`

## Collected source/artifacts
- Local app `docs/WORKFLOWS.md` and `docs/modules/BRANCH_OPERATIONS.md` contain generic operational workflow notes, not canonical route graph definitions.
- The Python reference fixture reports a 19-stage route replay and optional stage 10 skip. That is a separate SQLite/Python test fixture, not production Laravel/PostgreSQL evidence.

## Remaining build / verification
Implement versioned route graphs, ordered stage/operation definitions, optional vs required stages, controlled skip reasons/approval, SOP/work-instruction version attachment, station/machine/skill prerequisites, route release snapshots and rework loops. Test illegal skips, out-of-order transitions, concurrent scans, version changes during active orders, audit evidence and replay.

## Current integrated baseline — 30 November 2026

**Authoritative cross-WP reconciliation:** `docs/audit/wp00-wp16-integrated-baseline-reconciliation-2026-11-30.md`. This dated record supersedes older task-count, candidate-PR and branch-status statements earlier in this map without deleting historical evidence.

- Existing task inventory for this package: **6** PROD-WP task IDs; checked complete in the execution plan: **0**; remaining open there: **6**.
- Current package disposition: PR #41 was merged into delivery at df7ac5acaee69e1cb9eaf0e7197c41d027b4842e and adds a conditional manufacturing-route evaluator. Full route/SOP/WI versioning, deviation/rework and execution acceptance remain open.
- Canonical integration branch: `delivery/autonomous-wp-01-16`; current audited head at this snapshot: `a8342ce5b1c4fb9bf8f993de4d3da31b2a3ccc1d`.
- Application source remains in the single canonical `backend/` and `frontend/` trees. This package map owns scope/source/evidence pointers, not a duplicate application implementation.
- The fixed WP-00→WP-16 order, existing task IDs, R3/GAR identity, architecture and human-only production/legal controls are unchanged.
