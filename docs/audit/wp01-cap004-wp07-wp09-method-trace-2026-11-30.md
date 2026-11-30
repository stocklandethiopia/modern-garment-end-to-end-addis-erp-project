# WP-01 CAP-004 method-level trace — WP-07 sourcing, WP-08 routes and WP-09 manufacturing

**Trace date:** 30 November 2026  
**Source baseline:** immutable WP-01 R3 archive SHA-256 44f69b36d6ed389633d4e305dacfa825fbdffb99d78cc903e3f050761811a6e7  
**Target source groups:** PRC-001–005, MRP-001–005, MFG-001–005 and MNT-001–005.  
**Disposition:** supplier/material, route, MES/WIP and quality primitives exist; full apparel procurement/departmental manufacturing acceptance remains NOT_VERIFIED. MNT has no dedicated runtime source candidates in the current source inventory.

## 1. PRC/MRP — sourcing, supplier governance, procurement and material planning

| R3 ID | Existing source support | Missing / unverified acceptance |
|---|---|---|
| PRC-001 | supplier_accounts distinguishes fabric mill, trim, packaging, chemical, subcontractor, carrier and service suppliers. Due diligence begins REVIEW_REQUIRED; quality begins UNASSESSED; approval requires actor/time. | Universal supplier/party master, contacts/addresses/beneficial owners, TIN/licence/bank evidence, factory/site capability, certifications, COI, sanctions, risk scoring, periodic review and supplier portal lifecycle are missing or unproven. |
| PRC-002 | Sourcing events support RFQ/RFP/framework review/subcontract quote; supplier quotes have lead days, amount/currency/status and are linked to supplier/event. | Complete RFQ/RFP line requirements, spec/tech-pack attachments, normalized quote comparison, clarifications, negotiation, framework agreements, award scoring and contract repository are not an end-to-end tested buyer workflow. |
| PRC-003 | PO header/lines support legal entity, supplier, sourcing event, material type, quantity/UOM, unit price, due date and approved state; PO submit/decision/send endpoints exist. | Complete multi-level DoA/approval-limit lifecycle, budget check, price variance, tax/withholding, payment terms, blanket contracts, amendments/cancellations/returns, service POs and AP handoff are not proven. |
| PRC-004 | Goods receipt lines are checked against PO lines; remaining quantity uses DecimalQuantity and excess receipt is blocked; receipt enters quarantine; reviewed passing incoming inspection is required before material-lot materialization. | Three-way PO/GRN/invoice matching, AP accrual/debit notes, discrepancy settlement, supplier returns/claims, partial rejection and finance posting are absent from inspected sourcing routes/services. |
| PRC-005 | Material lots preserve supplier lot/dye lot/origin/specification; fabric rolls preserve length/width/GSM/shade; trim lots are separate; inventory movement has idempotency, tenant composite FKs and append-only history. | MRP/net requirements, BOM/UOM conversion, lead-time/safety-stock/reorder rules, reservations, shortage simulation and planned PO suggestions are not full workflows; customs/landed cost/FX and chemical regulatory evidence are incomplete. |

**Exact source paths**
- backend/app/Http/Controllers/Sourcing/SourcingController.php (blob b499ca83e0c6ebee1e6a1a560f5ce3ff71d70aa6): supplier create/approve, PO create/submit/decision/send, goods receipt and inspected line materialization.
- backend/app/Services/Sourcing/SourcingService.php (blob 61a2839cd04d09d264f3933df12591117d988f50): createSupplier, approveSupplier, createPurchaseOrder, submitPurchaseOrder, decidePurchaseOrder, markPurchaseOrderSent, recordGoodsReceipt and materializeInspectedReceiptLine.
- backend/app/Services/Inventory/InventoryLedgerService.php (blob 2483751b42e3217047e13db1682aea9b16a36c50): postMovement locks material lot, rechecks idempotency, ensures a movement names at most one fabric roll or trim lot, validates location/movement semantics, blocks adjustments until stocktake approval exists, requires approved quality release before quarantine exit and checks balances with decimal integer units.
- Migration 2026_11_26_000015_create_sourcing_material_traceability.php (blob 9351f57504ef9e1d65462c4ca6973a8f080f13c4) creates supplier_accounts, sourcing_events, supplier_quotes, purchase_orders/lines, goods_receipts/lines, receipt_line_material_lots, material_lots, fabric_rolls, trim_lots and inventory_transactions. Tenant-composite FKs, quantity checks, material type and movement idempotency are defined. Fabric roll and trim lot identity are separate; one movement cannot silently post both.
- Routes in backend/routes/domain-api.php expose supplier creation/approval, PO lifecycle and receipt/materialization. No sourcing/procurement/warehouse frontend family was found.

The supplier/quote and receipt APIs are sourcing primitives, not a complete procure-to-pay/AP/customs workflow. Do not infer CRM supplier/customer party acceptance from supplier_accounts.

## 2. MRP and material planning dependency

