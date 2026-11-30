# WP-01 CAP-004 method-level trace — WP-10 through WP-16

**Trace date:** 30 November 2026  
**Source baseline:** immutable WP-01 R3 archive SHA-256 44f69b36d6ed389633d4e305dacfa825fbdffb99d78cc903e3f050761811a6e7  
**Target requirement groups:** WP-10 workforce/performance; WP-11 quality/HSE; WP-12 inventory/distribution/orders; WP-13 finance; WP-14 HR/payroll; WP-15 documents/integrations/agents; WP-16 build/deploy/release.  
**Disposition:** exact source primitives are identified below. The requirements remain NOT_VERIFIED because no full E2E/domain acceptance suite or factory/customer UAT has been produced for these workflows.

## 1. WP-10 — production planning, workforce skills, learning and improvement

**Existing candidate source**
- IE controller: backend/app/Http/Controllers/Planning/IndustrialEngineeringController.php (blob f52901a4b858fd0501a501f171086ba28d721f01).
- IE service: backend/app/Services/Planning/IndustrialEngineeringService.php (blob 0f78e6183ef275e1c4efce311f2446b1984448f4).
- Migration: backend/database/migrations/2026_11_26_000019_create_ie_capacity_and_workforce_controls.php (blob d048680b7eda32ef067e147b5ab6e3eaed4a7a4f).
- The schema includes operation_standard_versions, work_centres, work_shift_definitions, capacity_calendar_slots, production_plan_versions/lines, workforce_skill_records/assignments and incentive_policy_versions/calculation_drafts.

**Verified method candidates**
- createWorkCentre/createShift/createCapacitySlot/createStandardVersion/approveStandardVersion.
- createPlanVersion/addPlanLine/approvePlan.
- recordWorkerSkill/assignWorkerToOperation/confirmWorkerAssignment.
- ManufacturingExecutionService refuses to start an operation without a current competent skill and confirmed assignment.

**Important limitations**
- Skill evidence is keyed by worker_reference string, not a complete employee/HR master or training/certification lifecycle.
- No training catalogue, course enrollment, practical assessor workflow, competency pathway, expiring certificate reminder or training effectiveness UI/test suite was found.
- No complete performance goals, appraisals, coaching, succession, engagement, worker grievance/appeal or occupational health record lifecycle was found.
- Production plan lines store a planned quantity/minutes/work centre/capacity slot/time and a bottleneck flag. A feasible SAM/SMV-based line-balancing engine with changeover, learning curve, skill coverage, machine/attachment, maintenance, material and route precedence constraints is not demonstrated.
- Incentive policy/calculation draft tables exist, but no controller/service/API/UI or dedicated acceptance tests for incentive computation, independent review and payroll handoff were found. This remains a draft schema, not a working incentives module.
- No dedicated WP-10 backend feature test family or IE/skills/planning Angular feature family was found.

**Disposition:** PARTIAL_SOURCE_CANDIDATES / NOT_VERIFIED. Finish WP-10 by completing the HR-linked worker/skills/training lifecycle, measured IE standards and evidence, explainable line target/plan optimizer, daily/hourly production visual controls, attendance/downtime/Andon integration and incentive governance with worker grievance protections.

## 2. WP-11 — quality, compliance, CAPA and HSE

**Existing source**
- backend/app/Http/Controllers/Quality/QualityController.php (blob d32428d3a6153184acd50579afe0a6a5f91f9184): inspection create/result/review, NC disposition, CAPA create/implement/effectiveness verification, material and production-operation release.
- backend/app/Services/Quality/QualityControlService.php (blob 9aa35e0471197a61bebbab0fa4b53aad3fe430fd): createInspection, submitInspectionResult, reviewInspection, createCorrectiveAction, decideMaterialRelease, setNonconformanceDisposition, implementCorrectiveAction, verifyCorrectiveActionEffectiveness, decideOperationRelease.
- Migrations: 000017 quality/CAPA/release; 000038 reviewer-state repair.

