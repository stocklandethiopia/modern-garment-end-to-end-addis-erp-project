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


## 30 November 2026 — REG-001–REG-005 statutory-source governance implementation increment

**Engineering branch:** `work/wp02-ethiopia-regulatory-source-governance-2026-11-30` (isolated; not merged). This increment establishes the governed source registry and workflow infrastructure. It does not declare any Ethiopian legal instrument or tax/pension/customs/labour rate substantively verified, applicable, approved or activated.

### Implemented source paths

- `backend/database/migrations/2026_11_30_000044_create_regulatory_source_governance.php` — fourteen tenant-scoped tables for authorities, instruments, immutable source versions, source verification decisions, clause evidence, source relationships, applicability profiles, change proposals, bounded-context impacts, professional review decisions, activation events, obligations, obligation occurrences and immutable transaction rule snapshots. Extends the existing statutory-rule record with exact instrument/clause/applicability/proposal/activation provenance. Adds forced RLS, tenant-composite foreign keys, restricted runtime grants, immutable evidence triggers and guarded transitions.
- `backend/app/Services/Localization/RegulatorySourceGovernanceService.php` — tenant-scoped source/version registration, official-domain verification, source checksum confirmation, clause evidence, applicability, change proposal, submission/review/approval/activation separation, obligation lifecycle and audit/outbox recording.
- `backend/app/Http/Controllers/Localization/RegulatorySourceGovernanceController.php` — validated request boundary and ability checks for registry and workflow operations.
- `backend/routes/domain-api.php` — tenant-protected `/regulatory` routes for authority/instrument/version/source/clause/relationship/applicability/proposal/review/approval/activation/obligation operations.
- `backend/app/Services/Authorization/DomainCapabilityAuthorizer.php`, `backend/app/Providers/AppServiceProvider.php`, and `backend/app/Http/Controllers/Enterprise/TenantDomainRoleAssignmentController.php` — domain abilities, Gate definitions and role assignment allowlist for the Ethiopia compliance roles.
- `backend/app/Services/Finance/FinanceControlService.php` — payroll rule consumption now requires an ACTIVE rule with a matching activation event/hash, current verified source decision, matching APPLIES legal-entity profile and effective-period coverage. Each payroll run line stores immutable per-rule input/result provenance in `regulatory_transaction_rule_snapshots`.
- `backend/tests/Feature/DomainRlsSecurityTest.php` and `backend/tests/Feature/PayrollRunLineIntegrityTest.php` — RLS, grant, insert-state and immutable payroll snapshot assertions.

### Control model

1. A rule is inserted only as `UNVERIFIED` / `INACTIVE`; no direct insertion as approved or active.
2. The latest source-verification decision governs. A later rejection or needs-review decision supersedes an earlier verified decision.
3. Clause transcription, source verification, applicability assessment, proposal author, professional reviewer, compliance approver and statutory activator are separated by the service checks and distinct capability roles.
4. The latest qualified review must be ACCEPT with all four checks. Applicability must match the exact instrument version and clause, be APPLIES for the legal entity, and cover the whole effective period.
5. Activation requires a durable event and four distinct actors. Activation hash binds rule payload, source checksum/version, clause checksum, applicability basis, review/approval actors and reason.
6. Payroll calculation may consume only an active rule with matching activation evidence and creates a rule snapshot. This does not post payroll, authorize payment or finalize GL.
7. Evidence tables are append-only; proposal and obligation transitions are database guarded. Runtime permissions are column/table scoped; all new tenant tables force RLS.

### Acceptance still pending

This is an implementation candidate, not an accepted WP-02 release. Exact-head PostgreSQL 18 migration/upgrade and rollback rehearsal, tenant isolation/adversarial tests, service/API feature tests, static analysis, Angular workspace integration, end-to-end workflow checks and full WP-00–WP-16 gates must pass. The role/qualification references are recorded accountability evidence; they do not independently validate a person's external professional credential. No statutory instrument data is pre-seeded and no rule is activated by default. Human qualified legal/professional/owner approvals remain mandatory.
