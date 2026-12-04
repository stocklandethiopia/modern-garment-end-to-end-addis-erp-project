# CAP Register corrective-action refresh — 4 December 2026

## Repository baseline and delivery method

- Repository: `stocklandethiopia/modern-garment-end-to-end-addis-erp-project`
- Target base: `delivery/autonomous-wp-01-16`
- Exact base commit reviewed: `41848d3d81ab997c725fe4a581eee7cea1ebdf36` (2 December 2026)
- Refresh branch: `work/cap-register-four-sheet-refresh-2026-12-04`
- This change is proposed by branch/PR only. It does not write to `main` or `delivery`, and it does not merge or promote a release.
- Updated workbook: `docs/audit/Modern_Garment_ERP_CAP_Register_Updated_2026-12-04.xlsx`

## Workbook updates

The four requested control sheets have been refreshed against the intake register and live repository tree while preserving original task/finding/gate identifiers and existing task statuses:

1. **Action Register** — all 126 PROD-WP00–16 task rows now have task-specific corrective implementation actions, WP/source references, corrected CAP dependencies, explicit exact-SHA test instructions and current evidence labels. The incorrect WP-04 pricing dependency to CAP-036 was corrected; CAP-036 belongs to WP-02. The fixed WP-00→WP-16 sequence and the separate 128 R3 / 120 GAR identities remain intact.
2. **Function Audit** — all 33 findings were rechecked or explicitly marked for revalidation. Findings reproduced in current source include finished-goods cumulative receipt reconciliation, non-atomic customer-order creation, inventory movement replay without canonical payload binding, and outbox processing lease recovery/fencing. Findings now partly hardened are identified accurately: CAPA creation is transactionally locked; agent-run finalization now has a transaction, STARTED-state guard and output-hash validation, while actor/runner binding remains open; worker assignment confirmation has maker-checker but still needs skill/scope/overlap revalidation. Historical findings not fully rechecked are not represented as current confirmed defects.
3. **CAP Register** — CAP-001–035 status/evidence/next-action references were refreshed; CAP-036, CAP-037, CAP-038 and CAP-039 were added. CAP-036/037 are merged regulatory governance/workbench foundations; CAP-038 is merged R3 decomposition/NFR qualification; CAP-039 is the open PR #64 trace-validator candidate. PR #48, #54 and #57 are candidates, not delivery-integrated work.
4. **Acceptance Gates** — all 70 gates now have scenario-specific acceptance instructions. Gate states were not promoted merely because a specification, source foundation or candidate PR exists. E2E, Miret, TAP, analytics and release journeys remain not run unless separately evidenced.

The supporting Dashboard and Source Index were also corrected to remove the stale 33ea873 baseline and historical workflow numbers.

## Exact-SHA evidence

At baseline commit `41848d3d81ab997c725fe4a581eee7cea1ebdf36`:
- ERP Continuous Integration run `46984562633`: **completed successfully**.
- Migration static integrity run `46984562918`: **completed successfully**.
- No combined-WP verification result was identified for this exact SHA.
- Release manifest tag and candidateCommit are null; AT-REL-002–012 remain not run.
- The two green workflows demonstrate configured CI and migration-static integrity only. They do not establish all task acceptance, E2E, installer, security, performance, restore/DR, staging or production readiness.

## CAP and candidate branch treatment

- PR #59 / CAP-036 merged; PR #60 / CAP-037 merged; PR #62 Ethiopia locale/calendar merged.
- PR #61 / CAP-038 merged at base commit `41848d3`; it decomposes 128 R3 requirements into 110 in-WP and 18 cross-WP primary task assignments. All 128 implementation states remain `not_started`; all 128 acceptance states remain `NOT_VERIFIED`.
- PR #63 private regulatory-source upload extension is open/not merged.
- PR #64 / CAP-039 trace-validator corrections are open/not merged.
- PR #65 tenant application boundary improvements are draft/open/not merged.
- PR #48 customer-order/agent-run integrity, PR #54 initiative lifecycle and PR #57 market observation corrections are open candidates on older bases; candidate-head receipts are not carried into delivery status. Rebase and exact-head verification are required.

## Corrective engineering priorities

1. Fix WP-12 order header/line atomicity and payload-aware idempotency; reconcile cumulative finished-goods receipts and reservation replay.
2. Bind WP-07 inventory idempotency keys to canonical movement payload hashes; verify decimal validation error behavior.
3. Add worker lease expiry/reclamation and fencing to WP-15 outbox processing; bind agent run finalization to initiating actor/assigned runner and current preconditions.
4. Complete WP-03 tenant/resource authorization across API, exports, jobs, files, analytics and agent tools; review/rebase PR #65 before relying on it.
5. Implement the five MNT-001–MNT-005 runtime workflows identified as missing in CAP-004 source discovery.
6. Continue actual PLM → sourcing/MRP → MES/SFC → QAM → WMS/OMS → wholesale/retail implementation and cross-domain ledger/genealogy reconciliation; the register update is not represented as implementation completion.

## Engineering workflow

Use a dedicated work branch and PR for subsequent corrective implementation. Do not write to `main` or `delivery` directly. Verify the final PR head and the destination merge SHA independently; never transfer a PASS between SHAs. Keep engineering execution on the existing WP sequence; do not introduce a separate engineering acceptance or routine owner-acceptance stage. True legal, statutory and irreversible production actions remain subject to their responsible qualified/human authorization.