The current sourcing schema supports PO demand, material lots, rolls, trim lots, locations and transaction balances, but no separate executable MRP/netting engine was located in the current tree. A complete MRP build must:
- explode the accepted, version-pinned style BOM (substitutions only after WP-11 quality approval);
- convert quantities by controlled UOM and material width/length/count rules;
- subtract available, quality-released stock, reservations, open PO/GRN and approved subcontract custody;
- apply effective-dated lead times, safety stocks, minimum/maximum, yield/wastage and planned demand by collection/order/site/period;
- produce shortage scenarios, proposed PO/requisition/reservation actions, exception reasons and source lineage.

Current BOM material resolution deliberately remains UNVERIFIED_WP07, so production technical release cannot claim a verified procurement/material handoff.

## 3. MFG-001 — versioned route/SOP framework

Migration 2026_11_26_000016_create_route_and_manufacturing_execution.php (blob 6d2109030b8f7b7d6e7ec94774c2c32e30deed7c) creates:
- process_route_versions: tenant/style/style revision/version, route code/reason, status, effective dates and submit/decision metadata.
- process_route_steps: ordered step, department (product engineering, cutting, printing, embroidery, sewing, washing, dyeing, special process, finishing, pressing, packing, quality, subcontract), operation/process type, optional flag, JSON condition expression, predecessor step, subcontract_allowed, quality_gate, standard minutes, required skill and work-instruction reference.
- Predecessor FK to an earlier step; SUBCONTRACT step requires explicit subcontract_allowed.

ManufacturingExecutionService supports route version create, append draft steps, submit and independent reasoned decision. It blocks replacing route history and requires contiguous step numbering.

**Material gap:** condition_expression is persisted and optional steps require an expression, but no route condition evaluator was found. Production-order creation copies all route steps into production operations; it does not evaluate conditions against style/revision, construction, material/finish, site capability, customer requirement or subcontract choice. A downstream optional step can be skipped only by a manual SKIP event with a reason while queued/ready. Manual skip is not conditional route evaluation, route simulation, route coverage or versioned SOP acknowledgement.

No complete SOP content/version/translation, role-based work-instruction acknowledgement, revision supersession, deviation authorization, route simulation or department-specific acceptance UI was found.

## 4. MFG-002–MFG-005 — manufacturing execution, WIP, material genealogy and production recovery

| R3 group | Existing implementation candidate | Missing / unverified acceptance |
|---|---|---|
| MFG-002 material receiving/cutting | PO receipt to quarantine, incoming inspection, material lot and fabric-roll genealogy; cutting_bundles refer to fabric roll, cut-plan/marker references, panel count, size breakdown and shade. | No dedicated cutting lay/spreading/relaxation/ply/marker yield/waste/recut/remnant/scrap service or frontend was found. Bundle event table exists, but no controller/service route to write scan/operation events was found. |
| MFG-003 trim and bundle/kit issue | Trim lots are separately recorded from fabric rolls. inventory_transactions allows fabric_roll_id or trim_lot_id, never both. Bundle events define scan/operation/defect/rework/transfer/hold/release types. | No separate BOM-based trim issue/return/consumption service, bundle-piece completeness/shortage reconciliation, or material-to-operation event integration was found. Existing production event service does not post material consumption from a route step. |
| MFG-004 special process and sewing/finishing | Route department enumeration covers printing, embroidery, sewing, washing, dyeing, special processing, finishing/pressing, packing and subcontract. Production operation events can record START/OUTPUT/DEFECT/DOWNTIME/BLOCK/UNBLOCK/COMPLETE/SKIP. | No specialist print/embroidery artwork placement/file revision, ink/thread/recipe, machine/load/wash recipe/chemical dosage, subcontract dispatch/custody/return/receipt, finishing spec or packing/carton genealogy workflow was found. Department codes alone do not implement these processes. |
| MFG-005 line execution and accepted production | Production order links exact style revision, approved tech-pack version and approved route version; operation queue, predecessors, quality-gate release, confirmed competent worker assignment, quantity and event idempotency are checked. | No dedicated shop-floor/line/shift/hourly Angular workbench, barcode/bundle scan service, material readiness dashboard, Andon response/escalation, downtime reason catalogue, bottleneck/WIP balance, line target-vs-actual and factory UAT are present in inspected source families. |

**Exact manufacturing source**
- backend/app/Http/Controllers/Manufacturing/ManufacturingController.php (blob 200d74acd411cb4625fb498cb49aa114825054e8): route/step/submit/decision, production-order create/release/start and operation event.
- backend/app/Services/Manufacturing/ManufacturingExecutionService.php (blob d76bddc943b0a73fc86a2f1478df679c97ece1be): versioned route; optional step requires condition expression; subcontract explicitly allowed; route author/submitter cannot approve own route; production order requires approved tech pack and route for same style revision; predecessor/quality gate blocks downstream start; start requires current competent skill record and confirmed assignment; good+defect cannot exceed plan; idempotent event key; optional queued operation can be skipped only with reason.
- Migration 000016 creates production_orders, production_order_operations, production_execution_events, cutting_bundles and bundle_operation_events with tenant composite constraints and forced RLS. Operation event ledger stores operator/workstation/device references. cutting_bundles refer to fabric_roll, not trim-lot genealogy.
- No frontend features under frontend/src/app/features/sourcing, manufacturing, mes, production, quality, warehouse or inventory were found in the delivery tree.
- No dedicated backend feature suite for sourcing or manufacturing/production execution was found. Only QualityInspectionReviewStateTest covers a related review-state issue, not a complete procurement/manufacturing acceptance suite.

