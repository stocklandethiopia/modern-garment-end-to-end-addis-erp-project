# WP-01-002 — Requirement decomposition and ownership coverage review

**Review date:** 30 November 2026  
**Baseline:** `delivery/autonomous-wp-01-16` at `f008939d147a77947b13806d3b312613755cc8e6`  
**Purpose:** identify what the immutable R3 requirement records already specify, what the current WP-01 trace structure does not separately capture, and where R3 work-package allocation is not yet mirrored by a clear execution-plan task.  
**Disposition:** decomposition/ownership audit in progress; this document does not accept WP-01-002, alter canonical requirements, or claim implementation.

## 1. Evidence already present in the 128 R3 records

The canonical R3 records and the 32-column CAP-004 method-trace register preserve, per requirement:

- canonical requirement ID, work package and bounded context;
- requirement statement, primary roles and trigger;
- workflow, data entities and authorization/control requirements;
- named acceptance scenario, acceptance test and required evidence;
- legacy GAR disposition, rationale, follow-up and method-trace evidence;
- implementation status and acceptance status.

The source status remains `not_started` for all 128 requirements; the CAP-004 acceptance status remains `NOT_VERIFIED` for all 128. The source archive, 128 identifiers, 120 legacy GAR identifiers and the reviewed 231-edge CAP-002 disposition are unchanged.

## 2. WP-01-002 decomposition fields that still need explicit treatment

The existing R3 schema is meaningful, but several WP-01-002 dimensions are not separate structured fields in the current register:

| Required decomposition dimension | Current evidence | Remaining work |
|---|---|---|
| Domain / bounded context | `work_package` and `bounded_context` are explicit | Validate the owning domain against the approved domain map and task plan; record any mismatch without changing the source allocation. |
| Primary actor | `primary_roles` is explicit | Preserve these role names, but distinguish process participants from the accountable business/control owner. |
| Accountable authority / decision owner | Role list and `authorization_and_controls` provide partial context | Identify the accountable role for policy ownership, approval, rejection, delegation and escalation; do not infer that the first listed role is the approver. |
| Preconditions | Trigger, workflow and controls give partial context | Record required source records/revisions, approvals, eligibility, status, scope, timing and resource readiness before each transition. |
| Workflow / state changes | `workflow` and the named AT scenario provide a baseline | Decompose into explicit states, permitted transitions, guards, actor authority, persisted effects and failure outcomes. |
| Business data | `data_entities` is explicit | Add data ownership, key attributes, version/effective-date rules, source of truth, classification and retention expectations. |
| Outputs | `evidence_required` identifies evidence, but not all operational outputs | Identify business records, documents, decisions, calculations, events, reports, postings and outbound messages produced by each successful transition. |
| Exceptions | AT template includes negative, retry, concurrency and audit controls | Enumerate requirement-specific rejection, hold, partial fulfilment, expiry, cancellation, reversal, rework, timeout, duplicate and recovery outcomes where applicable. |
| Legal/security constraints | `authorization_and_controls` preserves named controls | Cross-link specific legal source, privacy classification, tenant/entity/site scope, SoD, safety and retention rules where applicable. |
| Downstream consumers | Not consistently represented as a distinct field | Identify consuming work packages, domain commands, ledgers, events, integrations and analytics; preserve authoritative ownership and avoid duplicate sources of truth. |
| Acceptance scenario | `acceptance_test_id`, `acceptance_test` and `evidence_required` are explicit | Refine generic negative/retry/concurrency language into requirement-specific executable examples and exact-SHA evidence. |

The next WP-01-002 pass should add a controlled decomposition artefact or equivalent structured fields with source references and review status. It must not rewrite the immutable R3 archive or imply that all 128 rows are implemented.

## 3. R3-only additions: explicit execution-task mappings

Two R3 requirements are recorded as canonical additions without a direct predecessor in the preserved legacy GAR matrix. Their execution ownership is now made explicit in both the R3 disposition register and the CAP-004 method-trace register:

| R3 requirement | Approved WP | Execution task | Mapping basis |
|---|---|---|---|
| PLT-002 | WP-03 | `PROD-WP03-001` | Tenant and enterprise lifecycle task explicitly covers plans, entitlements, trial/billing states and suspension/closure. |
| DWR-006 | WP-15 | `PROD-WP15-008` | ERP-owned agent control-plane task explicitly includes repository-agent policy; WP-16 release controls remain a dependency. |

