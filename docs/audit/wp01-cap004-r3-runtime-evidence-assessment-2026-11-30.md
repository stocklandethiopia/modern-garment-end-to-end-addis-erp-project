# WP-01 CAP-004 — R3 requirement-to-runtime evidence assessment

**Assessment date:** 30 November 2026  
**Canonical base:** delivery/autonomous-wp-01-16 at 56a0b93d900f1805d8826dd15896e45cc70a2119  
**R3 source archive SHA-256:** 44f69b36d6ed389633d4e305dacfa825fbdffb99d78cc903e3f050761811a6e7  
**Schema evidence:** PostgreSQL 18.7 catalogue from the exact PR #39 candidate and post-merge delivery CI.

## 1. Disposition and boundary

This is the first durable, 128-row candidate-source inventory for CAP-004. It is a discovery and evidence-index artifact, not requirement acceptance and not a declaration that candidate code satisfies the corresponding acceptance scenarios.

The R3 source package remains immutable. Its 128 canonical_implementation_status values remain not_started. All 128 candidate-register rows explicitly retain NOT_VERIFIED acceptance state. The 120-record legacy GAR inventory remains a distinct source; the 231 R3-to-GAR relationships retain their completed CAP-002 dispositions. This CAP-004 register does not reinterpret them.

The committed register is docs/requirements/wp01-r3-cap004-candidate-register-2026-11-30.csv:
- 128 unique R3 identifiers and their named acceptance scenarios.
- 123 records have one or more candidate source locations in the current Laravel/Angular/migration/test inventory.
- 5 records (MNT-001–MNT-005) have no dedicated runtime source path in the current inventory.
- 0 requirements are marked accepted by this register.

## 2. Exact verification context

PR #39 was merged to delivery at 56a0b93d900f1805d8826dd15896e45cc70a2119.

- ERP CI on exact PR head, run 46325212471: PASS; 154 backend tests / 1,838 assertions; PHP formatting/syntax, dependency audit, PostgreSQL 18 upgrade from migration 000032, restricted-role migrations, schema export, forced-RLS checks, Angular tests and production build passed.
- Combined WP-00–WP-16 verification on the same exact PR head, run 46325212473: PASS; all five jobs, including WP-00 governance, WP-01 R3/CAP-002 source verification and combined candidate assembly.
- WP-01 source-package verification, run 46325212568: PASS.
- Post-merge destination ERP CI on delivery merge SHA, run 46325531439: PASS.

The observed PostgreSQL 18.7 catalogue contains 138 tables, 1,997 columns, 2,679 constraints, 528 indexes, 475 foreign-key relationships and 134 forced-RLS tables. Four non-forced relations remain explicitly classified as global/framework review boundaries: migrations, users, password_reset_tokens and personal_access_tokens. The three identity/authentication relations are not blanket-approved security exemptions.

These receipts prove component, migration and repository verification. They do not prove all 128 requirement-specific acceptance scenarios.

## 3. Candidate-source coverage by work package

