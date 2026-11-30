# WP-02 — Ethiopia legal and regulatory localization source map

**Disposition:** legal-source and localization material exists; qualified local legal/payroll/tax approval and production rule activation are not established by this source inventory.

## Collected source/artifacts
- `docs/localization/ethiopia.md`
- `docs/localization/ethiopia-legal-regulatory-register.md`
- `docs/hr/workforce-payroll-pension-benefits-compensation.md`
- `docs/hr/payroll-and-variable-compensation.md`
- `source-intake/stockland-garment-erp-local-v0.3.0/source/docs/modules/HR_PAYROLL.md`
- Candidate localization evidence on `work/wp03-wp14-organogram-payroll-plan-2026-11-27` and `work/wp14-ethiopia-payroll-localization-2026-11-27`: legal requirements matrix, engineering release gate, candidate calculation fixtures and rule-payload template. These candidate files are not yet canonical delivery files.

## Canonical target paths
- `docs/localization/` — source register, jurisdiction/effective-date notes and approval history.
- `backend/app/Services/Localization/` (create only when the approved bounded context requires a distinct service).
- `backend/database/migrations/` — effective-dated rules, immutable source evidence, and approval state.
- `backend/tests/Feature/` and `backend/tests/Unit/` — source version, effective-date boundary and approval-gate tests.
- `frontend/src/app/features/localization/` — authorized legal-rule review/configuration UI, not a silent rule editor.

## Remaining build / verification
Inventory every applicable federal/regional authority, source instrument, article, publication/effective date, amendment and official evidence. Store source hash, version, status, supersession, reviewer and qualified approval. Add date-boundary tests and make unverified/expired rules non-activatable. Do not calculate/activate statutory payroll or tax rules from illustrative sample CSVs alone.

## Current integrated baseline — 30 November 2026

**Authoritative cross-WP reconciliation:** `docs/audit/wp00-wp16-integrated-baseline-reconciliation-2026-11-30.md`. This dated record supersedes older task-count, candidate-PR and branch-status statements earlier in this map without deleting historical evidence.

- Existing task inventory for this package: **8** PROD-WP task IDs; checked complete in the execution plan: **0**; remaining open there: **8**.
- Current package disposition: PR #44 remains open/draft/unmerged at head 27a3760ab35e3489973ec8d2e8ecf43e8b8577c9. Candidate exact-head tests passed, but WP-01 predecessor completion and qualified legal review/activation are not established; no statutory rule is active by this PR.
- Functional application/source baseline audited for this reconciliation (before the WP-00 documentation synchronization): `a8342ce5b1c4fb9bf8f993de4d3da31b2a3ccc1d`.
- Current canonical delivery head after PR #49: `f008939d147a77947b13806d3b312613755cc8e6` on `delivery/autonomous-wp-01-16`.
- Application source remains in the single canonical `backend/` and `frontend/` trees. This package map owns scope/source/evidence pointers, not a duplicate application implementation.
- The fixed WP-00→WP-16 order, existing task IDs, R3/GAR identity, architecture and human-only production/legal controls are unchanged.