These mappings link requirement ownership to existing task IDs. They do not claim the corresponding capabilities are implemented or accepted, and they do not authorize repository agents to merge or deploy.

The validator checks these two specific mappings and confirms that the referenced task IDs exist in the approved execution plan. Other blank `mapped_execution_task_id` values are not mass-filled: that field was carried from the CAP-002 unmatched/standalone disposition process and is not the universal R3-to-task mapping mechanism.

## 4. Package-allocation issues requiring an explicit decision

The following are crosswalk findings from the current execution plan and CAP-004 source traces. They require a deliberate WP-01 scope/ownership resolution; no requirement is silently reallocated here.

| R3 group | Canonical allocation | Current plan/source-trace observation | Required resolution |
|---|---|---|---|
| CRM-001–CRM-005 | WP-04 | WP-04 has initiative, insight, brand/collection, range, demand, OTB, pricing and dashboard tasks, but no clearly named CRM/party lifecycle task. The method trace reports no universal Party/PartyRole master or dedicated CRM UI. | Decide whether to add a bounded CRM task under WP-04 or expressly allocate party-master foundations to an existing owner with explicit interfaces and acceptance. Preserve WP-04 canonical requirement allocation unless formally approved otherwise. |
| CST-001–CST-005 | WP-06 | WP-06 tasks are centered on industrial engineering, methods, time study, capacity and workforce. Costing is referenced by WP-05-007 (technical pack/costing) and WP-13-006 (inventory/manufacturing cost), but no dedicated cost-estimating task is apparent under WP-06. | Separate product/quote costing, IE standard-cost inputs and statutory/ledger valuation ownership; define one authoritative costing owner and downstream consumers before mapping requirements to execution tasks. |
| MRP-001–MRP-005 | WP-07 | WP-07 contains sourcing, requisition/RFQ/PO, receipt and material-master tasks. It does not name a complete MRP planning/run/proposal lifecycle as a distinct task. | Decide the material-planning owner and its contract with WP-04 demand/forecast, WP-07 procurement, WP-09 production demand and WP-12 stock/reservations. |
| MNT-001–MNT-005 | WP-09 | All five records remain `NO_RUNTIME_SOURCE_FOUND`. WP-09 tasks focus on production execution; maintenance/continuous improvement appears in WP-10-005 and HSE/environmental controls in WP-11-006. | Define the maintenance/asset/utility/calibration domain owner, equipment and production-capacity interfaces, HSE controls, and explicit task coverage before implementation. Do not mistake the WP-10 or WP-11 related tasks for complete MNT acceptance. |

These are task-plan alignment gaps, not decisions to alter canonical R3 package assignments. Any change to the 126-task plan must retain existing task IDs and follow the governed change process; no task or requirement is deleted, collapsed or re-labelled as complete.

## 5. Acceptance and preservation controls

- All 128 canonical R3 IDs and their approved source text remain unchanged.
- All 120 legacy GAR IDs remain separate from the 128 R3 IDs.
- The 231 reviewed candidate edges remain 230 supported associations and one rejected false edge (`PER-001` → `GAR-OPS-007`); no exact equivalence or scope retirement is asserted.
- The existing standalone mapping remains: `PER-001` → `PROD-WP10-007` and `GAR-OPS-007` → `PROD-WP10-005`.
- The two R3-only additions are mapped to WP-03/WP-15 execution tasks as shown above.
- Canonical implementation states remain `not_started`; CAP-004 acceptance states remain `NOT_VERIFIED`.
- This audit and validator provide decomposition/traceability evidence only. They do not demonstrate business workflow implementation, UI completion, database acceptance, legal approval or package completion.

## 6. Next WP-01-002 actions

1. Build a source-linked decomposition matrix for all 128 records covering accountable owner/authority, preconditions, state transitions, business outputs, requirement-specific exceptions and downstream consumers.
2. Resolve the CRM, CST, MRP and MNT task-allocation gaps through explicit approved task-plan decisions before their owning implementation packages begin.
3. Extend method-level trace for the remaining domain-summary-only records without changing the current honest trace-depth labels until exact method/API/schema/UI/event/test/runbook inspection is complete.
4. Add requirement-specific acceptance cases and retain exact-SHA test and evidence references; no generic CI result substitutes for a named AT result.

**Current disposition:** WP-01-002 remains in progress; WP-01 package acceptance is not asserted.
