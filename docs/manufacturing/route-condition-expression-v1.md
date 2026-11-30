# Manufacturing Route Condition Expression — Version 1

**Owner:** WP-08 route/SOP domain  
**Runtime:** Laravel manufacturing execution service  
**Source of truth:** PostgreSQL approved route version, approved technical pack and BOM, persisted style revision and active business site.  
**Status:** first executable evaluator increment; complete WP-08 acceptance remains open.

## 1. Purpose and safety

Route conditions select which approved process steps apply to one production order. The evaluator is deterministic and runs on the server when an order is created. It does not accept context from the HTTP caller, an operational agent or a device.

The evaluator uses only an allow-listed field map. No SQL, PHP, shell, arbitrary expression, reflection, dynamic property access or user-defined function is permitted. Unsupported language versions, fields, operators, types and missing/null context fail closed.

A false condition has two outcomes:
- An **optional** step is inserted with status `SKIPPED`, decision `NOT_APPLICABLE`, an immutable evidence snapshot and an append-only `CONDITION_NOT_MET` SKIP event.
- A **mandatory** step blocks the entire order transaction. No partial production order is created.

A missing flag is not interpreted as false. A human may manually skip only an applicable optional step that remains queued/ready, with a reason. A step already evaluated as not applicable cannot be started or manually re-decided.

## 2. Expression grammar

The expression is a JSON object with exact keys `version`, `all` and/or `any`.

```json
{
  "version": 1,
  "all": [
    {
      "field": "style_revision.material_direction.requires_wash",
      "operator": "equals",
      "value": true
    },
    {
      "field": "site.site_type",
      "operator": "equals",
      "value": "FACTORY"
    }
  ],
  "any": [
    {
      "field": "bom.component_types",
      "operator": "contains",
      "value": "FABRIC"
    },
    {
      "field": "style.category_code",
      "operator": "in",
      "value": ["OUTERWEAR", "ACTIVEWEAR"]
    }
  ]
}
```

Semantics:
- Every clause in `all` must pass.
- If `any` is present, at least one clause in `any` must pass.
- At least one non-empty group is required.
- At most 20 clauses are allowed.
- Expression language version must be integer `1`.
- Each clause contains exactly `field`, `operator` and `value`.

## 3. Supported field paths and types

| Field | Type | Source |
|---|---|---|
| `style.category_code` | string | Persisted style master |
| `style_revision.silhouette` | string | Approved style revision |
| `style_revision.construction_intent` | string | Approved style revision |
| `style_revision.material_direction.requires_wash` | boolean | Approved style revision material direction |
| `style_revision.material_direction.requires_dye` | boolean | Approved style revision material direction |
| `style_revision.material_direction.requires_print` | boolean | Approved style revision material direction |
| `style_revision.material_direction.requires_embroidery` | boolean | Approved style revision material direction |
| `style_revision.material_direction.requires_special_process` | boolean | Approved style revision material direction |
| `style_revision.material_direction.requires_subcontract` | boolean | Approved style revision material direction |
| `style_revision.material_direction.requires_metal_detection` | boolean | Approved style revision material direction |
| `style_revision.material_direction.requires_needle_detection` | boolean | Approved style revision material direction |
| `style_revision.material_direction.fabric_type` | string | Approved style revision material direction |
| `style_revision.material_direction.finish_type` | string | Approved style revision material direction |
| `style_revision.material_direction.wash_type` | string | Approved style revision material direction |
| `style_revision.material_direction.dye_type` | string | Approved style revision material direction |
| `style_revision.material_direction.print_method` | string | Approved style revision material direction |
| `style_revision.material_direction.embroidery_method` | string | Approved style revision material direction |
| `bom.component_types` | string array | Component types in the approved BOM pinned to the tech pack |
| `site.id` | string | Active business site |
| `site.site_type` | string | Active business site |
| `site.legal_entity_id` | string | Site/legal-entity relationship |
| `site.country_code` | string | Active business site |
| `site.region` | string | Active business site |
| `site.city` | string | Active business site |

Only these exact paths are valid. Missing, null or wrongly typed values raise a validation error. The first version does not claim to evaluate site equipment/process capability, machine/attachment capability, calibrated operator coverage, customer-specific routing or approved chemical recipe availability; those require owning WP-07/WP-10/WP-11 masters and will be added only when persisted source-of-truth data exists.

## 4. Operators

| Operator | Supported field types | Meaning |
|---|---|---|
| `equals` | string, boolean | Strict typed equality |
| `not_equals` | string, boolean | Strict typed inequality |
| `in` | string | Actual string must exactly match one string in a non-empty list (maximum 20 values) |
| `contains` | string, string array | Exact array membership or case-sensitive substring of a string |

There is no coercion between `true`, `"true"`, `1` or `"1"`. Unknown operators are rejected.

## 5. Effective date and persisted context

At production-order creation:
1. The requested tech-pack ID must resolve inside the authenticated tenant and be APPROVED or RELEASED.
2. The exact BOM ID pinned to the pack must be APPROVED and reference the same tenant/style/style revision.
3. The approved route must reference the same style/revision. Its effective-from/to window must include the planned production start date (or Africa/Addis_Ababa current date when no start date is supplied).
4. The site must be ACTIVE and belong to the production order's selected legal entity.
5. Style category, revision silhouette/construction/material-direction, BOM component types and site fields are loaded from PostgreSQL. No route context is accepted from the request.
6. Each route step is validated and evaluated before the production order row is inserted. A mandatory false condition aborts the transaction.
7. Each operation records `UNCONDITIONAL`, `APPLICABLE` or `NOT_APPLICABLE`, the evaluated evidence snapshot, evaluation timestamp and SHA-256. The snapshot is immutable. Legacy operations are marked `LEGACY_UNEVALUATED` without invented historical evidence.

## 6. Audit, idempotency and downstream execution

- Not-applicable optional operations begin `SKIPPED` and receive a deterministic event key derived from production order and operation IDs. Their reason code is `CONDITION_NOT_MET`; the event references the evidence SHA-256.
- Predecessor checks can proceed through a genuinely skipped predecessor, while existing quality-gate release and competent-worker assignment checks continue to apply before a downstream operation starts.
- Manual SKIP is available only for an optional operation evaluated APPLICABLE; reason is mandatory.
- The migration prevents post-creation update of condition decision/evidence/timestamp. Existing rows are explicitly `LEGACY_UNEVALUATED` and cannot be silently relabeled.
- Production release rejects orders containing legacy unevaluated operations and orders with no applicable operations.

## 7. Known next WP-08 increments

This first evaluator is not complete conditional/parallel/outsourced/rework routing. Further implementation and acceptance still require:
- multi-predecessor AND/OR route graph and parallel joins;
- deterministic route simulator with graph-cycle and unreachable-node validation;
- approved site process/equipment capability and operation/attachment compatibility;
- effective-dated route supersession and route-level applicability;
- versioned SOP/work-instruction content, acknowledgement, deviation approval and rework subgraphs;
- backend PostgreSQL integration tests for tenant isolation, route approval separation, context spoofing, order rollback, quality gates, idempotency and concurrency;
- Angular route authoring/simulation/review/execution workbench and departmental E2E/UAT.

The evaluator is a first bounded implementation; MFG-001 and WP-08 remain unaccepted until all R3 acceptance scenarios pass.