## 5. QLT/CAPA — material and production quality gate

Migration 2026_11_26_000017_create_quality_capa_and_release_gates.php (blob af7c1b49458929bd626bda9d91daf20c95a4270e) creates:
- quality_defect_catalog by defect family (fabric, trim, cutting, print, embroidery, sewing, wash, finishing, packing, measurement, documentation, safety).
- quality_inspections with incoming material, first-piece, inline, end-line, final, packing, pre-shipment, customer-return and process-audit types; sample/accepted/rejected quantities, measurement JSON, defect count, inspector, review status and optional sampling-plan reference.
- quality_nonconformances with severity, affected quantity/reference, containment, disposition, root cause and resolution.
- quality_corrective_actions with action type, implementation evidence, due date and independently verified effectiveness.
- quality_release_decisions for material, pre-production, production operation, finished goods, shipment and customer returns.

QualityControlService ensures sampled units are accounted for; nonconformances are created for rejected units/defects; review is independent and final; inspector/reviewer cannot perform material/operation release; material release requires reviewed pass and no unresolved NC; ledger posts controlled QUALITY_RELEASE from quarantine to non-quarantine with idempotency; scrap requires resolved SCRAP NC; CAPA effectiveness has a separate verifier.

**Missing quality system depth:** sampling_plan_reference is only a string, not an approved AQL/sample-size/master sampling plan. Characteristics/defect acceptance rules, buyer/style critical-major-minor sampling, incoming supplier quality history, reinspection/rework sequence, customer compliance standards, chemical/SDS/expiry/chemical handling, HSE incidents/permits/near misses, environmental effluent/energy/emissions and site UAT are not implemented/proven as complete workflows. The defect catalogue alone does not implement AQL.

## 6. Test evidence and exact gaps

- backend/tests/Feature/QualityInspectionReviewStateTest.php is the only relevant domain feature test found. It covers CAPA plus nonconformance state transition, prohibition on reopening resolved NC, reviewer identity/timestamp pair, pending-review pass state and independent review before release eligibility.
- No sourcing, PO/GRN, material-lot genealogy, inventory concurrency, route, manufacturing, cutting/bundle, production-operation or MRP test suite found in the current backend test tree.
- No sourcing/manufacturing/quality/warehouse/production Angular feature family was found in the current frontend tree.
- Existing ERP component CI does not execute complete PRC/MRP/MFG/QLT business journeys or shop-floor UAT.

## 7. Confirmed no-runtime-source findings: MNT-001–MNT-005

The candidate source inventory has five explicit MNT-001–MNT-005 no-runtime-source rows. No dedicated maintenance/facilities implementation group was found in backend/app, database migrations, tests or Angular features:
- MNT-001: asset/equipment register and asset hierarchy.
- MNT-002: preventive/corrective maintenance plan, work order, technician and spare parts.
- MNT-003: line/machine breakdown, downtime and maintenance-to-production feedback.
- MNT-004: utility/energy/water/steam/compressed air/boiler and environmental meter/consumption records.
- MNT-005: measuring device calibration/certification, due-date block and HSE/facility/permit inspections.
These are discovery labels from the bounded-context source map; exact immutable R3 AT details remain controlling. This list does not replace the original R3 records.

## 8. Required implementation sequence

1. WP-07: finish supplier/contract/due diligence; RFQ/quote comparison and PO/DoA; complete GRN/incoming QC; material UOM/conversion and MRP; landed cost/FX/customs and three-way AP match; supplier returns/claims.
2. WP-08: build route condition-expression schema and deterministic interpreter; validate branch/optional/parallel/predecessor/cycle paths against approved product revision/material/site/quality/customer flags; versioned SOP/work instruction and acknowledgement; simulate route before release.
3. WP-09: separate fabric roll issue, trim/accessory issue and cut-bundle/kit; cutting lay/yield/recut/remnant; bundle scan service; route-specific print/embroidery/sewing/wash/dye/subcontract/finishing/packing commands; link accepted consumption and WIP to inventory ledger with idempotency and reversal.
4. WP-11: approved sampling/AQL plan and inspection characteristic catalogue; QC at all required gates; supplier/buyer compliance; chemical/SDS/expiry and HSE/environment workflows; rework/reinspection and effectiveness.
5. MNT: add assets/maintenance/work orders/downtime/utilities/calibration after exact R3 source requirements are traced; link maintenance availability to capacity and production planning.
6. Add tenant-isolated backend feature/transaction/concurrency/E2E suites and real departmental Angular workbenches. Execute synthetic factory UAT with role-by-role and exception-path evidence.

All PRC/MRP/MFG/QLT/MNT canonical R3 implementation statuses remain not_started; candidate acceptance states remain NOT_VERIFIED. A candidate table, API route or generic CI pass is not WP acceptance.