| WP | R3 records | Candidate source coverage | Main uncovered workflow groups |
|---|---:|---|---|
| WP-02 | 5 | Finance/payroll legal-rule foundations and source-evidence migration | Official instrument capture/provenance, authority applicability, effective-dated rule lifecycle, obligations calendar, qualified Ethiopian review |
| WP-03 | 15 | Tenant/identity/site/legal-entity/organization/operator services, migrations and Angular foundation | MFA/OIDC/SSO, operator grant automation, delegation/DoA, target-record scopes across every domain, retention/legal hold/export/recovery, full operator UX |
| WP-04 | 10 | Initiative, insight, range, assortment, OTB and pricing candidates | Complete CRM party lifecycle, live market connectors, sell-through/returns feedback and initiative-to-customer acceptance |
| WP-05 | 5 | Design brief/style, measurement/pattern, sample/fit and BOM/tech-pack foundations | 2D/3D/CAD assets, complete sample-room/fit rounds, tech pack, consumption/wastage/substitutions, costing and controlled release |
| WP-06 | 10 | IE standards, work centres, shifts, capacity, costing and skill foundations | Approved time-study evidence, calibrated SAM/SMV, operation bulletins, machine/skill-constrained line balance and factory UAT |
| WP-07 | 10 | Sourcing, supplier/quote/PO/receipt and material-lot foundations | Supplier governance, contract/RFQ, service acceptance, AP three-way match, customs/landed cost, supplier returns/reconciliation |
| WP-08 | 1 | Versioned route/SOP foundation | Executable route conditions, acknowledgement, deviations, rework and department-specific route acceptance |
| WP-09 | 9 | Manufacturing execution, material issue/return, route and WIP foundations | Fabric issue/cutting/bundles, separate trim issue, print/embroidery, sewing, wash/special process, finishing/packing, maintenance/assets/utilities/calibration |
| WP-10 | 10 | Production planning, skill, downtime and IE foundations | Learning paths/certification lifecycle, performance/goals/coaching/succession, daily/hourly line recovery and factory UAT |
| WP-11 | 5 | Quality inspection, defect, CAPA and independent review-state foundations | AQL/sample plans, incoming/inline/end-line/final/shipment inspection, chemical/SDS, HSE/environment and quality UAT |
| WP-12 | 20 | Inventory ledger, raw-material lots, finished goods, locations, reservations, pricing/credit and shipment foundations | Putaway/pick/pack/count, DC/branch/store transfer/replenishment, POS/D2C/marketplace, ATP/CTP, carrier/POD/returns/refunds, full commerce UI |
| WP-13 | 5 | Chart/period/journal posting and reversal foundations | AP/AR/cash/bank, assets/budgets, costing and stock valuation, tax/FX, reconciliation, close, finance UI/UAT |
| WP-14 | 10 | Position/skill, payroll calculator, payroll draft/evidence integrity foundations | Employee lifecycle, attendance/leave/overtime/benefits/loans/final settlement, independent legal review, payslips, GL/remittance and HR/payroll UI |
| WP-15 | 12 | Private documents, extraction staging, outbox, device scan and governed agent proposal foundations | Durable worker lease/replay/dead-letter, provider adapters, workflow/notification runtime, BI definitions, offline device lifecycle, agent UI and effectiveness evaluations |
| WP-16 | 1 | Release manifest, CI evidence, schema catalogue and canonical release workflow | API/web/worker/Python images, non-root hardening, master installer, SBOM/signing/provenance, full E2E/security/load/DR/staging/UAT |

## 4. Candidate code locations

A candidate path is not accepted until its owning method, route, request/response contract, authorization path, data mutation and acceptance test have been inspected together.

- WP-02: FinanceControlController, FinanceControlService, EthiopiaPayrollCalculator; migrations 000020 and 000039; payroll calculator and immutable-line test candidates. No WP-02 legal-rule Angular workbench was found.
- WP-03: TenantController, PlatformAdministrationController, PlatformOperatorGrantController, EnterpriseOrganizationController, LegalEntityController, BusinessSiteController, AccessScopeController and TokenController; tenant/organization/authorization services; migrations 000001, 000013–000014, 000027–000036 and 000042; enterprise/platform/auth Angular workbenches and tenant/RLS/organization tests.
- WP-04: initiative, insight, merchandising planning, assortment-account-terms and sourcing controllers/services; migrations 000004–000005, 000008, 000011 and 000015; merchandising Angular workbenches and initiative/brand-range/demand-OTB tests.
- WP-05: product-development, measurement-pattern, sample-fit and BOM/tech-pack controllers; migrations 000006–000007, 000009 and 000012; product-development Angular views and limited service/feature tests.
- WP-06: industrial-engineering controller/service and IE/capacity/workforce migration 000019; costing candidates. Dedicated IE and costing acceptance coverage remains insufficient.
- WP-07: sourcing controller/service, inventory ledger, migration 000015 and receipt/traceability controls. Purchase-to-pay and supplier lifecycle acceptance is incomplete.
- WP-08/WP-09: manufacturing controller/service and route/MES migration 000016; quality and inventory handoffs. Specialist department-specific route execution paths and UI are absent or unproven.
- WP-10: industrial-engineering, skill/workforce and production execution candidates; migration 000019. Learning/training and individual performance/career paths are not complete domain workflows.
- WP-11: quality controller/service, migrations 000017 and 000038, QualityInspectionReviewStateTest. A complete quality inspector/operator Angular workbench was not found.
- WP-12: inventory-location and finished-goods controllers/services, migrations 000015, 000018, 000023–000026; end-user warehouse/commerce feature families were not found.
- WP-13/WP-14: finance controller/service, payroll calculator, migrations 000020 and 000039–000041, payroll integrity/calculator tests. Finance and HR/payroll Angular feature families were not found.
- WP-15: document integration, outbox, device scan and agent governance services/controllers, migrations 000021 and 000037; current tests do not prove the complete operational worker/agent lifecycle.
- WP-16: release evidence validator, PostgreSQL catalogue exporter and release workflow. The development Compose file contains PostgreSQL and Redis only; production Dockerfiles and the master installer are not complete.

## 5. What is required to move a row beyond NOT_VERIFIED

