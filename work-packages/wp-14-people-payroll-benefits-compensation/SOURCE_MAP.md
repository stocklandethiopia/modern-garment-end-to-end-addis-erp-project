# WP-14 — people, payroll, benefits and compensation source map

**Disposition:** PR #39 now includes an evidence-bound Ethiopia payroll calculation draft, statutory-source document linkage, payroll-line evidence hash and immutable run-line controls. Full HR lifecycle, qualified statutory interpretation and live payroll activation remain separate tasks.

## Canonical source paths
- Baseline migration: `backend/database/migrations/2026_11_26_000020_create_finance_and_payroll_review_foundation.php`.
- Specs: `docs/hr/workforce-payroll-pension-benefits-compensation.md`, `docs/hr/payroll-and-variable-compensation.md`, `docs/localization/ethiopia.md`, `docs/localization/ethiopia-legal-regulatory-register.md`.
- Shared domain dependencies: `backend/app/Services/Planning/IndustrialEngineeringService.php`, `backend/app/Services/Finance/FinanceControlService.php`, `backend/app/Services/Authorization/DomainCapabilityAuthorizer.php`.

## Collected/candidate source
- Local v0.3: `src/modules/enterprise.mjs`, `src/migrations/002_enterprise.sql`, `docs/modules/HR_PAYROLL.md`, `templates/imports/employee-template.csv` — basic employee/contract/attendance/payroll only.
- Consolidated PR #39 paths: `backend/app/Services/Payroll/EthiopiaPayrollCalculator.php`, `backend/app/Services/Finance/FinanceControlService.php`, `backend/app/Http/Controllers/Finance/FinanceControlController.php`, `backend/config/payroll.php`, `backend/tests/Unit/EthiopiaPayrollCalculatorTest.php` and `backend/tests/Feature/PayrollRunLineIntegrityTest.php`. Ordered migrations 000039 statutory source document, 000040 payroll line evidence hash and 000041 payroll run-line immutability.
- Candidate plan and organogram documents are on `work/wp03-wp14-organogram-payroll-plan-2026-11-27`.

## Remaining build / verification
Implement person/employment/contracts/assignments, HR position/org connection, recruitment/onboarding, skills/training, time/attendance, shift/leave/overtime, benefits/pension, grievance/due process, exit/final pay, secured evidence and audit. Add distinct payee classification for employee, contractor, creator, reseller, subcontractor and supplier; effective-dated Ethiopian rules, independent source hashes, payroll-to-GL and remittance reconciliation. Do not activate candidate tax/pension parameters until qualified legal/payroll review and exact rule-vector approval.


## Candidate verification checkpoint — 28 November 2026
PR #20 head `4b89e9f7cbbc939d3080b70e3fc48b247e72abb5` remains stale/diverged against current delivery (69 ahead / 63 behind; merge base `fc01eced62b97c4ec27f0075264fc8ba0fb11851`). Its associated ERP CI #46024115391 and WP verification #46024115411 concluded FAILURE, but job details returned no step summaries (`steps: null`); the available evidence does not establish that PHP, PostgreSQL, application or source tests actually ran. Rebase and verify on a fresh exact head before assigning a code-test disposition. Candidate migration identities 000033, 000034 and 000036 collide with other work. Both employee-master release and statutory activation remain false; no legal or professional approval is implied. See CAP-006/007/024/030 in the execution ledger.


## Verified corrective-action receipt — 29 November 2026

PR #39 exact candidate head `7068f5853896df384fa892e509b4cac9ca829b27` passed ERP CI #46263877381 and combined WP verification #46263877375. The 153-test / 1,827-assertion suite includes EthiopiaPayrollCalculatorTest and PostgreSQL payroll run-line integrity tests. Migrations 000039–000041 bind source documents, line hashes and immutable run-line controls. Candidate calculation remains draft-only; `employee_master_release_ready=false` and `statutory_activation_enabled=false` remain unchanged. No legal/professional approval, actual payroll run, statutory remittance or bank payment is claimed. Remaining: person/employment/contracts, onboarding/offboarding, attendance/rosters/leave/overtime, benefits/loans/pension, approved rule vectors, payslip/final settlement and payroll-to-GL/remittance reconciliation.

## Current integrated baseline — 30 November 2026

**Authoritative cross-WP reconciliation:** `docs/audit/wp00-wp16-integrated-baseline-reconciliation-2026-11-30.md`. This dated record supersedes older task-count, candidate-PR and branch-status statements earlier in this map without deleting historical evidence.

- Existing task inventory for this package: **8** PROD-WP task IDs; checked complete in the execution plan: **0**; remaining open there: **8**.
- Current package disposition: PR #39 payroll calculation/provenance foundations are integrated; HR lifecycle, official Ethiopian legal validation, approved employee/time/benefit/payroll workflows and statutory/bank execution remain open and human-controlled.
- Canonical integration branch: `delivery/autonomous-wp-01-16`; current audited head at this snapshot: `a8342ce5b1c4fb9bf8f993de4d3da31b2a3ccc1d`.
- Application source remains in the single canonical `backend/` and `frontend/` trees. This package map owns scope/source/evidence pointers, not a duplicate application implementation.
- The fixed WP-00→WP-16 order, existing task IDs, R3/GAR identity, architecture and human-only production/legal controls are unchanged.
