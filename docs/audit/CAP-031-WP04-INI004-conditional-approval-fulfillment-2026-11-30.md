# CAP-031 — WP-04 INI-004 conditional approval fulfillment

**Status:** VERIFIED FOR INTEGRATION — exact-head automated checks passed; merge and post-merge destination verification pending.
**Intake:** [GitHub issue #51](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/issues/51).
**Branch:** work/wp04-cap031-ini001-conditional-fulfillment-2026-11-30.
**Canonical base:** delivery/autonomous-wp-01-16 at f008939d147a77947b13806d3b312613755cc8e6.
**Verified candidate SHA:** `8c89a607204403b1f34d44540b84025b53a2d9f9`.

## 1. Source finding

The baseline InitiativeController::decide accepted APPROVE_CONDITIONAL, free-text actions and a review date, then set the initiative to CONDITIONALLY_APPROVED. The persisted record did not provide a condition-by-condition evidence lifecycle, owner submission, independent verification/return or a route to final approval after all conditions were met. The UI showed the state but not a fulfillment workflow.

Source scope: WP-04 product spec §4.1, R3 INI-004 and AT-INI-004. This CAP addresses the conditional-approval part of that lifecycle only.

## 2. Corrective implementation

- Conditional decision validation requires a review date and 1–20 non-empty actionable conditions.
- Migration 000044 introduces tenant-scoped initiative_conditions and initiative_condition_events, tied to the immutable decision and initiative version.
- Each approved action becomes a condition. Its text, owner, original approver and due date are immutable.
- The owner submits an evidence reference, explanatory summary and submission reason.
- An active tenant OWNER/ADMIN who differs from the creator and original conditional approver can verify or return evidence with a reason.
- Returned conditions can be resubmitted. Identical actor/payload retries are idempotent.
- All conditions must be VERIFIED before a final CONDITIONS_FULFILLED_APPROVED decision and initiative APPROVED state can be committed.
- Condition history remains visible after final approval.
- A transactional outbox event INITIATIVE_CONDITIONS_FULFILLED is written after the full condition set is verified.

## 3. Database and security controls

- Tenant-leading foreign keys and forced PostgreSQL RLS on condition and event tables.
- Restricted runtime grants: explicit read/insert, column-limited condition updates and no runtime delete; event history is append-only.
- Database functions verify the conditional decision, latest decision, initiative owner/version, action text/number, complete condition count, authenticated actor GUC, active membership role, independent reviewer separation and event/state consistency.
- A conditional initiative cannot be reopened or advanced to APPROVED unless every condition is VERIFIED and the final decision exists.
- The final decision insert is bound to the authenticated active independent tenant approver.
- Migration rollback refuses to delete persisted condition history.

## 4. Automated coverage added

- Required actions/date and rejection without partial writes.
- Owner evidence submission and independent approver verification.
- Rejection of creator/original-approver self-verification.
- Multi-condition final approval only after every condition is verified.
- Idempotent final verification and one final decision/outbox event.
- Return and resubmission.
- Cross-tenant denial.
- Forced RLS, least-privilege grants and append-only history.
- Direct database bypass attempts for conditional status assignment and original-approver verification.
- Angular service tests for the evidence and decision APIs and an owner/reviewer workbench.

## 5. Exact acceptance checklist

| Evidence | Status at this update |
|---|---|
| Source, migration and UI committed on dedicated branch | IMPLEMENTED — candidate |
| PostgreSQL migration and upgrade on exact PR SHA | PASS — 12 ordered migrations from 000032 through 000044; no migrate:fresh on upgrade target |
| RLS, actor guards, runtime grants and PostgreSQL schema catalogue on exact PR SHA | PASS — 140 tables; 2,029 columns; 2,728 constraints; 539 indexes; 486 FKs; 136 forced-RLS tables |
| Backend/PHP formatting and feature tests | PASS — 168 tests / 1,965 assertions on Laravel 13 / PHP 8.5 / PostgreSQL 18 |
| Angular unit tests and production build | PASS — Angular 22 / Node 26 exact head |
| Migration static checker | PASS — workflow #46500318473 |
| WP-00 governance and WP-01 source checks | PASS — combined run #46500318458 |
| PR #53 merge and post-merge destination verification | PENDING |
| GitHub area release tag/prerelease | NOT CREATED — this session’s GitHub connection does not expose a release/tag creation action |

## 6. Scope boundary

CAP-031 is not the complete INI-004 stage-gated lifecycle and does not close WP-04. The rest of explore/concept/prototype/range-review/launch/hold/redesign/retire, CRM/party, market connectors, sell-through/returns feedback, explainable portfolio scoring, complete range/assortment journeys and initiative-to-sale E2E remain open. CAP-014 (forecast/OTB/pricing/source lineage) remains separate. Canonical R3 implementation and acceptance statuses remain unchanged until their own evidence is complete.

No live customer, finance, statutory, supplier, production or payment transaction is authorized by this CAP.

## 7. Exact-head verification receipts

- PR #53 head `8c89a607204403b1f34d44540b84025b53a2d9f9`; base `delivery/autonomous-wp-01-16` at `f008939d147a77947b13806d3b312613755cc8e6`.
- [Combined ERP candidate workflow #46500318458](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46500318458) — PASS; 168 backend tests / 1,965 assertions; Angular production build/unit tests; WP-00 and WP-01; combined candidate assembly.
- [Tenant-security workflow #46500318442](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46500318442) — PASS; 168 tests / 1,965 assertions and forced-RLS checks.
- [Migration-static workflow #46500318473](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46500318473) — PASS.
- Upgrade rehearsal: 12 ordered migrations from 000032 through 000044, no `migrate:fresh` on the upgrade target.
- PostgreSQL catalogue: 140 tables, 2,029 columns, 2,728 constraints, 539 indexes, 486 FKs and 136 forced-RLS tables.
- Combined artifact `15418870853`: SHA-256 `460fcc79830847e23043e2d57b56968b9dec3e4aef17c98993b073fc1deeb419`.
- Schema catalogue artifact `15418975323`: SHA-256 `931945dcff3f9758fd8b6f0f2fe62c9f1ea277880b31a70948486c4cb1064c9c`.

**Current promotion boundary:** PR #53 remains open/draft in this evidence snapshot. The sub-workflow is verified for integration; CAP-031 is not closed until merge and post-merge destination verification. WP-04 remains IN PROGRESS, and the complete INI-004 lifecycle is not claimed.