**Implemented foundations**
- Defect families cover fabric, trim, cutting, print, embroidery, sewing, washing, finishing, packing, measurement, documentation and safety.
- Inspection types cover incoming material, first piece, inline, end-line, final, packing, pre-shipment, customer return and process audit.
- NC records carry severity, affected reference/quantity, containment, disposition, root cause and resolution.
- CAPA records require implementation evidence and an independent effectiveness verifier.
- Inspector/reviewer and inspector/release actors are separated; material release requires reviewed pass and no unresolved NC.
- Migration 000038 protects pending-review states and requires a reviewer/time pair before a passing result becomes accepted.

**Missing / not verified**
- sampling_plan_reference is a string rather than a governed AQL/sample-size/critical-major-minor characteristic master; no sample-size calculation or buyer/style characteristic rule engine was found.
- No full incoming supplier quality scorecard, reinspection/rework routing, defect cost, SPC, audit checklist or customer compliance workflow.
- No chemical inventory/SDS/expiry compatibility, wash/dye recipe hazardous-material control, HSE incident/near-miss/permit/PPE/training workflow, environment effluent/energy/emissions monitoring, emergency response or site acceptance.
- Only QualityInspectionReviewStateTest is a dedicated backend feature family. No quality inspector/line worker Angular workbench or complete AT-QLT E2E suite was found.

**Disposition:** PARTIAL_SOURCE_CANDIDATES / NOT_VERIFIED. Build approved AQL plans and characteristics, stage-specific inspection execution, rework/reinspection, quality analytics, supplier/buyer compliance, chemicals/SDS/HSE/environment and complete role-based UI/UAT.

## 3. WP-12 — inventory/WMS, distribution and order/channel commerce

**Existing source**
- backend/app/Services/Inventory/InventoryLedgerService.php (blob 2483751b42e3217047e13db1682aea9b16a36c50) supports append-only raw-material movement, lot balance, idempotency, roll/trim separation and quality-controlled quarantine exit.
- backend/app/Http/Controllers/Enterprise/InventoryLocationController.php and InventoryLocationService-like operations provide tenant admin creation/list of draft storage locations nested under eligible stock-holding operational nodes.
- backend/app/Http/Controllers/Distribution/FinishedGoodsController.php (blob e0690308129bd09bb60e888d6036923091e2dab8) exposes production receipt, final release, customer order, credit decision/exception, confirm, reservation and dispatch.
- backend/app/Services/Distribution/FinishedGoodsService.php (blob f5f75ae1995477cba868c14130e8ce6cce9e8309) implements finished receipt to quarantine, independent final inspection release, order/credit, reservation and shipment dispatch.
- Migrations 000018 (customer order/shipments), 000023 (finished goods/reservations), 000024 (location/append-only controls), 000026 (credit decision controls).

**Implemented foundations**
- Customer order channel codes include WHOLESALE, RETAIL, RESELLER, D2C, MARKETPLACE, EXPORT and INTERNAL_TRANSFER. Customer order confirmation requires independent credit review and separate exception approval.
- Finished output must come from a completed production order with reviewed passing final inspection and no open NC; it enters quarantine before final finished-goods release.
- Finished goods lots are tied to production order, exact style revision, final inspection, SKU/color/size. Reservations use available lots, SKU/color/size match and locked quantity checks; dispatch creates shipment/lines and posts an idempotent finished-goods dispatch ledger event.
- Shipment schema includes carrier/tracking references, destination snapshot, mode and state fields (PACKED/DISPATCHED/IN_TRANSIT/DELIVERED/exception), but only pack/dispatch mutation methods were found.

**Missing / not verified**
- No complete WMS workflows for ASN, putaway, directed bin allocation, replenishment, wave/batch pick, scan validation, pack station, carton/pallet hierarchy, cycle count/stocktake approval, inventory valuation, inter-warehouse transfer, custody/owner rules and branch/store stockroom execution.
- Inventory location UI/API is limited to draft location create/list; no complete activated storage hierarchy and putaway/pick/transfer operations.
- No complete POS checkout/till/cashier/session, D2C/e-commerce or marketplace integration, promotion application, returns/RMA/refund/credit-note/return-to-stock, customer exchange or loyalty lifecycle.
- FinishedGoodsService has no customer-return/refund handler despite CUSTOMER_RETURN being in the finished-goods transaction enum; no shipment delivery status/POD update service, carrier integration or export documentation workflow was found.
- No reservation cancellation/expiry endpoint was found in the inspected controller, despite terminal statuses in the schema.
- No WMS/retail/commerce Angular feature family and no dedicated distribution/WMS backend feature tests were found.