For each R3 ID and named AT scenario, record:
1. Exact service/controller class and method, route, middleware, policy/gate, request validation, response schema and OpenAPI contract.
2. Exact migration, table, columns, types, tenant-leading/composite foreign keys, unique/check constraints, append-only rules, indexes, RLS policy and runtime/control grants from the generated PostgreSQL 18 catalogue.
3. Exact Angular route/component, service call, actor journey, validation/error handling, keyboard/accessibility behavior and feature entitlement.
4. Domain events/outbox/inbox/worker, idempotency key, retry/lease/fencing, compensation and downstream consumers.
5. Exact unit/feature/API/UI/E2E test names and exact-SHA run evidence for positive, negative, cross-tenant/scope, retry/duplicate, concurrency, rejection, reversal, audit and recovery behavior.
6. Source evidence, operator guidance, runbook, exception path and support/recovery instructions.

When an element does not exist, record NOT_FOUND and create a numbered build task in the owning WP. When source exists but the named acceptance proof does not, record NOT_VERIFIED or NOT_RUN; do not infer PASS from generic CI.

## 6. Immediate CAP-004 execution order

- Completed: R3 package integrity and 128/120 identifier reconciliation; CAP-002 has 231/231 semantic dispositions (230 supported associations, one rejected false association). The R3 source archive and its 128 canonical IDs remain unchanged.
- Current: method-level inspection of WP-02, then WP-03, continuing through the fixed package sequence. Trace source methods, routes, migrations, schema constraints/RLS, UI, tests and evidence.
- Build priority: the five MNT records are the first confirmed no-runtime-source group; implement maintenance/asset/utilities/calibration within WP-09 after tracing its approved route/department requirements. Complete HRM/PAY, FIN, WMS/OMS/LOG, quality, manufacturing, training and analytics gaps in their owning package order.
- No status laundering: keep the R3 source status not_started; record runtime candidate status separately from scenario acceptance. Update only when exact acceptance evidence exists.

## 7. Human-only boundaries

Do not activate statutory rules, execute actual payroll or banking/payment/GL transactions, modify live customer data destructively, or deploy to production without the relevant qualified professional/customer/operator approval. This does not block code, migrations, unit/feature/E2E tests, synthetic-data rehearsals, installer construction, security verification or non-production DR/staging preparation.

## 8. WP-02 method-level source trace — REG-001–REG-005

The detailed REG-001–REG-005 trace is recorded in `docs/audit/wp01-cap004-reg-source-method-trace-2026-11-30.md`. It identifies a usable legal-source register in documentation and a tenant-scoped `statutory_rule_versions` consumption table; the payroll path accepts only professionally approved, full-period rules with stored private source-document evidence and freezes the rule/calculation snapshot. However, no statutory-rule source-register CRUD, authority/applicability management, legal-change proposal/impact workflow, generalized statutory activation endpoint or legal-rule Angular workbench was found. The current API exposes payroll preparation/review and document capture/extraction, not legal instrument governance.

REG-001–REG-005 therefore remain `PARTIAL_SOURCE_CANDIDATES / NOT_VERIFIED`. The payroll calculator tests and immutable payroll-line checks are relevant consumer evidence, not acceptance of the five REG scenarios. WP-02 must build the source-authority/instrument/clause/applicability/obligation model, draft change proposal and qualified review, authorized activation, test vectors and immutable rule snapshots for finance, payroll, tax, customs, FX and inventory valuation. WP-15 supplies document/source capture infrastructure; domain owners retain statutory rule semantics and authorized approval.

## 9. WP-03 method-level source trace — PLT/ORG/IAM

The detailed PLT-001–005, ORG-001–005 and IAM-001–005 source trace is recorded in `docs/audit/wp01-cap004-wp03-enterprise-method-trace-2026-11-30.md`. It identifies implemented tenant provisioning, invitations/membership, legal entities/sites/nodes, organizational units/positions/manager/reporting relations, platform operator grants, entitlement controls, capability/scoped access and partial authentication/audit mechanisms, together with their exact controllers/services/tests and Angular workbenches.

The trace also identifies the principal gaps: subscription/billing/usage meter and trial lifecycle; tenant export/retention/legal hold/recovery; universal site/entity/record scope through every queue/export/integration; operating/fiscal calendars and full cost-centre/DC/store/intercompany model; MFA/SSO, password recovery and complete session/device lifecycle; cross-domain approval limits/DoA/delegation; and complete security-event/export audit.

All 15 PLT/ORG/IAM records remain `PARTIAL_SOURCE_CANDIDATES / NOT_VERIFIED`. The PR #39 component test receipts are supporting evidence only, not acceptance of each R3 AT scenario.

