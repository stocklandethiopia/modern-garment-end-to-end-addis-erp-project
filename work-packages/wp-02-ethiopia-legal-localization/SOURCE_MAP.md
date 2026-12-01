# WP-02 — Ethiopia legal and regulatory localization source map

**Disposition:** tenant-isolated statutory-source governance is integrated in delivery by PR #59; the Angular regulatory source workbench is implemented on CAP-037 branch PR #60 and has exact-SHA ERP CI, combined WP and migration-integrity PASS evidence. Remaining WP-02 work concerns complete domain coverage, source-to-rule operationalization, locale/calendar behavior and end-to-end statutory/finance/payroll consumers—not Product Owner sign-off.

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
- Current package disposition: the original PR #44 branch is a stale candidate and is not used for integration. CAP-036 reconstructs its reusable source foundations on `work/wp02-cap036-regulatory-source-governance-2026-12-01` from current delivery base `5dca0c86885bef33c8dd6348daee0dbf816026a0`; regulatory migration is renumbered to 000045 to preserve the already-merged WP-04 migration 000044. Exact-head gates are pending.
- Canonical integration branch at CAP-036 start: `delivery/autonomous-wp-01-16` at `5dca0c86885bef33c8dd6348daee0dbf816026a0`.
- Application source remains in the single canonical `backend/` and `frontend/` trees. This package map owns scope/source/evidence pointers, not a duplicate application implementation.
- The fixed WP-00→WP-16 order, existing task IDs, R3/GAR identity, architecture and human-only production/legal controls are unchanged.


## CAP-036 — WP-02 statutory-source governance engineering slice (1 December 2026)

**Task ownership:** existing `PROD-WP02-001`, `PROD-WP02-002`, `PROD-WP02-003` and `PROD-WP02-008` are the primary task owners for the portions described below; no new PROD-WP task has been created. The full eight WP-02 tasks remain open.

**Candidate:** `work/wp02-cap036-regulatory-source-governance-2026-12-01`  
**Base:** delivery `5dca0c86885bef33c8dd6348daee0dbf816026a0`  
**Migration:** `backend/database/migrations/2026_12_01_000045_create_regulatory_source_governance.php`. Existing WP-04 migration `2026_11_30_000044_create_initiative_condition_fulfillment.php` remains unchanged.

### Implemented source paths in this candidate

- `RegulatorySourceGovernanceController.php` and `RegulatorySourceGovernanceService.php` — tenant-scoped authority/instrument/version, source verification, clause, source relationship, applicability, change proposal, review, approval, activation and obligation APIs/domain workflows.
- Migration 000045 — fourteen tenant-leading, tenant-composite-key regulatory tables; forced RLS; restricted runtime grants; immutable source evidence and transition guards; exact statutory rule provenance on the existing rule version.
- `backend/routes/domain-api.php` — authenticated tenant API routes.
- `DomainCapabilityAuthorizer.php`, `AppServiceProvider.php`, `TenantDomainRoleAssignmentController.php` — domain capability definitions and the named compliance role allowlist.
- `FinanceControlService.php` — payroll rule selection requires active rule, matching activation event/hash, current source verification, APPLIES profile, same legal entity/effective period; the payroll run line receives an immutable input/result rule snapshot.
- `RegulatorySourceGovernanceWorkflowTest.php`, `DomainRlsSecurityTest.php`, `PayrollRunLineIntegrityTest.php` — PostgreSQL test coverage for source-to-activation separation of duties, latest verification decision, payroll same-entity/period provenance, RLS and immutable payroll snapshots.
- `docs/database/wp01-wp16-database-table-inventory-2026-12-01.csv` and the PostgreSQL inventory/upgrade scripts define the candidate post-migration schema contract and 000045 rollback/reapply rehearsal.

### REG-001–REG-005 task crosswalk

- REG-001 → PROD-WP02-001 (authority-by-authority primary-source inventory).
- REG-002 → PROD-WP02-002 (immutable source bytes/snapshots, versions, hashes and provenance).
- REG-003 → PROD-WP02-008 (draft change proposal, impact, test-vector and qualified-review lifecycle; PROD-WP02-003 supplies the reusable rule-version structure).
- REG-004 → PROD-WP02-008 (formal approval, activation, suspension and change monitoring).
- REG-005 → PROD-WP02-003 (effective-dated reproducible rule versions and transaction snapshot contract; downstream consumers still depend on WP-07/WP-13/WP-14).

The CAP-004 method trace and requirement-disposition rows now contain those primary task IDs and their rationale. All five `REG-001–REG-005` acceptance states remain `NOT_VERIFIED`; canonical implementation status remains `not_started` until this candidate is integrated and each acceptance scenario passes.

### Release and legal boundary