**Disposition:** PARTIAL_SOURCE_CANDIDATES / NOT_VERIFIED. Complete WMS operational commands, POS/commerce returns and refunds, DC/branch transfer/replenishment, shipment lifecycle/POD/export and full inventory reconciliation.

## 4. WP-13 — finance, accounting, AP/AR, treasury, tax and close

**Existing source**
- backend/app/Http/Controllers/Finance/FinanceControlController.php (blob 0584e1be6cc6abab2fcac7db449cc24c40f4eb92): journal create/submit/decide/post; payroll draft/line/submit/professional decision.
- backend/app/Services/Finance/FinanceControlService.php (blob f152e585fc6266b42f25469bd8e6b02f9fbb0b23): createJournalDraft, submitJournal, decideJournal, postApprovedJournal, createPayrollDraft, addPayrollDraftLine, submitPayrollForProfessionalReview, applyProfessionalPayrollDecision.
- Migration 000020 creates finance_periods, finance_accounts, finance_journals/lines, statutory_rule_versions, payroll_run_drafts/lines; 000025 adds finance_journal_postings and finance_journal_reversals.
- Database enforces journal balance, account/legal entity/period integrity, separate journal creation/approval/posting actors, unique posting per journal, and append-only postings/reversal linkage.

**Implemented foundations**
- Account master supports hierarchy, ASSET/LIABILITY/EQUITY/INCOME/EXPENSE/CONTROL, debit/credit normal balance, currency policy and approved activation.
- Period states DRAFT/OPEN/CLOSING/CLOSED/LOCKED.
- Journal lines store currency, debit/credit and base currency amounts, exchange rate reference, cost centre code and source reference. A database trigger requires at least two lines and balanced base-currency debit/credit totals before approval.
- Approved journals are posted once into a unique posting record; approved posting requires distinct actor and open period.

**Missing / not verified**
- No accounts payable subledger (invoice capture/3-way match/vendor bills/due dates/withholding/payment batch), AR/customer billing/collections/credit note/refund, cash/bank account, statement import/reconciliation, treasury/liquidity, bank payment instruction/API, fixed asset register/depreciation, budgets, recurring journals or financial statements.
- Journal types accept AP/AR/INVENTORY/COSTING/TAX_DRAFT labels but no full source subledgers for those capabilities were found.
- finance_journal_reversals exists, but no reversal controller/service/route was found in the inspected source. Period schema has states, but no complete period open/close checklist/approval/reconciliation/report route.
- No finance Angular workbench or finance-specific backend feature test suite was found. No real GL/AP/AR/bank/payment/tax posting was executed.
- No complete tax/VAT/withholding/FX/customs rule consumer across all transaction domains; payroll uses the isolated statutory-rule snapshot path only.

**Disposition:** PARTIAL_SOURCE_CANDIDATES / NOT_VERIFIED. Complete the subledgers, bank/treasury, assets, budgets, costing/valuation, legal/tax adapters, period close, reversal commands and finance UI/integration/acceptance.

## 5. WP-14 — HR, payroll, benefits, compensation and Ethiopia localization

**Existing source**
- backend/app/Services/Payroll/EthiopiaPayrollCalculator.php (blob a985d00407320c641dcd7f29681e70c95c178819): candidate and approved-rule calculation, source evidence, tax bands, pension treatment, rounding, component/legal evidence and frozen source record snapshot.
- FinanceControlService stores payroll draft, approved rule snapshot, payroll lines with earning/deduction components, gross/net amounts, calculation evidence and SHA-256 hash; it performs control totals and separate professional approval. Migrations 000020 and 000039–000041 require stored legal source document, hashed validated line evidence and immutable payroll lines after draft.
- Tests: backend/tests/Unit/EthiopiaPayrollCalculatorTest.php and backend/tests/Feature/PayrollRunLineIntegrityTest.php. The unit tests cover pension/tax candidate values, worker classification, exemptions, tax bands/rounding, evidence, approved periods and rule snapshot reproduction. Feature test covers draft-only insert and immutable line update/delete.

