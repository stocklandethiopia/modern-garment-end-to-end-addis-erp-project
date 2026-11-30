# CAP-034 — WP-04 initiative conditional-approval fulfillment

**CAP owner:** WP-04 initiative/opportunity lifecycle  
**Related PROD task:** `PROD-WP04-001` (bounded implementation slice; task remains PARTIAL)  
**Canonical R3:** `INI-004 / AT-INI-004` (acceptance remains NOT_VERIFIED for the full stage-gated lifecycle)  
**Base delivery:** `5dca0c86885bef33c8dd6348daee0dbf816026a0`  
**Current candidate branch:** `work/wp04-cap034-initiative-lifecycle-2026-11-30`  
**Disposition:** exact-head ERP/PostgreSQL/Angular/migration/combined-WP verification PASS on c1a25b8378376c8482d0496f0852784871446f31; PR #54 remains draft/unmerged until the fixed WP predecessor handovers permit integration.

## CAP numbering and migration preservation

The conditional-approval code was merged in PR #53 at `5dca0c86885bef33c8dd6348daee0dbf816026a0`. Its original provisional CAP label was CAP-031, which collides with the independently numbered WP-12/WP-15 order/agent CAP-031. The WP-04 conditional-approval work is therefore recorded under CAP-034. The historical PR and migration are not rewritten.

**Migration immutability:** retain `2026_11_30_000044_create_initiative_condition_fulfillment.php` exactly as merged. Add the versioned initiative update guard/grants at `2026_11_30_000045_add_versioned_initiative_revision_controls.php`. The PostgreSQL upgrade rehearsal must apply 13 migrations after the existing 000032 baseline and finish at 000045. No existing migration is renamed or removed.

## 1. Corrective behavior retained from merged conditional-approval work

- Conditional approval requires a review date and 1–20 actionable conditions.
- Each condition is bound to the immutable decision and current initiative version.
- The initiative owner submits evidence; an active tenant OWNER/ADMIN who is independent of the initiative creator and original conditional approver verifies or returns the submission.
- Returned conditions may be resubmitted; identical actor/payload retries are idempotent.
- The initiative becomes APPROVED only after every condition is verified and the final decision/outbox event is persisted.
- Condition text and append-only event history remain immutable and tenant-scoped.

## 2. Additional versioned initiative lifecycle behavior

- Draft revisions are accepted only for the initiative owner or tenant administrator and only when the caller's expected version matches the current version.
- A revision appends the complete new snapshot to `initiative_versions` and updates the current draft atomically; initiative code/type remain stable.
- Content cannot be edited after screening. A stale version returns HTTP 409 and creates no new snapshot.
- PARKED/REJECTED initiatives can be reopened only by the owner/admin actor who did not make the latest park/rejection decision.
- Reopening appends a new snapshot and immutable REOPEN decision and returns the initiative to DRAFT; it is not approval.
- The parent initiative row serializes decision/reopen commands. `initiative_decisions` remains append-only with runtime SELECT/INSERT only; no child-row UPDATE privilege is added.

## 3. Security and data integrity

- Keep the merged condition/event tables, tenant-leading foreign keys, forced PostgreSQL RLS, narrow runtime grants, append-only events and database actor/state guards.
- Migration 000045 adds column-limited runtime updates for versioned initiative content and a PostgreSQL guard that requires exactly one matching immutable snapshot per versioned content update.
- The existing conditions migration 000044 is unchanged.
- Initiative decision reads order by initiative version, then decision timestamp and ID, so the UI's "latest decision" agrees with the reopening guard.
- Routes are documented in the OpenAPI 3.1 contract for revision, reopening, evidence submission and independent condition decisions.

## 4. Verification plan for the integrated exact SHA

| Evidence | Required result |
|---|---|
| Migration static validation | Unique ordered 000044/000045 migration train; no embedded SQL delimiter defect |
| PostgreSQL 18 upgrade rehearsal | 13 ordered migrations from baseline 000032 through 000045; no `migrate:fresh` on target upgrade DB |
| Schema/RLS catalogue | Retain 140 tables / 2,029 columns / 2,728 constraints / 539 indexes / 486 FKs / 136 forced-RLS tables (000045 adds no table) |
| Laravel/PHP feature suite | Conditional approval, evidence/return/resubmission, maker-checker, version snapshots, stale writes, independent reopen, runtime privilege and RLS tests pass |
| Angular | Initiative revision/reopen and condition evidence/reviewer service/component tests; production build |
| WP-00/WP-01 | Governance register, immutable R3 source, 231-edge semantic dispositions and 128-row trace-integrity checks pass |
| Combined WP candidate | All required jobs and exact-SHA candidate artifact assembly pass |
| Destination | After integration, repeat ERP, migration static and combined WP checks on the exact delivery merge SHA |

Prior PR #53 evidence is supporting history only. It does not replace the integrated PR's exact-SHA checks.

## 5. Scope boundary and carry-over

CAP-034 implements these initiative lifecycle controls; it does not complete every phase of INI-004, all INI-001–005, or any complete WP-04 task. Explore/concept/prototype/range-review/launch/hold/redesign/retire, full explainable portfolio scoring, all market feedback/sell-through sources, full range/channel execution and initiative-to-sale E2E remain open. CRM-001–005 are a separate CAP-033 ownership reconciliation across WP-03/04/07/12. CAP-014 forecast/OTB/pricing/source lineage remains separate.

All canonical R3 implementation statuses remain `not_started`; all acceptance statuses remain `NOT_VERIFIED` until requirement-specific evidence proves each acceptance scenario. No live customer, finance, statutory, supplier, production, payment or production deployment action is authorized.


## 6. Exact-head evidence

See CAP-034-exact-sha-verification-2026-11-30.md. ERP CI #46504486203, combined WP #46504486131 and migration static #46504486286 all PASS on c1a25b8378376c8482d0496f0852784871446f31. Backend: 174 tests / 2,010 assertions. PostgreSQL upgrade: 13 ordered migrations from 000032 to 000045; schema 140 tables / 2,029 columns / 2,728 constraints / 539 indexes / 486 FKs / 136 forced-RLS tables. Combined artifact ID 15420625754; SHA-256 395ac2dd36cf1f42a01e0d7d5e88f1022c37b3e5c50302651c7f64ca8faa1bdd. PR #54 remains draft/unmerged because fixed WP predecessor handovers are not yet accepted.
