# WP-16 — end-to-end verification, installer and release source map

**Disposition:** executable Angular/Laravel CI, PostgreSQL 18 migrations/RLS, schema evidence and combined WP candidate assembly are exact-head verified. Full product E2E, migration upgrade/recovery, operational quality and signed release evidence remain active.

## Canonical source paths
- Workflows: `.github/workflows/ci.yml`, `.github/workflows/wp01-16-completion-verification.yml`.
- Backend tests: `backend/tests/Feature/`, `backend/tests/Unit/`.
- Frontend tests: `frontend/src/app/**/*.spec.ts`.
- Installer/runtime: `Makefile`, `docker-compose.yml`, `docker/postgres/init/010-create-roles.sql`, backend and frontend build manifests/lockfiles.
- Release specification: `docs/release/end-to-end-acceptance-security-deployment.md`, `docs/engineering/development-deployment.md`, `docs/engineering/code-quality.md`.
- Evidence: `docs/verification/WP01-WP16-implementation-and-verification-status-2026-11-26.md`, `docs/work-packages/handover-register.md`.

## Existing verified evidence — refreshed 28 November 2026
- Canonical delivery SHA `3438ab47240c10ce5ea5f1f772c1570cc2191134`: exact ERP CI #46086017090 passed all three jobs (Laravel/PostgreSQL, Angular, dependency-lock reconciliation).
- Master audit PR #30 head `12707a51a76c51110d07e9d4375eac1c2ec37d60`: ERP CI #46122655184 and configured WP/component verification #46122655071 both passed; these are documentation-audit checks, not full 125-task or E2E-001–008 acceptance.
- PR #27 candidate SHA `b6e5486324e0eca18c065b253d1640ea7e6f2416`: ERP CI #46080661268 and component/WP-01 source verification #46080661241 passed. Those validate that candidate branch only; PR #27 is not merged.
- PR #29 candidate SHA `c716757e3b0fe091b2e6223b416237d32e455c8e`: ERP CI #46089028046 and component/WP-01 verification #46089027993 passed; those validate only the PR branch.
- PR #1 → main merge-preview ERP CI #46086022250 checked out synthetic merge SHA `4570039...` and failed at Pint on one style finding in `QualityInspectionReviewStateTest.php`; backend migrations/feature tests were skipped, Angular passed. This does not contradict the direct delivery SHA #46086017090 pass.
- Source-intake local package checks and the Python reference runtime checks are separate evidence, not canonical WP-16 acceptance. Full live PR/migration/evidence inventory is in `docs/audit/corrective-action-execution-ledger-2026-11-28.md`.

## Remaining build / verification
Exact final-SHA backend/frontend/API/E2E, migration upgrade/recovery, RLS adversarial, concurrency/race, idempotency/replay, security/dependency/secret/container, accessibility, performance/load/soak, backup/restore/PITR/DR, installer reproducibility, staging/UAT, rollback and monitoring. Record artifacts and hashes. A green component workflow is not full ERP release approval.


## Current exact-head verification and release execution — 29 November 2026

PR #39 candidate `7068f5853896df384fa892e509b4cac9ca829b27` passed ERP CI [#46263877381](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46263877381) and combined WP-00–WP-16 [#46263877375](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46263877375); all five combined jobs passed, including candidate assembly. Exact-head evidence: 153 backend tests / 1,827 assertions; 40 Angular tests across 12 files and production build; PHP Pint 160 files; clean PostgreSQL 18.7 migrations; schema/RLS inventory 138 tables / 1,997 columns / 2,679 constraints / 528 indexes / 475 FK relationships / 134 forced-RLS tenant/domain tables. Candidate artifact ID `15310663925`; schema catalog artifact ID `15311272513`.

Remaining WP-16 actions: complete forward recovery and backup/restore/PITR/DR, portable reproducible installer, non-root images, SBOM/provenance/signature, E2E-001–008 and Miret journeys, concurrency/soak/load, adversarial tenant/security, accessibility, staging/UAT and monitoring/rollback. A GitHub Release must be created only from a tag whose manifest validates AT-REL-001–012 on that exact commit with required accountable approvals. Current CI evidence is candidate/component evidence, not completion of those release gates.