**Implemented foundations**
- Payroll calculator distinguishes candidate calculations from approved calculations; approved computation requires source-backed professionally approved rules, exact period coverage and independent tax-base opinion.
- Payroll draft freezes statutory rule set; line captures input/calculation snapshot, legal document evidence and source_snapshot_sha256; duplicate worker_reference per run rejected; control totals recompute evidence hash.
- Payroll lines immutable in PostgreSQL; only drafts can receive new lines; separate professional reviewer required.

**Missing / not verified**
- No HR employee master/employment contract, recruitment/onboarding/employee lifecycle, personnel files, position-holder linkage, probation/disciplinary/termination/settlement workflow was found.
- No time & attendance, clock/scan attendance, roster/shift calendar, absence/leave, overtime, holiday, night shift, piece-rate, allowance/benefit/loan/advance or final settlement submodules were found.
- Payroll worker_reference is a string, not a complete FK-linked employee and time-input source. No statutory payroll payment/remittance file, payslip distribution, payroll-to-GL liabilities, pension/PAYE filing or reconciliation workflow exists.
- Incentive calculation draft schema is in migration 000019 but has no dedicated controller/service/UI/test; no full HR/payroll Angular feature family exists.
- No dedicated HRM feature tests or full employment-to-payroll E2E acceptance exist. No real payroll was executed; statutory activation and tax base remain false/legal-held.

**Disposition:** PARTIAL_SOURCE_CANDIDATES / NOT_VERIFIED. Build employee and time/leave lifecycle, approved compensation/benefit/loan, payroll input reconciliation, professional review, payroll posting/remittance and worker-facing UI. Preserve legal activation hold.

## 6. WP-15 — documents, integrations, devices, analytics and governed agents

**Existing source**
- DocumentIntegrationService (blob b0cab5932c76867714049dbbc4b6261cee7de6f0): private document storage, upload/register, checksum verification, extraction start/result/review, domain event enqueue, scan event record.
- IntegrationOutboxService (blob c793c5b400eec9885cbb455a447e7d14f524d99f): claimBatch with FOR UPDATE SKIP LOCKED, markDelivered, markFailed with exponential backoff and DEAD_LETTER.
- DeviceScanResolutionService (blob 678041329a4884f22bc7a2abc45dd1f3a9cc80e5): tenant-scoped identifier lookup for fabric roll, trim lot, cutting bundle, finished goods lot, customer order and shipment; result RESOLVED/AMBIGUOUS/REJECTED, no business transaction is performed by lookup.
- AgentGovernanceService (blob 80ce29a2b5c9c535e121af2cccd9d88c06b6f58d): start/finalize run hashes and trace; proposals; separate human approval; A4 refused; execute only enumerated draft capabilities (purchase-order draft, customer-order draft, inspection draft).
- Migration 000021: document_assets, document_extraction_runs, integration_endpoint_registry, integration_outbox_events, agent_run_audits/proposals/approval_decisions/action_events and device_scan_events, forced RLS, source/manifest hashes and scope.

**Missing / not verified**
- Integration endpoint registry is metadata/approval. No provider-specific connector adapter, credential-vault integration, inbound webhook receiver, signature verification, replay window, inbox/consumer dedupe, credential rotation or operational connector health dashboard was found.
- Outbox has claim, mark delivered and mark failed with backoff, but no worker executable/scheduler, lease expiry/reclaim/fencing, tenant-safe replay UX or alert/dead-letter management route was found. locked_at exists but no expiry/lease-claim recovery path was located.
- No document malware scanning/quarantine/preview, object lifecycle/retention/legal hold, durable parser worker or end-to-end domain import approval UI was found.
- Device scans are raw identifiers and a single resolution lookup. No registered device identity, signed envelope, credential, device/site/workcentre binding, sequence/clock drift validation, offline queue, conflict merge or scan-to-domain-command workflow exists.
- Agent governance is a safety primitive, not a running operational agent platform: no UI, dynamic capability registry, provider invocation runtime, role-specific task assistant, broad business-domain allowlist, agent evaluator/effectiveness measurement or tool retry/rollback UX. Execute allowlist currently contains only three draft capabilities.
- No semantic analytics data model/control-tower/KPI denominator lineage/forecasting UI or analytics tests were found.
- No integrations/documents/agents Angular feature family was found. Document/agent current tests cover storage/configuration and database security, not full connector/device/agent workflows.

