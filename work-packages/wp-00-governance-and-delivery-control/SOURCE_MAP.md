# WP-00 — governance and delivery control source map

**Disposition:** owner acceptance and autonomous WP-01–WP-16 execution authorization are recorded; current work is source reconciliation and controlled integration, not a new product-scope change.

## Source-of-authority and evidence
- `AGENTS.md` — mandatory workflow, work-package order, branch, PR, review and exact-SHA rules.
- `docs/agent/project-governance-agreement.md` — approved scope and operating boundary.
- `docs/product/apparel-business-operating-system-charter.md` and `docs/product/domain-map.md` — product objective and bounded contexts.
- `docs/work-packages/production-execution-plan-wp00-wp16.md` — 126 numbered corrective/build tasks.
- `docs/work-packages/handover-register.md` — package status and next actions.
- `docs/audit/wp00-wp16-source-level-gap-audit-2026-11-27.md` — historical detailed source-level gap evidence.
- `docs/audit/wp00-wp16-master-reconciliation-audit-2026-11-28.md` on audit PR #30 — historical 125-task audit snapshot; the 30 November 2026 integrated baseline and current 126-task execution plan supersede its task count/status.
- `docs/audit/corrective-action-execution-ledger-2026-11-28.md` — live PR/branch/migration inventory, evidence register, finding dispositions and CAP execution status.
- Intake evidence under `source-intake/stockland-garment-erp-local-v0.3.0/` — historical source reports and owner-supplied evidence, not overriding canonical policy.

## Canonical target paths
- `AGENTS.md`
- `docs/agent/project-governance-agreement.md`
- `docs/product/`
- `docs/architecture/`
- `docs/work-packages/`
- `docs/audit/`
- `work-packages/` — per-WP source maps, manifests, and exact evidence pointers.

## Corrective-action execution checkpoint — 28 November 2026

- **CAP-001 closed:** PR #31 was merged to canonical delivery at `217aa9848e1499617aeab76d77349f4bb1805066`. Final PR head `c0175bded5113c4ec8b98b4589e641e310b57a0c` passed ERP CI #46131518062 and configured WP verification #46131518069. Candidate and merge commit trees are identical. The changes were documentation/evidence-ledger and handover only; no application code or migrations changed. The workflow lookup in this execution exposed PR-triggered runs; a separate direct push-side run is not asserted.
- **CAP-002 structural identifier reconciliation integrated; semantic review OPEN:** PR #32 merged at `bc442495df842f8fb06ae8b8d540145c69155023`; its exact tested head and runs remain recorded in the WP-01 handover. PR #33 refreshed that handover and merged at `0a12c85cbfdc6a18c1bf1b67bf0e543e513b4374`; tested head `37d88f175fffb805d4de38d108045ab8e8859825`, same merge tree `7a687a8954be0d9bf198ecee742f300f4e994439`. ERP CI #46162557764, combined WP verification #46162557766 and WP-01 source verification #46162557765 all passed on that exact head. The 231 candidate associations remain `DRAFT_REVIEW_REQUIRED`; no semantic equivalence, supersession or retirement is approved; all 128 R3 implementation statuses remain `not_started` and all 120 legacy GAR IDs remain preserved.
- **Historical master audit:** PR #30 exact head `12707a51a76c51110d07e9d4375eac1c2ec37d60` passed ERP CI #46122655184 and WP verification #46122655071. It remains useful historical CAP evidence, but its 125-task snapshot is superseded for current execution by `docs/audit/wp00-wp16-integrated-baseline-reconciliation-2026-11-30.md` and the 126-task plan.

