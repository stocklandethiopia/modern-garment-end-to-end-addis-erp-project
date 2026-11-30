# WP-00–WP-16 source and implementation map

This directory is the **work-package index and evidence map**, not a second application source tree. Canonical runtime code remains in `backend/`, `frontend/`, `backend/database/migrations/`, `backend/tests/` and the corresponding CI workflows. The maps point to exact paths and identify unmerged candidate branches separately; they do not duplicate source code or imply completion.

## Work-package index
| WP | Map | Current disposition |
|---|---|---|
| 00 | `wp-00-governance-and-delivery-control/SOURCE_MAP.md` | Owner-accepted governance/delegation; 5 existing WP-00 task rows remain unchecked; maintain sequence and evidence |
| 01 | `wp-01-requirements-traceability/SOURCE_MAP.md` | R3/GAR reconciliation preserved; PR #47 merged 128-row CAP-004 trace register/CI guard; 128 acceptance states NOT_VERIFIED; tasks 002–006 open |
| 02 | `wp-02-ethiopia-legal-localization/SOURCE_MAP.md` | Source/design and draft governance candidate PR #44 exist; unmerged, WP-01 predecessor and qualified approval/activation remain open |
| 03 | `wp-03-enterprise-saas-identity-organization/SOURCE_MAP.md` | PR #39 tenant/org/identity foundation merged; full SaaS identity, scope, lifecycle, entitlement and WP-03 acceptance remain open |
| 04 | `wp-04-initiative-merchandising-range-planning/SOURCE_MAP.md` | Partial canonical workflow and tests |
| 05 | `wp-05-plm-design-studio-product-development/SOURCE_MAP.md` | Partial PLM/BOM/sample foundation |
| 06 | `wp-06-industrial-engineering-capacity-readiness/SOURCE_MAP.md` | IE foundation; full study/line balance/readiness evidence open |
| 07 | `wp-07-sourcing-procurement-material-traceability/SOURCE_MAP.md` | Partial sourcing/traceability foundation |
| 08 | `wp-08-route-sop-work-instruction-framework/SOURCE_MAP.md` | PR #41 conditional route evaluator merged; complete route/SOP/WI lifecycle and exception gates remain open |
| 09 | `wp-09-departmental-manufacturing-execution/SOURCE_MAP.md` | Partial MES; full departmental WIP replay and genealogy open |
| 10 | `wp-10-production-planning-workforce-skills/SOURCE_MAP.md` | Partial IE/workforce; includes PROD-WP10-005 continuous improvement and new PROD-WP10-007 individual performance lifecycle; implementation remains open |
| 11 | `wp-11-quality-compliance-capa-hse/SOURCE_MAP.md` | PR #39 quality-state/migration foundation merged; full buyer QC/AQL/compliance/CAPA/HSE workflows open |
| 12 | `wp-12-warehouse-distribution-retail-commerce/SOURCE_MAP.md` | Finished-goods and fulfilment foundations; WMS/POS/channel commerce open |
| 13 | `wp-13-finance-accounting-costing-treasury-tax/SOURCE_MAP.md` | Finance posting foundation; costing/treasury/tax/FX open |
| 14 | `wp-14-people-payroll-benefits-compensation/SOURCE_MAP.md` | PR #39 draft payroll/provenance foundation merged; full HR lifecycle and legal approval/runtime open |
| 15 | `wp-15-analytics-integrations-agent-governance/SOURCE_MAP.md` | PR #39 agent/device/document/outbox foundations and PR #42 cross-cutting technology/agent standard merged; full provider/runtime/KPI/agent operations open |
| 16 | `wp-16-end-to-end-verification-release/SOURCE_MAP.md` | PR #43 migration static guard and PR #47 WP-01 trace CI integrated; full E2E, security, NFR, recovery, installer, UAT and AT-REL gates open |

## Current integrated baseline — 30 November 2026

The single cross-package status, task arithmetic, source/consumer dependencies, platform/agent responsibility and release evidence are maintained in [WP-00–WP-16 Integrated Baseline Reconciliation](docs/audit/wp00-wp16-integrated-baseline-reconciliation-2026-11-30.md). The master plan remains the source of existing PROD-WP task IDs and order: 126 tasks, 1 checked complete and 125 open. All historical candidate notes below are subordinate to the latest dated state in that reconciliation and the current GitHub handover register.

## Source custody and architecture boundary
- Collected material is preserved under `source-intake/stockland-garment-erp-local-v0.3.0/`; its manifest/provenance and known limitations are described in `docs/audit/source-intake-to-wp-disposition-register-2026-11-28.md`.
- The Stockland v0.3.0 package is a Node.js/SQLite local application with a 45-table schema. It is source/reference material to analyze and port; it is not a replacement for the approved Angular/Laravel/PostgreSQL SaaS architecture.
- The X POS reference collection is a small, licensed selection of six source modules/tests. It is not a complete Stockland POS, WMS or manufacturing application.
- Never copy a source screen or CRUD table and call it a completed WP. Implement business controls, authorization, durable records, ledger effects, audit, failure handling and tests in the canonical application.
- Candidate branches and PRs remain candidates until their exact source, migrations, dependencies, tests and merge order have been reconciled against the current `delivery` head.

## Package acceptance
Every WP map must be completed with: source path and provenance, target code/schema/UI/API paths, requirement IDs, normal/negative/partial/retry/concurrency/reversal scenarios as applicable, exact-SHA CI evidence, operational documents, known legal/professional gates and handover status. A workflow that did not execute the relevant job is NOT RUN, not PASS. A passing component build does not equal WP acceptance or production approval.

**Canonical integration branch:** `delivery/autonomous-wp-01-16`.  
**Production promotion branch:** `main` only after WP-16 and accountable release authorization.  


## Detailed legacy table migration map
The complete 45-table legacy SQLite-to-canonical PostgreSQL disposition, including source column inventory, target WP, existing schema equivalents, missing subledgers and data-migration controls, is recorded in `docs/audit/stockland-v0.3-45-table-port-disposition-2026-11-28.md`. Do not create or import a generic 45-table clone; implement the decomposed domain models and acceptance gates in the WP maps.