**Disposition:** PARTIAL_SOURCE_CANDIDATES / NOT_VERIFIED. Build provider adapters, secure endpoints/webhook inbox, outbox workers with lease/fencing/replay, document security and retention lifecycle, signed device/offline commands, governed capability registry and role-specific agent/analytics UX plus failure/recovery acceptance tests.

## 7. WP-16 — quality system, master installer, deployment and release qualification

**Existing source**
- .github/workflows/ci.yml: Laravel/PHP8.5/PostgreSQL18/Redis8.2 and Angular22 test/audit/build; .github/workflows/wp01-16-completion-verification.yml: WP00 governance, WP01 R3/CAP002, Laravel migration/RLS, Angular and candidate assembly.
- .github/workflows/release.yml (blob c87b930d4a91f47fb9c6d9c395b56852b862a833) triggers on version tag; reruns exact-tag ERP CI/WP verification; requires tag merged into main and delivery; validates all AT-REL-001–012; downloads candidate, schema and WP01 source bundles; assembles checksums and GitHub Release.
- scripts/verify-release-evidence.mjs (blob 4c505d8e54fe8be0524207608e060d8e3d27142b) enforces evidence references, 64-character SHA, commit ancestry, exact tag and human approval gates.
- docs/release/release-evidence-manifest.json (blob 88e3c7214a4311196ac5f10a45da4e3e99d0a1a9) currently has AT-REL-001 AUTO (workflow itself), while AT-REL-002–012 are NOT_RUN.
- Root docker-compose.yml contains PostgreSQL18 and Redis8.2 development dependencies; no API/frontend/worker/production image services. No Dockerfiles or completed .devcontainer were found in the delivery tree.
- docs/engineering/development-deployment.md describes required multi-stage, non-root images, API/frontend/worker/scheduler/Python topology, staging and release, but is design, not implementation.

**Release gates still NOT_RUN**
- AT-REL-002: E2E-001–008 and Miret journeys.
- AT-REL-003: adversarial tenant isolation/RLS.
- AT-REL-004: finance/stock/payroll concurrency/idempotency.
- AT-REL-005: legal/statutory holds and no unapproved activation (human approval).
- AT-REL-006: full secret/SAST/container/penetration security review.
- AT-REL-007: measured concurrency/load/soak against approved SLO.
- AT-REL-008: verified encrypted backup restore and asset-link integrity.
- AT-REL-009: migration forward recovery/restore rehearsal.
- AT-REL-010: staging deployment, smoke tests and monitoring.
- AT-REL-011: customer/legal/privacy configuration and accountable approvals.
- AT-REL-012: rollback/forward-recovery and incident procedure rehearsal.
AT-REL-001 is supplied automatically by the release workflow, but it is not sufficient to release alone.

**Disposition:** component CI/release-automation foundations exist; master installer, production Docker images, SBOM/provenance/signing, DR, staging/UAT and release gate evidence are not complete. No GitHub Release exists.

## 8. Global frontend/test and package-acceptance finding

The delivery tree has Angular feature families for auth, enterprise, platform, merchandising and product development. No Angular end-user feature family was found for workforce/HR/payroll, manufacturing/MES, quality/HSE, warehouse/WMS, retail/POS/commerce, finance, documents/connectors/agent operations or release administration.

The backend test tree has 154 tests/1,838 assertions at the exact PR #39 candidate SHA but these are concentrated in platform, tenant/RLS, initiative/merchandising, document storage, payroll calculator/line integrity, quality review state and utility tests. No dedicated feature suites were found for procurement, MRP, manufacturing, workforce/HR, distribution/WMS/commerce, finance subledgers, connector workers, device offline processing or the release AT-REL-002–012 journeys. Generic CI green is not package acceptance.

## 9. Human-only boundaries

Actual statutory activation, payroll execution/remittance, GL/bank/payment posting, production migration/deployment, destructive live-data operations and customer/legal/privacy sign-off remain subject to qualified professional/customer/operator approval. This does not block implementation, schema, automated test, synthetic-data E2E, container/installer build, non-production staging or isolated DR rehearsals.