This is source-governance infrastructure, not substantive Ethiopian legal validation. No official legal instrument, clause, rate, threshold, applicability determination or professional qualification is pre-seeded or claimed verified. No rule has been activated. The code can capture a proposed source/checksum and workflow evidence; it cannot replace qualified local legal/payroll/tax/customs review. Live statutory execution, payroll posting, remittance, tax filing and payment remain disabled pending their separate approved gates.

### Remaining WP-02 work

Complete the Angular legal-source/review workbench and navigation; authority-by-authority official source inventory and source-byte capture; Ethiopia calendar/date and locale behaviors; effective-dated tax, payroll, customs, FX, employment, pension, privacy/HSE/environment/product-compliance domain rule packs; full change monitoring and operational notices; requirement-specific negative/retry/concurrency/adversarial tests; per-task operator runbooks, export/restore and recovery evidence; independent qualified local reviews and approvals. This CAP is a partial source-governance implementation only.

**Exact-head evidence at PR #59 code head `b8731a95a714d6d02cfa6621fa8ea585f6d3e7d4`:** ERP CI #46528320478, combined WP-00–WP-16 #46528320497 and migration static integrity #46528320474 all PASS. PostgreSQL 18 upgrade 000032→000045 (13 migrations), restricted-role migration, 000045 rollback/reapply and forced-RLS/catalog checks pass. Observed inventory: 154 tables, 2,252 columns, 3,083 constraints, 594 indexes, 553 FKs and 150 forced-RLS tables. Backend: 176 tests / 2,146 assertions; Angular tests/build pass; combined candidate artifact 15430143951 and schema catalog artifact 15430148873. These results verify the CAP slice only; all eight PROD-WP02 task acceptances and REG-001–005 remain open/NOT_VERIFIED, and no statutory rule is activated.


## CAP-037 — Regulatory source workbench and route completion (2 December 2026)

**Existing task ownership:** `PROD-WP02-001`, `PROD-WP02-002`, `PROD-WP02-003`, `PROD-WP02-008`; no new task or work-package identifier is introduced.

**Branch / PR:** `work/wp02-cap037-regulatory-review-workbench-2026-12-01` / [PR #60](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/pull/60)  
**Base delivery:** `d23534ca77db170d3339f13d9230e01cd10d53e7`  
**Verified implementation SHA before feature-test additions:** `8475c3b3e3f7d392c0d2eeabc5978f144f7629e2`  
**Subsequent test additions:** `ca5876e4819ecf45aebdf2fd650d2ff6b1f2a36a` (component behavior tests) and `883a0b7b8140786131419ecdea95b24c2c1a9ef8` (API client contract tests); CI rerun is required for this newer branch head.

### Implemented source paths

- `frontend/src/app/features/localization/regulatory-workbench.component.ts` — tenant-aware authority, instrument/version, source-verification, clause, applicability, proposal/review/approval and obligation/occurrence orchestration.
- `frontend/src/app/features/localization/regulatory-workbench.component.html` — tabbed forms, source registers, version detail, hash display, review queues and obligation evidence forms.
- `frontend/src/app/features/localization/regulatory-workbench.component.css` — responsive component-scoped layout, register cards, forms, states and keyboard focus styling.
- `frontend/src/app/features/localization/regulatory-workbench.service.ts` — typed HTTP access to `/api/v1/regulatory` tenant endpoints.
- `frontend/src/app/features/localization/regulatory-workbench.component.spec.ts` — component loading, active-tenant boundary, command serialization and denied-capability handling tests (new candidate).
- `frontend/src/app/features/localization/regulatory-workbench.service.spec.ts` — API route, method, body and source-version linkage contract tests (new candidate).
- `frontend/src/app/app.routes.ts` and `frontend/src/app/app.component.ts` — route and navigation registration.
- `docs/architecture/application-folder-code-map.md` — updated canonical frontend source map.

### Exact-head verification already observed

On SHA `8475c3b3e3f7d392c0d2eeabc5978f144f7629e2`:
- ERP Continuous Integration [#46543307620](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46543307620): PASS; Laravel 13/PostgreSQL 18 job, Angular 22 tests/build, dependency audits and schema/migration checks passed.
- Combined WP-00–WP-16 verification [#46543307516](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46543307516): PASS; backend/database, Angular build/tests, WP-00 governance, WP-01 source integrity and combined artifact assembly all passed.
- Migration static integrity [#46543308841](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46543308841): PASS.

The two added regulatory UI/API test files post-date this verified SHA, so they must run on the latest branch head before this CAP increment is merged. This exact-SHA distinction is a technical verification rule, not a request for owner sign-off.

### Engineering policy

The submitted project legal evidence package is an accepted project input. Do not request a duplicate owner submission or formal project acceptance. Link existing source registers and evidence to executable workflows and rule versions. Preserve legal-source provenance and domain-level controls required for actual statutory actions. No Product Owner sign-off is required for code, PR merge, integration release or GitHub engineering verification.