## CAP-003 execution checkpoint
CAP-003 is CLOSED / VERIFIED / MERGED after PR #34 implementation and PR #35 final handover. PR #35 exact tested head `93a3251c508b6d429b4a4609c043548dbc244854` merged to canonical delivery at `3f647c6936e335fa4dc42c47f288370f5910fb33`, and tested/merge trees are identical (`7636241306cff9cfb8106e5ca775cefffbe2750e`). Exact-head ERP #46164703050, combined WP #46164703040 and WP-01 source #46164703071 all PASS. The combined workflow's WP-00 gate passed 6/6 tests and validated 13 decisions, 8 assumptions, 12 risks, 6 bounded exceptions, 39 unique IDs and all 7 source pins. Dedicated WP-01 verification passed 20/20 source tests and 17/17 strict audits. PR #35 synchronized README, governance register, CAP ledger, handover register, WP-00 and WP-01 maps. At that 28 November PR #35 checkpoint, CAP-002 semantic review was still open and CAP-004 remained dependency-held. The superseding CAP-002 closeout dated 29 November below records the later completed semantic dispositions.

## Gate
WP-00 is accepted. Every later package still requires its own implementation evidence and handover. CAP-001, CAP-002 and CAP-003 are CLOSED; CAP-003 is VERIFIED/MERGED. CAP-002 semantic/identity reconciliation has 231/231 item-level dispositions (230 supported links; one unsupported PER-001/GAR-OPS-007 association rejected); the original 128 R3 and 120 GAR records remain distinct and preserved, with no exact equivalence or retirement inferred. CAP-004 is the active WP-01 requirement-to-runtime traceability/build task on `work/wp01-cap004-source-to-runtime-trace-2026-11-30`; the 128 R3 implementation statuses remain `not_started`, and no requirement is accepted as implemented from a candidate-source index alone. Current `main` at `4828ddcc772bd2e8606c6cae05383b054d1a6457` contains separate WP-11 candidate migration/test files absent from canonical delivery; do not treat them as delivery source. WP-16 promotion still requires complete installer, end-to-end, security, recovery, UAT and release evidence plus accountable authorization.

## 30 November 2026 — Technology and agent platform source control

The Enterprise Technology and Agent Platform Standard is a controlled cross-cutting architecture source, applies to the full WP-00–WP-16 sequence and is included as the eighth pinned source in the WP-00 governance validator. The GARE source inventory and SOURCE_PINS now carry the same document and exact Git blob identity. The three pre-existing pins changed by PR #42 (Project Governance Agreement, Platform Architecture Standard and WP-16 acceptance standard) are refreshed to their current branch blob SHAs. The exact-head validator and combined workflow remain the verification authority; this update does not advance WP-00 or any downstream acceptance status.

## 30 November 2026 — Cross-cutting standard and execution-plan traceability

The Enterprise Technology and Agent Platform Standard is version 1.0.1. The production execution plan now references it as a governing baseline, adds quality gates QG-13/QG-14, enriches existing PROD-WP15-005/-006/-008 and maps TAP-001–016 to existing WP task IDs. No new WP or PROD task IDs were created; existing task statuses and WP acceptance remain unchanged. The WP-00 governance validator source pins and GARE register version 1.2 have been synchronized to the exact plan and standard blob SHAs.

## Current integrated baseline — 30 November 2026

**Authoritative cross-WP reconciliation:** `docs/audit/wp00-wp16-integrated-baseline-reconciliation-2026-11-30.md`. This dated record supersedes older task-count, candidate-PR and branch-status statements earlier in this map without deleting historical evidence.

- Existing task inventory for this package: **5** PROD-WP task IDs; checked complete in the execution plan: **0**; remaining open there: **5**.
- Current package disposition: Owner accepted the WP-00 governance/delegation decision on 22 Nov 2026; its five PROD-WP00 task checkboxes remain open in the canonical execution plan and are not implicitly completed by that owner decision. The old 125-task reference is superseded by the 126-task execution plan.
- Functional application/source baseline audited for this reconciliation (before the WP-00 documentation synchronization): `a8342ce5b1c4fb9bf8f993de4d3da31b2a3ccc1d`.
- Current canonical delivery head after PR #49: `f008939d147a77947b13806d3b312613755cc8e6` on `delivery/autonomous-wp-01-16`.
- Application source remains in the single canonical `backend/` and `frontend/` trees. This package map owns scope/source/evidence pointers, not a duplicate application implementation.
- The fixed WP-00→WP-16 order, existing task IDs, R3/GAR identity, architecture and human-only production/legal controls are unchanged.
