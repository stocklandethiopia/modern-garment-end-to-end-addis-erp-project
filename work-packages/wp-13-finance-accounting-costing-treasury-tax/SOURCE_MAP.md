# WP-13 — finance, accounting, costing, treasury and tax source map

**Disposition:** finance posting controls, GL foundation, customer credit and payroll-review foundation exist; full manufacturing costing, stock valuation, treasury, tax/VAT/withholding, FX and intercompany accounting are incomplete.

## Canonical source paths
- `backend/app/Http/Controllers/Finance/FinanceControlController.php`
- `backend/app/Services/Finance/FinanceControlService.php`
- Migrations: `2026_11_26_000020_create_finance_and_payroll_review_foundation.php`, `000025_create_finance_posting_and_agent_uniqueness_controls.php`, `000026_create_customer_credit_decision_controls.php`.
- Specification: `docs/finance/finance-accounting-treasury-tax-costing.md`.

## Collected source/artifacts
- Local app `src/modules/enterprise.mjs`, `src/migrations/002_enterprise.sql`, `docs/modules/FINANCE.md`, and `docs/DATABASE_SCHEMA.md` contain basic GL/AP/AR/expense/payment/payroll journal examples in SQLite.
- Local source explicitly has a simpler single-company ledger; it is not evidence of full multi-entity garment costing or Ethiopian statutory compliance.

## Remaining build / verification
Complete chart/accounting dimensions, subledgers, supplier/customer settlements, bank and cash reconciliation, period close, budgets, landed cost, fabric/trim/WIP/FG valuation, standard/actual cost variance, intercompany, FX and statutory reports. Connect every stock/manufacturing/payroll transaction to balanced source-linked journals; add concurrency, reversal, cutoff, tax-rule version and period-close tests. Keep statutory calculation activation blocked until WP-02 qualified source approval.

## Current integrated baseline — 30 November 2026

**Authoritative cross-WP reconciliation:** `docs/audit/wp00-wp16-integrated-baseline-reconciliation-2026-11-30.md`. This dated record supersedes older task-count, candidate-PR and branch-status statements earlier in this map without deleting historical evidence.

- Existing task inventory for this package: **8** PROD-WP task IDs; checked complete in the execution plan: **0**; remaining open there: **8**.
- Current package disposition: GL/journal/posting/credit foundations exist; AP/AR, inventory/manufacturing costing, valuation, treasury, bank/cash, tax/FX, period close and accounting UAT remain open.
- Canonical integration branch: `delivery/autonomous-wp-01-16`; current audited head at this snapshot: `a8342ce5b1c4fb9bf8f993de4d3da31b2a3ccc1d`.
- Application source remains in the single canonical `backend/` and `frontend/` trees. This package map owns scope/source/evidence pointers, not a duplicate application implementation.
- The fixed WP-00→WP-16 order, existing task IDs, R3/GAR identity, architecture and human-only production/legal controls are unchanged.