## 30 November 2026 — CAP-030 migration integrity and promotion-preview gate

- Static validator: `scripts/check-migrations.py`.
- Immutable historical sequence register: `scripts/migration-sequence-baseline.json`.
- Regression suite: `scripts/tests/test_check_migrations.py` (25 local tests passed before PR creation).
- GitHub workflow: `.github/workflows/migration-static-checks.yml`, triggered for pushes and pull requests targeting main/delivery, plus manual dispatch.
- The checker preserves both historical 000009 migration files and rejects any additional or missing file on that exception sequence.
- Delivery at `1c3f55a3d565d91d3e8692ca32e6f8036a6259d8` contains 45 PHP migration files, including migration 000043. The exact 000009 historical duplicate is the only accepted sequence duplicate.
- Main at `4828ddcc772bd2e8606c6cae05383b054d1a6457` contains a separate malformed `2026_11_27_000038_repair_quality_inspection_review_state.php`; combining branches creates a second 000038 and repeats the migration slug. The main PR merge-preview is expected to fail this static gate until the collision is reconciled safely.
- This is a fast static gate only. PostgreSQL 18 upgrade/migration, restricted-role, forced-RLS, schema catalog, feature tests, full WP checks, recovery/restore and final AT-REL evidence remain required.
- Current baseline ERP CI run [#46335924693](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46335924693) passed on the parent delivery SHA. The new guard's GitHub Actions result is pending its PR-head execution.

## 30 November 2026 — exact PR #43 verification and delivery migration depth

PR #43 guard branch head `0611af9fa205cc62e3703f55e68233433efec848` passed all exact-head gates:
- Migration static integrity [#46336923904](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46336923904): 25 regression tests and scan of all 45 PHP migrations; zero errors and one approved historical 000009 warning.
- ERP CI [#46336923888](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46336923888): Laravel/PostgreSQL and Angular build/test jobs passed.
- Combined WP-00–WP-16 [#46336923913](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46336923913): all five jobs passed; backend 163 tests / 1,853 assertions; Angular 42 tests / 13 files; schema catalogue 138 tables, 2,000 columns, 2,682 constraints, 528 indexes and 475 FK relationships; 134 forced-RLS tables; combined evidence artifact assembled.

The verified delivery migration inventory is 45 PHP files and includes migrations through 000043. The PostgreSQL 18 upgrade rehearsal begins at 000032 and executes the ordered delivery migrations under the restricted migration role. Do not rely on the older historical 000041-only checkpoint below for current migration depth.

PR #1 → `main` remains open/draft and dirty. Its merge preview cannot yet be relied upon to execute the new main-targeted static gate until the same-path quality test conflict is resolved. The main-only malformed 000038 must be reconciled without renaming or mutating the already-integrated delivery migration, and its applied state in any target database must first be verified.

## Current integrated baseline — 30 November 2026

**Authoritative cross-WP reconciliation:** `docs/audit/wp00-wp16-integrated-baseline-reconciliation-2026-11-30.md`. This dated record supersedes older task-count, candidate-PR and branch-status statements earlier in this map without deleting historical evidence.

- Existing task inventory for this package: **10** PROD-WP task IDs; checked complete in the execution plan: **0**; remaining open there: **10**.
- Current package disposition: PR #43 migration static integrity guard is merged at 33ea873e7f59c4321609165b79d1ee5004301f57. PR #47 adds WP-01 trace verification in the combined workflow. E2E-001–008, security/penetration, NFR/load/soak, restore/DR, installer/SBOM/signature, staging/UAT and AT-REL-001–012 remain release requirements; a GitHub Release is not established.
- Canonical integration branch: `delivery/autonomous-wp-01-16`; current audited head at this snapshot: `a8342ce5b1c4fb9bf8f993de4d3da31b2a3ccc1d`.
- Application source remains in the single canonical `backend/` and `frontend/` trees. This package map owns scope/source/evidence pointers, not a duplicate application implementation.
- The fixed WP-00→WP-16 order, existing task IDs, R3/GAR identity, architecture and human-only production/legal controls are unchanged.
