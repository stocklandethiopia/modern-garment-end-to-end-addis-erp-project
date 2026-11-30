# CAP-031 — WP-04 INI-004 conditional approval fulfillment

**Status:** IN PROGRESS — source candidate and regression tests implemented; exact-SHA verification pending.
**Intake:** [GitHub issue #51](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/issues/51).
**Branch:** work/wp04-cap031-ini001-conditional-fulfillment-2026-11-30.
**Canonical base:** delivery/autonomous-wp-01-16 at f008939d147a77947b13806d3b312613755cc8e6.
**Candidate head at evidence-file authoring:** 50146d1751f9882b77955b93f317f336b287f7b9; the PR head is authoritative for final verification.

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
| PostgreSQL migration and upgrade on exact PR SHA | PENDING |
| RLS, actor guards and runtime grants on exact PR SHA | PENDING |
| Backend/PHP formatting and feature tests | PENDING |
| Angular unit tests and production build | PENDING |
| Migration static checker | PENDING |
| WP-00 governance and WP-01 source checks | PENDING |
| PR review, merge and post-merge destination verification | PENDING |
| GitHub area release tag/prerelease | PENDING |

## 6. Scope boundary

CAP-031 is not the complete INI-004 stage-gated lifecycle and does not close WP-04. The rest of explore/concept/prototype/range-review/launch/hold/redesign/retire, CRM/party, market connectors, sell-through/returns feedback, explainable portfolio scoring, complete range/assortment journeys and initiative-to-sale E2E remain open. CAP-014 (forecast/OTB/pricing/source lineage) remains separate. Canonical R3 implementation and acceptance statuses remain unchanged until their own evidence is complete.

No live customer, finance, statutory, supplier, production or payment transaction is authorized by this CAP.