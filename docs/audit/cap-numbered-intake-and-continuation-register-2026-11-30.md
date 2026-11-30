# CAP-numbered intake and continuation register — 30 November 2026

**Repository:** `stocklandethiopia/modern-garment-end-to-end-addis-erp-project`  
**Canonical integration branch at CAP-032 start:** `delivery/autonomous-wp-01-16`  
**Exact delivery baseline:** `f008939d147a77947b13806d3b312613755cc8e6`  
**Fixed order:** WP-00 → WP-16; existing task IDs, R3/GAR namespaces and human approval boundaries remain unchanged.

## Execution rules

- One bounded CAP/work-package slice per dedicated `work/wpNN-capNNN-*` branch from the current delivery head.
- Each CAP changes only its approved scope; preserve existing PROD-WP task identifiers and map requirement IDs to those tasks only where the task description actually covers the requirement.
- Implement the complete bounded behavior, migrations/RLS, API, Angular workflow, worker/event path where relevant, tests, OpenAPI/source maps, code map and operator evidence.
- Run exact-head ERP CI, migration static integrity, and combined WP verification. Resolve failures, rerun on the final branch SHA and record the destination merge SHA plus post-merge checks.
- Merge in fixed WP order. A green isolated CAP in a later WP stays a verified candidate until its predecessor sequence permits integration.
- If a slice is parked, record the precise CAP, reason, current SHA, evidence, remaining task and next action. Continue independent safe work.
- Parallel AI agents use separate CAP IDs and dedicated branches with bounded file scope and acceptance tests; never co-edit the active branch.

## CAP-031 — WP-12/WP-15 order and agent audit integrity