## 10. WP-04 method-level source trace — CRM/INI

The detailed CRM-001–005 and INI-001–005 source assessment is in `docs/audit/wp01-cap004-wp04-crm-initiative-method-trace-2026-11-30.md`. Initiative/market evidence, brand strategy, season/collection versions, range/assortment, demand/OTB and pricing have meaningful Laravel services, Angular workbenches and feature tests. However, the universal customer-neutral party lifecycle (buyer, retailer, reseller, consumer, agent and supplier roles), CRM history/contracts/claims, broad due diligence and bank-detail controls are incomplete. Store/POS sell-through, returns and customer feedback are not shown as a complete initiative trigger loop. CRM/INI remain PARTIAL_SOURCE_CANDIDATES / NOT_VERIFIED, and no scenario is accepted by generic component CI.

## 11. WP-05/WP-06 method-level source trace — PLM/CST/IEP

The detailed PLM-001–005, CST-001–005 and IEP-001–005 method-level trace is recorded in `docs/audit/wp01-cap004-wp05-wp06-method-trace-2026-11-30.md`. Product briefs/styles, measurement/pattern grading, sample rounds/fit observations and controlled BOM/tech-pack releases have concrete backend controllers, migrations and Angular service tests. IE also has operation standards, work centres, shifts, capacity slots, production plans and worker skill/assignment primitives. However, the full 3D design/fitting runtime, complete sample-room capacity/material lifecycle, authoritative costing/profitability engine, measured site time-study acceptance and explainable line-balance optimization are not implemented/proven. There is no dedicated PLM/IE backend feature test suite in the inspected test tree. BOM material resolution remains explicitly `UNVERIFIED_WP07` and substitution quality approval `PENDING_WP11`; they must not be bypassed to release a technical pack. All 15 PLM/CST/IEP requirement acceptance states remain NOT_VERIFIED.

## 12. WP-07/WP-08/WP-09 method-level source trace — PRC/MRP/MFG/QLT/MNT

The detailed PRC-001–005, MRP-001–005, MFG-001–005 and MNT-001–005 assessment is in `docs/audit/wp01-cap004-wp07-wp09-method-trace-2026-11-30.md`. Procurement has supplier, RFQ/quote, PO, quarantine GRN, inspection-linked material-lot creation, fabric-roll and trim-lot separation, and an idempotent inventory ledger. Manufacturing has versioned routes, department/operation steps, optional/condition/subcontract metadata, production orders linked to approved technical pack and route versions, predecessor/quality gates, confirmed competent skill assignment and event-ledger production quantities. Quality has defect catalogue, inspections, independent review, NC/CAPA and material/operation release gates.

Important uncovered behavior: route condition_expression is stored but not evaluated when a production order is instantiated; all route steps are copied. Optional steps can be manually skipped with reason, but this is not conditional route simulation. No trim issue/return service, bundle event command, material consumption handoff from route execution, subcontract custody/return chain, complete department-specific print/embroidery/wash/finish/pack workflow, AQL master, chemical/SDS/HSE/environment workflow, or procurement/MES/quality Angular workbench and backend E2E suite was found. The only confirmed no-runtime-source bounded context is MNT-001–MNT-005 (maintenance/assets/utilities/calibration).

All PRC/MRP/MFG/QLT/MNT candidate acceptance states remain `NOT_VERIFIED`. BOM material readiness remains `UNVERIFIED_WP07` and substitution quality approval remains `PENDING_WP11`; neither is to be bypassed.

## 13. WP-10–WP-16 method-level source trace — workforce through production release

The detailed WP-10–WP-16 implementation trace is in `docs/audit/wp01-cap004-wp10-wp16-method-trace-2026-11-30.md`. It confirms IE/workforce skills and planning primitives; quality inspection/independent review/CAPA; finished-goods receipt/quality release/customer order/credit/reservation/dispatch; double-entry journal approval/posting and immutable payroll evidence; private documents, extraction, connector registry, outbox, scan resolution and a limited approved agent draft capability allowlist; and an exact-tag release workflow.

The principal gaps include training/employee/time/leave/performance; AQL/SDS/HSE/environment; putaway/picking/stocktake/DC/branch/POS/returns/refunds; AP/AR/treasury/assets/budgets/close/reversal; payroll-to-GL/remittance/payslip and employee lifecycle; connector adapters/inbox/worker lease recovery/offline devices/KPI analytics/agent UI; and production images/installer/SBOM/signing/DR/staging/UAT/E2E release proof. All corresponding R3 acceptance states remain NOT_VERIFIED. The current release evidence manifest records AT-REL-001 as AUTO and AT-REL-002–012 as NOT_RUN.