**Status:** implementation and exact-head checks complete; merge/integration held for fixed sequence.  
**PR:** [#48](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/pull/48)  
**Branch:** `work/cap004-agent-run-order-atomicity-2026-11-30`  
**Exact candidate SHA:** `272896f7eeb2cf7f5fb5d9e3fbae45736748b476`

Implemented:
- Customer order header plus all lines now persist inside one transaction.
- Agent run finalization is bound to the authenticated initiating actor.
- Identical retry is idempotent; a retry changing status/output hash/usage/tool trace is rejected.
- PostgreSQL regression tests cover partial-order rollback, actor attribution, identical retry and conflicting retry.

Exact checks: ERP CI [#46488209032](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46488209032), combined WP verification [#46488208922](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46488208922), migration static integrity [#46488208942](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46488208942) — all PASS. Backend: 166 tests / 1,859 assertions. Angular: 42 tests / 13 files. Candidate schema: 138 tables, 2,000 columns, 2,682 constraints, 528 indexes, 475 FK relationships, 134 forced-RLS tables.

**Integration disposition:** stays draft/unmerged because WP-12/WP-15 are later than unresolved predecessor packages WP-01–WP-11. Not full WP-12/15 acceptance; not production release.

## CAP-032 — WP-04 versioned initiative revision and independent reopening

**Status:** active candidate; exact-head verification is running on the corrected PHP-style commit.  
**PR:** [#52](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/pull/52)  
**Branch:** `work/wp04-cap032-initiative-market-evidence-2026-11-30`  
**Base:** `f008939d147a77947b13806d3b312613755cc8e6`  
**Initial implementation commit:** `c5522c6f71d1e14592a8d7d32546a8d54ff5a2e2`  
**Style correction commit:** `68a556b8cbdec9c7163fc29246d15d7d812aa19a`  
**Migration verifier correction commits:** `fb7fedddba5143757ed163856bf77dab4e14010e`, `cbd443f49286001d0f279f9f4e957db9ce374a91`  
**Latest code correction:** `22d1364f351aa9be85b61b769744bfee17b411b6`

Scope owner: existing `PROD-WP04-001`, R3 `INI-004` revision/reopen sub-scenario.

Candidate behavior:
- Version-checked draft revision appends a new immutable snapshot and audit event.
- Revision is frozen after screening; stale expected versions return 409.
- PARKED/REJECTED reopening requires the latest state-matching decision and an actor distinct from the decision maker; it appends a new version and REOPEN decision before returning to DRAFT.
- Database trigger/grants protect version sequencing/snapshot matching; Angular UI, OpenAPI and regression tests are included.

The first exact-head run on `c5522c6...` passed migration static integrity, Angular tests/build, WP-00 and WP-01 checks, but Pint caught two formatting issues and stopped backend tests. Both were corrected at `68a556...`. The PostgreSQL 18 upgrade verifier was then updated to include migration 000044, expect 12 ordered migrations and assert 000044 as the final migration. The exact-head run at `0f5da52...` passed the upgrade rehearsal and Angular/WP-00/WP-01 checks, but failed two backend reopen tests because `reopen()` requested `FOR UPDATE` on append-only `initiative_decisions`; `app_runtime` correctly lacks UPDATE privilege. Corrective commit `22d1364...` removes that child-table lock (the parent initiative row is locked by both decision writers and reopen) and adds a privilege-boundary regression test. No migration privilege was widened. Fresh PR checks must run on this latest SHA before this CAP can be considered verified. INI-004 acceptance remains NOT_VERIFIED for all later prototype, range review, launch, hold, redesign and retirement phases. WP-04 remains in progress and no PROD-WP04 task is marked complete by this partial CAP.

## CAP-033 — R3 CRM party-master ownership crosswalk

**Status:** parked mapping question; independent of CAP-032 implementation.  
**Affected R3:** CRM-001–CRM-005, all NOT_VERIFIED and task-unmapped.

Reason: R3 CRM rows span customer-neutral legal/party masters, buyer and partner records, supplier onboarding/due diligence, RFQ/quotation, commercial terms, and restricted contract/bank/compliance history. WP-04 explicitly excludes generic CRM and its existing tasks do not own universal party master, supplier due diligence or customer order ownership.

Next action: map each CRM row to existing PROD-WP-03 enterprise party/legal identity, PROD-WP-04 buyer evidence/account terms, PROD-WP-07 supplier onboarding and PROD-WP-12 customer/commerce task/acceptance paths; reconcile overlap without duplicating a party master or creating new task IDs. Until then retain blank `mapped_execution_task_id` and NOT_VERIFIED acceptance. A parallel contributor may work CAP-033 on a separate branch, not the CAP-032 branch.

## Next WP-04 slices after CAP-034

Continue with `PROD-WP04-002` market/consumer evidence, then `PROD-WP04-003` collections/season, `PROD-WP04-004` range/assortment, `PROD-WP04-005/006` forecast/OTB (CAP-035), `PROD-WP04-007` pricing/promotions (CAP-036), and `PROD-WP04-008` actuals/dashboards/commercial E2E (CAP-037). Keep CRM-001–005 in parked CAP-033 until cross-WP party-master ownership is resolved. Keep each as its own numbered CAP and exact-SHA evidence receipt; only mark the task fully accepted when the full task acceptance and integration journeys pass.



### CAP-032 test correction receipt — 30 November 2026
- Prior exact-head SHA: `0f5da52ff030792ea4e669a969cb5b5da83eba6a`.
- ERP backend/combined WP Laravel tests: 168 tests / 1,882 assertions; **2 failures**. Both reopened-PARKED/REJECTED scenarios failed because the new controller requested `FOR UPDATE` on `initiative_decisions`, where `app_runtime` intentionally has SELECT/INSERT but no UPDATE/DELETE.
- Root cause: child decision row lock violated the append-only least-privilege contract. Decision writers (`decide`) already lock the same parent `initiatives` row; `reopen` locks that parent too. That shared parent lock serializes decision append and reopening, making a child row lock unnecessary.
- Corrective commit: `22d1364f351aa9be85b61b769744bfee17b411b6`. Removed `FOR UPDATE` from the last-decision read; added a code comment and a PostgreSQL privilege regression asserting SELECT/INSERT allowed and UPDATE/DELETE denied.
- **Disposition:** corrected candidate at `22d1364f351aa9be85b61b769744bfee17b411b6`. GitHub Actions did not start a new PR-triggered run for this SHA after the connector-created ref update; the prior PASS/FAIL runs belong to older SHAs and cannot be reused. The CI workflows support `workflow_dispatch`, but the connected GitHub action interface in this session does not expose workflow dispatch. Trigger exact-head ERP CI, migration static integrity and combined WP verification from GitHub Actions or via a normal Git push, then record their run IDs. No acceptance state is upgraded until those exact-head checks pass.


### CAP-032 exact-head verification receipt — 30 November 2026

**Verified PR head:** `ad41234aeb143061d6afd16afe9c3a9255872c9a`  
**Delivery base:** `f008939d147a77947b13806d3b312613755cc8e6`  
**PR:** [#52](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/pull/52) (draft; not merged)

Exact-head GitHub evidence:
- [ERP Continuous Integration #46501129413](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46501129413) — **PASS**.
- [Combined WP-01–WP-16 verification #46501129499](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46501129499) — **PASS**; combined repository candidate artifact ID `15419021503`.
- [Migration static integrity #46501129407](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46501129407) — **PASS**.
- ERP backend: **169 tests / 1,898 assertions passed**. Combined WP backend: **169 tests / 1,898 assertions passed**.
- Angular 22: **42 tests across 13 files passed**.
- PostgreSQL 18 in-place upgrade rehearsal from migration 000032 through migration 000044: **12 ordered migrations passed** without `migrate:fresh` on the upgrade target.
- Exact PostgreSQL schema inventory: **138 tables, 2,000 columns, 2,682 constraints, 528 indexes, 475 foreign-key relationships, 134 forced-RLS tables**; four documented global/framework review boundaries remain.
- The new `InitiativeVersionLifecycleTest` passes, including parent-row serialization for reopening while the append-only `initiative_decisions` table retains SELECT/INSERT only for `app_runtime`.

**Corrected failure:** on previous head `0f5da52...`, two reopening tests failed because the controller requested `FOR UPDATE` on append-only `initiative_decisions`. Commit `22d1364...` removed that child-table lock, retained the existing parent initiative row lock shared with decision writers, and added a PostgreSQL privilege assertion. The passing exact-head results above include this correction.

**CAP disposition:** IMPLEMENTATION SLICE VERIFIED / MERGE HELD FOR WP SEQUENCE. The slice implements draft revision and independent reopening only under `PROD-WP04-001`; it does not complete that task or WP-04. R3 `INI-004` remains `NOT_VERIFIED` for the wider prototype/range review/launch/hold/redesign/retirement lifecycle and downstream handoff. R3 `CRM-001–CRM-005` remain task-unmapped under CAP-033. No WP-04 production release or production activation is claimed.


## CAP-034 — WP-04 combined initiative lifecycle and conditional approval

**Status:** exact-head CI PASS; draft PR held for fixed WP predecessor handovers.  
**Branch:** `work/wp04-cap034-initiative-lifecycle-2026-11-30`  
**Base:** canonical delivery after merged PR #53 at `5dca0c86885bef33c8dd6348daee0dbf816026a0`.  
**Verified head:** c1a25b8378376c8482d0496f0852784871446f31; PR #54 ERP #46504486203, combined-WP #46504486131 and migration static #46504486286 all PASS. Artifact 15420625754 (SHA-256 395ac2dd36cf1f42a01e0d7d5e88f1022c37b3e5c50302651c7f64ca8faa1bdd).  
**Scope:** `PROD-WP04-001` and bounded R3 `INI-004 / AT-INI-004`; no new PROD-WP task IDs.

The conditional-approval sub-workflow merged in PR #53 was originally labelled CAP-031. CAP-031 is already used by the separate WP-12/WP-15 order/agent workstream, so current WP-04 references use CAP-034. The merged PR and existing migration are preserved.

Combined correction includes:
- Version-checked draft revision with append-only version snapshots.
- Independent reopening of PARKED/REJECTED proposals as a new DRAFT version and REOPEN decision.
- Conditional action persistence, owner evidence submission, independent OWNER/ADMIN verification/return, all-condition finalization and transactional outbox.
- Angular controls for revision, reopening, condition evidence and independent review.
- OpenAPI contracts and PostgreSQL regression/privilege tests.

**Migration rule:** preserve merged `000044_create_initiative_condition_fulfillment`; append version-control migration `000045_add_versioned_initiative_revision_controls`. Upgrade validation expects 13 ordered migrations after baseline 000032 and ends at 000045.

**Carry-over:** full INI-004 and WP-04 remain open. Exact candidate checks pass, but destination verification requires integration after fixed WP predecessor handovers are accepted. Prior CAP-032 and PR #53 checks are historical supporting evidence only. No production GitHub Release/tag or deployment is claimed.


## CAP-035 — WP-04 forecast and effective OTB (parallel-ready scope)

**Proposed bounded scope:** `PROD-WP04-005` and `PROD-WP04-006` only.  
**Files to own:** `DemandPlanningController.php`, `OtbPlanningController.php`, `DemandOtbPricingWorkflowTest.php`, forecast/OTB workbench service/component files and any new migration after the integrated CAP-034 base.  
**Do not edit:** `InitiativeController.php`, `InitiativeConditionService.php`, `InitiativeConditionController.php`, `initiatives.component.*`, shared initiative Angular service/API contracts, or migrations 000044/000045.  
**Acceptance focus:** tenant-scoped typed dimension validation; source/model/import provenance; immutable reproducible forecast runs; approved adjustment materialization into an effective forecast; OTB policy threshold evaluation; compatible entity/market/channel/currency/period references; reproducible scenario snapshots; negative and concurrent approval tests.  
**Start base:** use the exact integrated CAP-034 candidate head after it is posted in the PR; create a separate branch and avoid shared files. Do not assume external model credentials are needed for deterministic source-level tests.
