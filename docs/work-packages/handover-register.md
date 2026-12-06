# Delivery Handover Register — WP-00 to WP-16

## Current engineering checkpoint — 6 December 2026 (WP-01 traceability complete; WP-02 source provenance increment)

**Canonical delivery base:** `delivery/autonomous-wp-01-16` at `21b357c16621472e37a0dca1d02a0af15c2a54bd`.  
**Active work branch:** `work/wp02-cap006-vat-amendment-596-2026-12-06`.  
**Existing ownership:** WP-02 / PROD-WP02-001 and PROD-WP02-002 / CAP-006–CAP-007. No new task, CAP, R3 or GAR identity.

### Integrated engineering increments

- **WP-01 / CAP-039:** PR #74 is merged in delivery at `f0c12106990094d524afed3b4dbc437c2df5ae76`. Exact candidate head `73d16c03475ebad1dc4f007e4f93200fff68961d` passed ERP CI run #47675011339, combined WP-01–WP-16 verification #47675011364 and migration static integrity #47675011319. The exact-checkout trace validator now covers all 128 R3 rows, rejects ambiguous/missing source references and prevents false completion-label claims.
- **WP-01 task register:** PROD-WP01-001 through PROD-WP01-006 are checked complete in the execution plan. The requirement mapping/scenario catalogue and source-to-runtime trace model are complete. This does not complete the downstream ERP workflows: all 128 canonical R3 implementation states remain `not_started` and business acceptance states remain `NOT_VERIFIED`.
- **WP-02 / PROD-WP02-004:** PR #77 is merged at `21b357c16621472e37a0dca1d02a0af15c2a54bd`. It adds reusable tenant-local datetime entry, DST gap/overlap rejection and date/time form adoption. Exact candidate workflows #47679430446 (ERP CI), #47679430333 (combined WP verification) and #47679430288 (migration static) passed.
- **WP-02 existing statutory governance:** PRs #59 and #60 remain integrated for tenant source governance, review, applicability, approval and controlled activation; PR #63 supplies the private source upload and authority-discovery catalogue; PR #75 supplies durable source-monitor incident/recovery behavior. PR #76/#77 extend tenant-aware localization. These are source/workflow foundations, not full WP-02 closure.

### Current source-code increment — Federal VAT Amendment Regulation No. 596/2026

- The accepted source register now contains a 6 December 2026 update for official Federal VAT Amendment Regulation No. 596/2026. The Gazette identifies publication/effective date 27 October 2026 (Federal Negarit Gazette, 33rd Year No. 2, pages 20308–20312). The Ministry of Justice Finance & Tax index lists the record on 3 December 2026. Those dates are recorded separately.
- The legal-source catalogue has been versioned from 1.0.0 to 1.1.0 and 34 entries. New entry ET-LEGAL-034 records the official Gazette PDF, Ministry listing index, 27 October publication date, 3 December listing date and Gazette reference.
- Migration `2026_12_06_000049_add_legal_source_date_provenance.php` adds tenant discovery columns for source publication/listing dates, listing URL and the Gazette reference. The domain service writes these facts to the tenant discovery snapshot and audit/outbox event; the verifier checks the exact catalogue/register pin and date split.
- Feature regression proves the dates survive import while the item remains DISCOVERED / NOT_CAPTURED / NOT_VERIFIED / NOT_DETERMINED / NOT_ACTIVE. It asserts that no regulatory instrument or statutory rule is created.
- `scripts/verify-postgresql-upgrade.sh` now expects the 17-migration train ending in `000049` and independently verifies rollback/reapply of the source-date columns and pair constraints while preserving the existing app_runtime table-level SELECT/INSERT privileges and tenant-RLS discovery schema. The new Gazette PDF must still pass tenant-private byte capture/read-back hashing, independent source verification, clause-level capture, applicability and qualified Ethiopian tax/legal review before any rule implementation/activation.

**Current branch verification:** exact-head ERP CI, migration static integrity, WP-01 source package verification and combined WP-01–WP-16 verification are required before merge. The new candidate must not inherit results from earlier SHAs.

**Fixed package sequence:** WP-00 → WP-01 → WP-02 → WP-03 → WP-04 → WP-05 → WP-06 → WP-07 → WP-08 → WP-09 → WP-10 → WP-11 → WP-12 → WP-13 → WP-14 → WP-15 → WP-16. Continue the remaining WP-02 source inventory, full source-capture/provenance, effective-dated legal-rule implementation and country-pack tasks under their existing IDs. Do not mark WP-02 complete from this one discovery increment, and do not change the 128 R3 implementation states.

## Prior engineering checkpoint — 6 December 2026 (WP-02/CAP-006–CAP-007 legal-source discovery catalogue)

**Canonical delivery base:** \`delivery/autonomous-wp-01-16\` at \`017a103a0405863bc48fac2667c13387e7faeb76\`.  
**Active work branch:** \`work/wp02-cap009-legal-source-discovery-catalogue-2026-12-06\`.  
**Existing ownership:** PROD-WP02-001 / PROD-WP02-002; CAP-006 / CAP-007; no new CAP or R3 ID.

- Adds a 33-entry versioned discovery-only legal-source catalogue pinned to the accepted Ethiopia legal register blob.
- Adds a dedicated forced-RLS tenant discovery table and capability-protected GET/import endpoints; selected imports are idempotent with audit/outbox evidence.
- Adds Angular selection/reason controls and source metadata; all imported rows remain DISCOVERED, NOT_CAPTURED, NOT_VERIFIED, NOT_DETERMINED and NOT_ACTIVE.
- Import creates no legal instrument, source version, rule payload, payroll/tax rate or statutory activation. Domain host codes are discovery hints only, not legal issuer assignments.
- Exact-head source-register verifier, backend tests, frontend tests and all GitHub release gates are required before integration.

This increments the existing WP-02 source inventory/provenance work; the remainder of WP-02 and the fixed WP-00–WP-16 sequence remain open.



## Current engineering checkpoint — 6 December 2026 (WP-02/CAP-008 official-source monitoring)

**Canonical delivery base:** \`delivery/autonomous-wp-01-16\` at \`24015dac510fbb15feafa1f31a387be0656f8f1f\`.  
**Active work branch:** \`work/wp02-cap008-official-source-monitoring-2026-12-06\`.  
**Existing ownership:** PROD-WP02-008, CAP-006/CAP-007, REG-001–REG-005. No additional task or CAP ID is introduced.

- Adds tenant-RLS monitor configuration and immutable source fingerprint observations, an allowlisted HTTPS poller, a scheduled Artisan command, tenant-specific GET/PUT configuration, and regulatory workbench controls/history.
- A source fingerprint change places the exact immutable version in \`REVIEW_REQUIRED\` and stops polling. No source bytes, legal interpretation, rule payload or activation state is changed automatically.
- Regression tests cover baseline/change detection, no statutory-rule creation on change, redirect refusal and Angular monitor API contracts.
- The new runbook defines scheduler execution and source-change response. Full WP-02 remains open for the official authority inventory, full effective-dated legal rule packs, payroll/tax/trade domain consumption and remaining task-level tests.
- The 128 R3 identifiers and implementation/acceptance state columns remain unchanged. R3 state is evidence status, not an owner approval gate.

Exact-head ERP CI, migration static-integrity and combined WP-00–WP-16 jobs must pass before this increment is merged.


## Current engineering checkpoint — 5 December 2026 (WP-07 P0 inventory ledger correction)

**Canonical delivery base:** `delivery/autonomous-wp-01-16` at `41848d3d81ab997c725fe4a581eee7cea1ebdf36`.  
**Active work branch:** `work/wp07-cap017-inventory-payload-idempotency-2026-12-05`.  
**Scope:** FND-INV-001 / CAP-017 — bind inventory movement idempotency keys to their canonical payload.

- Rechecked the live `InventoryLedgerService::postMovement()` and its caller `SourcingService::materializeInspectedReceiptLine()` at the exact delivery base. The caller already wraps materialized lot, receipt-line and movement writes in one transaction. The P0 defect is the ledger replay path: key-only lookup returned an existing transaction without verifying the command payload.
- The work branch adds versioned SHA-256 payload binding, tenant/key advisory serialization, identical-retry replay, conflicting-payload HTTP 409 and fail-closed treatment for legacy rows without a verifiable fingerprint. The append-only movement and forced-RLS/runtime-grant controls are preserved.
- Adds PostgreSQL feature tests for normalized same-payload retry, changed quantity under the same key and legacy version-0 key handling.
- This is a targeted correction to an existing WP-07 source builder, not WP-07 package completion. Supplier, PO/receipt, distinct material custody, genealogy, expiry/SDS and downstream reconciliation requirements remain in scope.
- The fixed WP-00→WP-16 order and all existing PROD-WP task IDs remain unchanged. No task/package completion is inferred from this one P0 correction.

Exact-head validation is pending until GitHub Actions completes on the final PR SHA. No candidate PASS may be copied to a later commit or delivery merge SHA.

---
## Current engineering checkpoint — 5 December 2026 (WP-12 P0 customer-order atomicity)

**Canonical delivery base:** `delivery/autonomous-wp-01-16` at `072cabc0e5bbc6354c219963ceeb95c55d46e4d1`.  
**Active work branch:** `work/wp12-cap018-customer-order-atomicity-2026-12-05`.  
**Scope:** FND-ORD-001 / CAP-018 — make customer-order header and line creation atomic.

- Rechecked `FinishedGoodsService::createCustomerOrder()`: the order header and each line were inserted sequentially without a transaction. A database failure on a later line could leave an incomplete DRAFT order.
- This branch wraps the full header-plus-lines command in a retriable Laravel transaction and adds PostgreSQL tests for a valid multi-line order and a forced second-line database failure with all-or-nothing rollback.
- Existing API validation, tenant/entity/channel authorization, schema, order status model and downstream credit/confirmation/reservation workflow remain unchanged.
- This is a targeted transaction correction, not WP-12 completion; full warehouse, fulfilment, channel-commerce, returns and reverse-logistics capabilities remain in scope.

Exact-head ERP CI, PostgreSQL tests and combined WP verification are pending. No PASS may be carried from another SHA.

---


## Current engineering checkpoint — 2 December 2026 (WP-01 CAP-038 and WP-02 source work)

**Canonical delivery:** `delivery/autonomous-wp-01-16` at `ab3955db0957a183b28f9f25975812c5608ea391`.
**Fixed package sequence:** WP-00 → WP-01 → WP-02 → WP-03 → WP-04 → WP-05 → WP-06 → WP-07 → WP-08 → WP-09 → WP-10 → WP-11 → WP-12 → WP-13 → WP-14 → WP-15 → WP-16.
**Engineering authority:** delegated in-scope engineering decisions and verified GitHub integration; no project-owner form, signature, meeting, acknowledgement or routine package sign-off. Exact-SHA engineering checks and existing task definitions remain binding.

### Current in-sequence work

- **WP-01 / CAP-038:** PR [#61](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/pull/61) expands existing CAP-004 into a 128-row R3 decomposition, task mapping and implementation-path projection. These are traceability/worklist assets—not implementation acceptance. All 128 R3 implementation states remain `not_started`; all acceptance states remain `NOT_VERIFIED`.
- **WP-02 / CAP-036–CAP-037:** PR #59 and PR #60 are integrated in delivery. PR #60 supplies the authority/instrument/review/obligation workbench foundation.
- **WP-02 / PROD-WP02-004:** PR [#62](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/pull/62) is integrated at delivery `ab3955db0957a183b28f9f25975812c5608ea391`; it supplies Ethiopian/Gregorian date conversion, tenant timezone/locale services, Amharic/English formatting and calendar-aware regulatory date fields.
- **WP-02 / PROD-WP02-001/002/008:** PR [#63](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/pull/63) implements private statutory-source byte intake on `work/wp02-regulatory-source-private-upload-2026-12-02`. Its upload path is not integrated yet; latest exact-head verification must prove the object bytes, stored size and SHA-256 before this increment can be merged. It does not verify official-source truth or approve/activate legal rules.
- **Next order:** complete the WP-01 CAP-004 handover, then finish the remaining WP-02 task definitions before advancing the fixed sequence. No parallel WP is treated as a completed predecessor merely because code exists.

### Exact-SHA evidence boundaries

- PR #61 pre-refresh head `d06740523db0f95072859bf7e8ae8947eff786ce`: ERP CI #46769100740 PASS; combined WP-00–WP-16 #46769100789 PASS; WP-01 source verification #46769100694 PASS; migration static integrity #46769101096 PASS. These checks apply to that source SHA; the branch refresh onto the current delivery SHA above must rerun them.
- PR #63 head `7faf2627259d6d2d26a47e0e9182978af23084d8`: migration static integrity #46770701911 PASS; ERP CI #46770701859 and combined WP #46770701849 were running when recorded. The new rerun after the stored-object assertion is tracked separately. Earlier pre-fix backend failures are not treated as current results.
- PR #62 exact-head CI / combined WP / migration checks passed on source head `2da6ffa98263bf700259465eafee3179b52c6b96`; merged result is canonical delivery `ab3955db0957a183b28f9f25975812c5608ea391`.

### Source and licensing boundary

Five external garment ERP references have been checked for workflow evidence. Only Production Quality ERP V2.0 explicitly provides an MIT license file in the inspected tree; Euro Suits, Thread ERP, T-VERSE and BengalTex expose no repository-level license file/API license declaration in the inspected public trees. No source code from those four is copied. Reimplement useful patterns independently in the approved Angular/Laravel/PostgreSQL codebase. Country-specific Bangladesh tax, payroll, currency or labour data is not an Ethiopia default.

Source-byte capture is distinct from official-source verification, clause review, applicability determination, qualified review, approval and statutory activation. No legal rates or legal facts may be invented or activated.

---

## Current active engineering checkpoint — 1 December 2026 (WP-02 / CAP-036)

**Canonical delivery base:** `delivery/autonomous-wp-01-16` at `5dca0c86885bef33c8dd6348daee0dbf816026a0`.  
**Active branch:** `work/wp02-cap036-regulatory-source-governance-2026-12-01`.  
**CAP:** CAP-036 — tenant-isolated regulatory source governance, partial implementation for existing PROD-WP02-001/002/003/008.

- The previous WP-02 PR #44 branch was stale and used migration 000044, which is already occupied by the merged WP-04 initiative conditional-approval migration. Its reusable source code and tests are being ported to this fresh current-delivery branch; regulatory migration is renumbered to 000045. No applied migration is renamed, removed or rewritten.
- The candidate adds fourteen forced-RLS tenant tables, scoped grants, immutable source/version/verification/clause/review/activation evidence, a protected source-to-rule-to-payroll provenance chain, and the independent eight-actor activation check. No Ethiopian source document, legal rate or applicability has been inserted or activated.
- REG-001→PROD-WP02-001; REG-002→PROD-WP02-002; REG-003/004→PROD-WP02-008; REG-005→PROD-WP02-003. Cross-WP payroll/finance consumers still depend on WP-13/WP-14 and other business modules. All five R3 acceptance states remain NOT_VERIFIED; canonical implementation status remains not_started.
- The API/service, PostgreSQL migration, role gates and three dedicated regulatory workflow tests are present. **The authorized legal review Angular workbench, Ethiopia calendar/locale implementation, full authority/source inventory and qualified local legal/payroll/tax/customs review are still outstanding.**
- Observed PostgreSQL 18 catalog at PR #59 head `b8731a95a714d6d02cfa6621fa8ea585f6d3e7d4`: 154 tables, 2,252 columns, 3,083 constraints, 594 indexes, 553 foreign-key relationships and 150 forced-RLS tables; four global/framework boundaries retained. Upgrade 000032→000045 (13 migrations), restricted-role migration and 000045 rollback/reapply PASS.
- PR #54 (WP-04 CAP-032/034) and PR #57 (WP-04 CAP-035) remain separate draft candidates and do not supersede the fixed WP-02 predecessor sequence. PR #48 CAP-031 (WP-12/WP-15) also remains out of sequence.
- Exact-head evidence at PR #59 head `b8731a95a714d6d02cfa6621fa8ea585f6d3e7d4`: ERP CI #46528320478, combined WP-00–WP-16 #46528320497 and migration static integrity #46528320474 all PASS. Backend 176 tests / 2,146 assertions; Angular tests/build PASS; WP-00 and WP-01 integrity PASS; combined candidate assembly PASS. Artifact 15430143951; schema catalog artifact 15430148873.

---

## Current authoritative snapshot — 30 November 2026 (supersedes earlier snapshots below)

**Canonical integration branch:** `delivery/autonomous-wp-01-16`  
**Canonical delivery SHA:** `a8342ce5b1c4fb9bf8f993de4d3da31b2a3ccc1d`  
**Integrated reconciliation:** `docs/audit/wp00-wp16-integrated-baseline-reconciliation-2026-11-30.md`  
**Master execution plan:** `docs/work-packages/production-execution-plan-wp00-wp16.md` — 126 existing PROD-WP task IDs; 1 checked complete and 125 open in the plan.

### Current task/package position

- WP-00: owner accepted the governance/delegation baseline on 22 November; 5 execution-plan tasks remain unchecked.
- WP-01: `PROD-WP01-001` checked; tasks 002–006 remain open. PR #47 merged; 128-row CAP-004 trace register and its combined-WP integrity validator are now in delivery. All 128 acceptance states remain `NOT_VERIFIED`.
- WP-02–WP-16: all existing task checkboxes remain open. Existing migrations, service/UI slices and merged correction PRs are reused as foundations, but do not themselves accept a whole package.

### Exact PR #47 integration evidence

PR [#47](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/pull/47) source head `19a02d64f9161f132dec27f201637a72cc5d1bff` passed:
- ERP CI [#46478346980](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46478346980) — PASS.
- Combined WP-00–WP-16 [#46478347064](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46478347064) — PASS; includes WP-00, WP-01 trace, backend, frontend and candidate assembly.
- Dedicated WP-01 source integrity [#46478347066](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46478347066) — PASS.
- Migration static integrity [#46478347021](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46478347021) — PASS.

PR #47 merged at canonical SHA `a8342ce5b1c4fb9bf8f993de4d3da31b2a3ccc1d`. Destination push ERP CI [#46479052332](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46479052332) — PASS; destination migration static integrity [#46479052348](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46479052348) — PASS.

The register preserves all 128 R3 identities and 21 disposition fields; trace depth is 55 identifier-level candidates, 68 domain-summary-only and 5 explicit no-runtime-source findings (MNT-001–005). All 128 implementation states remain `not_started`; all 128 acceptance states remain `NOT_VERIFIED`. This is traceability-integrity evidence, not a requirement-completion result.

### Current PR and branch disposition

| PR | State / disposition |
|---|---|
| #39 | Merged into delivery at `56a0b93d900f1805d8826dd15896e45cc70a2119`; foundations integrated, WPs remain open |
| #40 | Merged at `044f788bb02445845038a2ee654fc1d0db29acd8`; WP-01 evidence only |
| #41 | Merged at `df7ac5acaee69e1cb9eaf0e7197c41d027b4842e`; route evaluator foundation |
| #42 | Merged at `1c3f55a3d565d91d3e8692ca32e6f8036a6259d8`; cross-cutting technology/agent standard |
| #43 | Merged at `33ea873e7f59c4321609165b79d1ee5004301f57`; migration static guard |
| #47 | Merged at `a8342ce5b1c4fb9bf8f993de4d3da31b2a3ccc1d`; WP-01 CAP-004 trace register |
| #44 | Open/draft/unmerged; WP-02 candidate at `27a3760ab35e3489973ec8d2e8ecf43e8b8577c9`; do not promote ahead of WP-01 |
| #46 | Open/unmerged documentation-only certification/product-quality roadmap; refresh base and exact-SHA gates before integration |

PR #44 exact-head ERP/combined-WP/migration checks passed on its candidate SHA, but it is not merged or package-accepted; legal-source and statutory controls remain. PR #46 is not an implementation or certificate.

### Cross-cutting architecture and release boundary

The approved technology and ERP-owned agent platform apply across all WPs; WP-15 owns detailed runtime integration, not exclusive responsibility. Keep Angular 22 / TypeScript 6 / Node 26; Laravel 13 / PHP 8.5; PostgreSQL 18 with forced RLS; Redis 8.2; isolated Python 3.15; Docker/Compose v2; versioned OpenAPI 3.1/JSON Schema; outbox/inbox; provider-neutral private storage. No hard-coded host/domain/localhost/vendor dependency. No direct model/provider DB access, self-authorization, unrestricted tool execution or agent-initiated consequential business action.

Full E2E-001–008, AT-REL-001–012, security/penetration, measured NFR/load/soak, migration recovery, backup/restore/DR, installer reproducibility, signed SBOM/provenance, staging/UAT and required human/legal/business approvals remain release gates. No production GitHub Release or deployment is established at this snapshot. The known main-only malformed/conflicting migration 000038 remains a separate promotion/reconciliation issue; do not combine it into delivery without the governed migration-history check.

---

## Current authoritative snapshot — 30 November 2026

**Canonical delivery head:** `1c3f55a3d565d91d3e8692ca32e6f8036a6259d8` (`delivery/autonomous-wp-01-16`).
**PR #43 guard head:** `0611af9fa205cc62e3703f55e68233433efec848` on `work/wp16-cap030-migration-static-guard-2026-11-30`.
**Exact-head migration static guard:** [#46336923904](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46336923904) — PASS; 25 regression tests and the actual 45-file migration inventory passed (0 errors, one approved 000009 warning).
**Exact-head ERP CI:** [#46336923888](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46336923888) — PASS; PostgreSQL 18 upgrade from 000032, restricted-role migrations, forced RLS, PHP formatting, backend and Angular checks passed.
**Exact-head WP-00–WP-16 verification:** [#46336923913](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46336923913) — PASS; 163 Laravel tests / 1,853 assertions, 42 Angular tests across 13 files, WP-00 and WP-01 source checks, and combined evidence artifact assembly.
**Exact schema evidence:** 138 tables, 2,000 columns, 2,682 constraints, 528 indexes, 475 foreign-key relationships and 134 forced-RLS tables; four global/framework relations remain review boundaries.
**Active CAP-030 engineering branch:** `work/wp16-cap030-migration-static-guard-2026-11-30`; the 8-file guard/documentation change is PR #43, currently draft and unmerged.
**Related active WP-01 work:** CAP-004 requirement-to-runtime traceability/build remains active. PR #40 is merged at `044f788bb02445845038a2ee654fc1d0db29acd8`; its 128-row candidate register is discovery evidence only, and the next implementation wave starts in WP-02.

- PR #39 is closed and merged. Its migration train 000033–000042 is integrated into delivery at merge SHA `56a0b93d900f1805d8826dd15896e45cc70a2119`; the later delivery head also contains migration 000043 for route-condition evidence.
- Delivery currently contains 45 PHP migration files. The only approved historical duplicate is the exact two-file sequence 000009 pair. Both filenames are immutable and must remain in the baseline.
- `main` remains at `4828ddcc772bd2e8606c6cae05383b054d1a6457` and contains a separate migration `2026_11_27_000038_repair_quality_inspection_review_state.php`, which is absent from delivery. Its SQL contains malformed lone-dollar delimiters. Combining it with delivery would create a duplicate 000038 sequence/name and a migration that cannot execute. Do not copy it into delivery or rename any already-integrated delivery migration.
- The migration static guard checks filename/calendar/sequence/name integrity, the immutable historical baseline and dollar-quoted SQL in PHP heredoc/nowdoc bodies. Its 25-case local regression suite passes. The 45-name delivery inventory has zero errors and one accepted 000009 warning; a simulated main+delivery filename preview reports the expected 000038 sequence and slug collisions.
- The GitHub migration-static workflow has passed on the exact PR #43 head. The ERP CI and combined WP-00–WP-16 verification also passed on that exact SHA. PR #43 remains draft and unmerged pending final review and integration; its exact-head checks must be rerun after any source change.
- PR #1 remains open/draft and currently reports `mergeable_state=dirty`. Its base is `adca71a053290eb768987a7644d4b13c267cf2a9`; main has two later commits through `4828ddcc772bd2e8606c6cae05383b054d1a6457`. They affect `QualityInspectionReviewStateTest.php` and add the main-only malformed 000038 migration. Delivery's test has an additional tenant-membership fixture for inspector/reviewer; both test versions need a controlled merge resolution.
- The repository does not establish whether the main-only 000038 migration was applied in any external database. Before removing or replacing it during PR #1 reconciliation, verify each relevant database's migration history and release records. Do not assume it was or was not applied.
- PR #1 must remain unmerged while conflicts and the migration-history question are unresolved. Once mergeability is restored, the new main-targeted static workflow must execute against its merge preview and reject the duplicate 000038 sequence/name or malformed SQL until reconciled.
- CAP-030 remains open for forward-recovery/restore rehearsal and final cross-branch reconciliation. CAP-004 remains active; all 128 R3 implementation statuses remain `not_started`, and the 120 legacy GAR identifiers remain distinct.

This snapshot supersedes the historical status summary below. Package definitions, fixed WP-00–WP-16 order, technology/agent platform standard and human-only production/legal approval boundaries are unchanged.

**Project:** Modern Garment End-to-End Addis ERP  
**Canonical integration branch:** `delivery/autonomous-wp-01-16`  
**Current CAP-030 work branch:** `work/wp16-cap030-migration-static-guard-2026-11-30`  
**Execution authority:** Product Owner accepted WP-00 and expressly delegated autonomous sequential delivery and routine in-scope package decisions on 22 November 2026.  
**Rule:** This ledger records actual evidence, not planned completion. A package is internally accepted only where its specified output exists and its definition of done has been assessed. A documented design is not an implemented or tested application.

## Historical overall status (superseded by the authoritative snapshot above)

- Product goal and scope: unchanged; the full garment/apparel operating-system ambition remains the baseline.
- Package sequence: fixed WP-00 through WP-16; WP-00 owner acceptance and autonomous sequential execution authorization recorded on 22 November 2026.
- Application/runtime status: latest merged, exact-head CI-verified integration is `bd41c83e141835db3c0f03ac8d711096728a07b4` (PR #9). WP-03 now includes CI-verified domain-role revocation/effective-date protections, owner succession/safe-leave foundations, platform authority separation, tenant lifecycle and entitlement APIs. PR #11 has now added and verified the immutable `PLATFORM_TENANT_REGISTER_VIEWED` event for PLATFORM_ADMIN and PLATFORM_SUPPORT reads. WP-03, WP-04 and WP-05 remain in progress; WP-06–WP-15 candidate code is present but each package remains PARTIAL until complete workflow, frontend, integration and acceptance requirements are proved.
- WP-04 remains IN PROGRESS. CAP-031 (conditional initiative approval fulfillment / INI-004 sub-workflow) is verified for integration on exact candidate SHA `8c89a607204403b1f34d44540b84025b53a2d9f9`; PR #53 is pending merge and post-merge destination verification. Its exact-head combined, tenant-security and migration-static workflows passed; see the CAP-031 evidence receipt. This does not accept all of INI-004 or WP-04. CRM/party lifecycle, the remaining INI-001–005 scenarios, customer/market feedback and sell-through, range/channel scenarios, forecast/OTB/pricing lineage and initiative-to-sale E2E remain open. CAP-014 stays separate.
- WP-05 is IN PROGRESS: versioned product briefs, independent acceptance decisions, exact source-revision-pinned styles and append-only design revision history are implemented. CAD/2D/3D integration, governed asset storage, pattern/grading, measurement, samples/fit, technical packs, BOM, costing and product release are outstanding.
- WP-06–WP-15: candidate runtime slices have been merged by PR #5; they are not package-complete. See the row-level evidence and limitations below.
- WP-16: current implemented-slice branch CI passes, but full E2E-001–E2E-008, security/performance hardening, restore rehearsal, staging/UAT and production release are NOT COMPLETE.
- `main` remains unchanged. PRs #5 and #9 are merged into the canonical delivery branch; PR #1 remains draft/open against `main` for final WP-16 production release promotion.

## Package ledger

| WP | Package | Status | Verified output | Evidence / limitation |
|---|---|---|---|---|
| WP-00 | Governance, baseline and control | OWNER BASELINE ACCEPTED; CAP-001 CLOSED; CAP-002 STRUCTURAL ID RECONCILIATION INTEGRATED; CAP-003 CLOSED / VERIFIED / MERGED (PR #34 implementation + PR #35 final handover) | Governance register: 13 decisions, 8 assumptions, 12 risks, 6 bounded exceptions; mandatory validator and combined-WP CI gate. | PR #35 exact head `93a3251c508b6d429b4a4609c043548dbc244854` merged at delivery `3f647c6936e335fa4dc42c47f288370f5910fb33`, same tree `7636241306cff9cfb8106e5ca775cefffbe2750e`; ERP #46164703050, combined WP #46164703040, WP-01 source #46164703071 all PASS. WP-00 validator 6/6; 7/7 source pins; WP-01 20/20 tests and 17/17 strict audits. CAP-002 semantic/identity review is COMPLETE (231/231 edge dispositions; 230 supported; one false PER-001/GAR-OPS-007 link rejected; both records separately task-mapped); CAP-004 remains dependency-held pending implementation/source/test traceability. |
| WP-01 | Requirements inventory and traceability | R3 SOURCE VERIFIED; CAP-002 STRUCTURAL AND SEMANTIC IDENTITY RECONCILIATION COMPLETE; CAP-004 IMPLEMENTATION TRACE OPEN | R3 preserves 128 requirements / 24 bounded contexts / 45 source mappings; legacy catalogue preserves all 120 GAR IDs. All 231 candidate relationships now have item-level decisions: 230 supported scope/dependency links and one false PER-001/GAR-OPS-007 link rejected. Two unmatched requirements have distinct WP-10 execution tasks. No exact equivalence, supersession, retirement or implementation status change is asserted. | Source-pinned full-text semantic review register, inverse 128/120 registers, 2 standalone addition records, validator, regression test and exact-head workflow evidence on branch `work/wp01-cap-002-semantic-review-2026-11-29`. CAP-004 now traces every accepted requirement to actual source/migration/API/UI/event/test/runbook and builds remaining capability. |
| WP-02 | Ethiopia legal-source verification | INTERNALLY ACCEPTED — SOURCE REGISTER | Official-source mapping, Gazette/catalogue reconciliation, 10 legal holds, activation checklist | `docs/localization/ethiopia-legal-regulatory-register.md`; commit `a859110ff0e177b211c6e210e3bcce28dc0bb207`; not legal opinion or statutory calculator; local professional sign-off still required |
| WP-03 | Enterprise, tenant, org, site and identity foundation | PARTIAL FOUNDATION — PR #9 PLATFORM/LIFECYCLE INTEGRATION CI VERIFIED; PACKAGE HANDOVER OPEN | Tenant provisioning/context, authenticated tenant selection, membership/invitation APIs, legal entities/sites/nodes/licensing, tenant domain-role lifecycle, membership-to-role revocation, effective-date overlap guards, single-active-owner invariant and owner succession/controlled leave are implemented foundations. PR #9 adds global PLATFORM_ADMIN/PLATFORM_SUPPORT separation, ACTIVE/SUSPENDED/CLOSED lifecycle and tenant entitlement APIs with fail-closed defaults. The existing Angular tenant/member foundation remains; invitation, domain-role, ownership and platform admin Angular journeys are incomplete. | PR #9 source SHA `f0688d04c9d9f28722a783086c7efd15500798a2` passed ERP CI [#45899259026](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/45899259026): **93 backend tests / 1,079 assertions**, **27 Angular tests / 7 files**, Composer/npm audits, Pint/syntax, PostgreSQL 18 migrations/forced RLS and production build. Combined WP-01–WP-16 run [#45899259071](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/45899259071) passed all four jobs, including WP-01 R3 integrity and artifact assembly; artifact ID `15154948146`, 739,862 bytes. PR #9 merged at `bd41c83e141835db3c0f03ac8d711096728a07b4`; destination push/PR CI runs [#45899593787](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/45899593787) and [#45899601895](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/45899601895) both passed. **Still open:** export/archive, retention/legal hold/recovery, two-person operator grant expiry/revocation, module-level entitlement enforcement, platform admin UI, effective-dated entity/site/department/warehouse/channel target authorization, MFA/OIDC/SSO, complete invitation/domain-role/ownership UI, installer/operator and rollback/deployment drills, full GAR-ENT/platform acceptance. `SCOPED` domain access remains fail-closed. No operator is seeded, no plan activated, no staging/UAT or live deployment. Follow-on `PLATFORM_TENANT_REGISTER_VIEWED` global read audit is verified in PR #11 on source `92d99588f10a281ef41ae87e27deeb1b6a31ff70`: ERP CI #45900565705 passed **93 backend tests / 1,081 assertions**; combined WP verification #45900565706 passed all four jobs; artifact ID `15155567006`, 741,391 bytes. |
| WP-04 | Initiative, market insight, brand, collection, range and merchandising | IN PROGRESS — CAP-031 conditional-approval sub-workflow VERIFIED FOR INTEGRATION on exact SHA 8c89a607204403b1f34d44540b84025b53a2d9f9; PR #53 merge and post-merge verification pending | Existing initiative/market insight, evidence policies, brand/season/collection, range/assortment, demand/OTB/pricing foundations remain. CAP-031 adds persisted conditions, owner evidence submission, independent reviewer verification/return, final approval and immutable history with Angular support. | PR #53; combined ERP #46500318458 PASS; tenant security #46500318442 PASS; migration static #46500318473 PASS. PostgreSQL 18 schema 140/2,029/2,728/539/486/136 forced-RLS; backend 168 tests/1,965 assertions; Angular tests/build and WP-00/WP-01 checks pass. Remaining: full INI-001–005 and AT-INI-001–005 acceptance, CRM/party lifecycle, customer/market feedback and sell-through, forecast/OTB/pricing lineage, all channel/range scenarios and initiative-to-sale E2E. CAP-014 remains separate. |
| WP-05 | Design studio and product development | IN PROGRESS — MEASUREMENT/PATTERN FOUNDATION CI VERIFIED; FULL PLM NOT ACCEPTED | **Implemented:** versioned product briefs with frozen-range and approved-brand/collection gate, independent owner/admin approval, immutable snapshots/decisions; style revisions pinned to accepted brief; measurement specs with ordered sizes/points/units/nominals/asymmetric tolerances and approval; pattern sets/revisions/pieces/material/grain/seam allowance/counts; grade rules tied to approved measurements, adjacent sizes/tolerance and required coverage; sample/fit base workflows and UI are partial. **Remaining:** creative assets and rights-controlled storage, CAD/2D/3D adapters, sample requests and material issue/return, physical sample-room execution and fit sessions, corrective revisions, full tech pack and care/label/pack specs, BOM/consumption/wastage/substitutions, costing/FX/approval, engineering changes, immutable technical/commercial release/supersession. | Latest integrated CI [run 45041301664](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/45041301664), `8310e7ad17304b23ba55b198006ec14c55256ac8`: 48 backend tests / 656 assertions and 27 Angular tests / 7 files plus restricted migrations, audits, PHP checks and frontend build passed. Shared integration evidence does not equal WP05 package acceptance. WP05 remains IN PROGRESS. |
| WP-06 | IE, method/time study, SAM/SMV and capacity | PARTIAL CANDIDATE IMPLEMENTATION — PACKAGE ACCEPTANCE OPEN | Effective-dated IE standards, work centres, shifts, capacity slots, production-plan versions, worker skills and assignments. | Candidate services/controllers/migrations/routes integrated by PR #5; exact-head CI passed. **Open:** full API/UI journey, capacity overlap and line-balance acceptance, calibrated site time studies/SAM, qualification checks and factory UAT. |
| WP-07 | Procurement, suppliers and materials | PARTIAL CANDIDATE IMPLEMENTATION — PACKAGE ACCEPTANCE OPEN | Supplier qualification, sourcing/quotes/PO/receipts, material lots, separate fabric rolls/trim lots, append-only stock ledger and receipt genealogy foundations. | Candidate sourcing/inventory services, controllers and migrations integrated by PR #5; exact-head CI passed. **Open:** AP/3-way match, service receipt, import/customs/landed-cost workflow, supplier acceptance and complete receipt/return reconciliation. No supplier/customs transaction executed. |
| WP-08 | Department SOP and route framework | PARTIAL CANDIDATE IMPLEMENTATION — PACKAGE ACCEPTANCE OPEN | Versioned conditional route steps, predecessors, optional/subcontract operations and quality-gate foundations. | Candidate manufacturing services/controllers/migrations integrated by PR #5; exact-head CI passed. **Open:** route-condition engine, full SOP/work-instruction catalogue/acknowledgement, deviations/rework and complete cross-department route tests. |
| WP-09 | Departmental manufacturing execution | PARTIAL CANDIDATE IMPLEMENTATION — PACKAGE ACCEPTANCE OPEN | Material issue/return/consumption ledgers, lot genealogy and initial MES production-order/operation event foundations. | Candidate inventory/manufacturing services/controllers/migrations integrated by PR #5; exact-head CI passed. **Open:** cutting/trim/print/embroidery/WIP/sewing/wash/finishing/packing workflows, yield/scrap and bundle reconciliation, subcontract custody and factory production UAT. |
| WP-10 | Production planning, skills and improvement | PARTIAL CANDIDATE IMPLEMENTATION — PACKAGE ACCEPTANCE OPEN | Existing production-order snapshots, operation queues, MES events, skill-checked starts, output/defect/downtime, line planning and workforce foundations. Approved task `PROD-WP10-005` covers daily improvement, 5S/Kaizen and effectiveness; new task `PROD-WP10-007` separately covers individual performance, coaching and succession mapped from PER-001. | Candidate services/migrations exist; full API/UI journeys, individual performance lifecycle, concurrency, line balancing, target/SAM calibration, device integration and factory UAT remain to implement and verify. |
| WP-11 | Quality, compliance and HSE | PARTIAL CANDIDATE IMPLEMENTATION — PACKAGE ACCEPTANCE OPEN | Inspection/defect/nonconformance/disposition/CAPA/effectiveness review and quality-release foundations. | Candidate quality service/controllers/migrations integrated by PR #5; exact-head CI passed. **Open:** approved customer/style sampling rules, buyer AQL/inspection plans, full defect/rework tests, site permits/HSE validation and independent quality UAT. |
| WP-12 | WMS, distribution and channel commerce | PARTIAL CANDIDATE IMPLEMENTATION — PACKAGE ACCEPTANCE OPEN | Finished-goods lots, location-aware reservations, customer credit decision evidence, order/shipment/dispatch foundations. | Candidate distribution services/controllers/migrations integrated by PR #5; exact-head CI passed. **Open:** returns/claims, POS/e-commerce/marketplace, ATP and full DC/branch flows, scan/offline reconciliation and live fulfilment/payment connectors. |
| WP-13 | Finance, accounting, treasury and tax | PARTIAL CANDIDATE IMPLEMENTATION — PACKAGE ACCEPTANCE OPEN | Accounts/periods, balanced journals, separate posting records and reversal foundations. | Candidate finance services/controllers/migrations integrated by PR #5; exact-head CI passed. **Open:** AP/AR/cash/bank subledgers, costing/valuation, reconciliation/close, current VAT/withholding/FX/customs rules, bank integration and accounting UAT. No posting/payment/statutory activation. |
| WP-14 | HR, payroll, pension and compensation | PARTIAL CANDIDATE IMPLEMENTATION — PACKAGE ACCEPTANCE OPEN | Versioned statutory-rule registry and payroll calculation drafts with professional approval boundary. | Candidate finance/payroll service/controller/migration integrated by PR #5; exact-head CI passed. **Open:** current official Ethiopian law/tax/pension reconciliation and qualified review, complete employee/time/leave/benefits lifecycle, statutory payroll subledger and bank/statutory filing. No real payroll executed or rules activated. |
| WP-15 | Analytics, integrations and intelligent operations | PARTIAL CANDIDATE IMPLEMENTATION — PACKAGE ACCEPTANCE OPEN | Document storage/extraction staging/review, integration outbox/retries, device scan intake/resolution, agent run/action proposal/approval audit foundations. | Candidate integration/agent services/controllers/migrations integrated by PR #5; exact-head CI passed. **Open:** provider/runtime connections, background workers, live ERP connectors, semantic KPI/control tower/forecasting, operational agent rollout and safety/effectiveness evaluation. |
| WP-16 | E2E acceptance, reliability and release | COMPONENT CI VERIFIED — FULL E2E / PRODUCTION GATES OPEN | The latest integrated platform-lifecycle increment, PR #9 merge `bd41c83e141835db3c0f03ac8d711096728a07b4`, passed ERP CI #45899259026 and combined WP verification #45899259071; delivery-branch push/PR CI #45899593787 and #45899601895 also passed. | Artifact `modern-garment-addis-erp-wp01-wp16-candidate`, ID `15154948146`, 739,862 bytes. Full E2E-001..008, workflow exception matrix, independent penetration/security review, concurrency/load/soak, backup/restore/DR/rollback, staging/UAT, signed installer/image, statutory/business sign-offs and production deployment remain outstanding. PR #1 remains draft/open against `main`; no production release is claimed. |

## Evidence status vocabulary

- **ACCEPTED — OWNER:** explicit Product Owner acceptance was recorded.
- **INTERNALLY ACCEPTED:** package output is complete against its scope and self-reviewed under owner delegation.
- **DESIGN COMPLETED — IMPLEMENTATION PENDING:** target specification/architecture exists; runtime code and tests are not yet delivered.
- **IMPLEMENTED — NOT VERIFIED:** code exists but build/test or acceptance evidence is not established.
- **BLOCKED:** a specific dependency or human-only approval prevents that action; independent safe work must continue.
- **NOT RUN:** command/test/verification was not executed.
- **PASS / FAIL:** only for actually executed checks, with command/run reference.

## Human-only release and legal boundaries

Owner delegation authorizes routine product and engineering decisions; it does not fabricate customer-specific facts or credentials. Actual statutory rule activation, customer tax/payroll interpretation, payroll remittance, bank/payment execution, destructive production-data changes, protected secret disclosure, and high-impact production deployment remain subject to the accountable human or qualified professional. Design and non-production implementation should proceed without waiting for those later operational approvals.

## Verified integrated CI checkpoint — 22 November 2026

- Execution branch: `delivery/autonomous-wp-01-16`; PR [#1](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/pull/1) remains **DRAFT / OPEN / UNMERGED** against `main`.
- Verified commit: `8310e7ad17304b23ba55b198006ec14c55256ac8`.
- GitHub Actions [run 45041301664](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/45041301664): all 3 required jobs PASSED (Laravel/PostgreSQL, Angular, dependency lockfile reconciliation).
- Backend: **48 PHPUnit tests / 656 assertions passed**; Composer validation/audit, PHP Pint and syntax checks, PostgreSQL 18 migrations under restricted `erp_migrator`, forced RLS and restricted column-level runtime grants passed.
- Frontend: **27 Angular/Vitest tests across 7 files passed**; npm audit and Angular production build passed.
- WP04 account-specific terms: wholesale/reseller assortments are tied to a published price-list version matching tenant, brand, channel, account, market and complete effective period. Terms are separate immutable versions; submitted versions require a different OWNER/ADMIN to approve/reject. Approved account periods cannot overlap. Contract/payment/delivery/returns values are references only; no order, contract, invoice, settlement or payment is executed.
- Directly exercised acceptance cases include AT-MER-006 (wholesale/reseller price-list and account-terms separation, wrong-channel price-list rejection, independent approval, overlap rejection and immutable content), AT-MER-011 (own-retail legal hold), AT-MER-013 (scoped administrator grants) and AT-MER-014 (market-insight event deduplication). Full AT-MER-001..014 sign-off is not complete; AT-MER-008 requires WP12 actual commerce/returns and remains NOT RUN.
- WP03/WP04/WP05 are still in progress or partial. WP06–WP15 still require implementation and acceptance against their governed designs. Current CI verifies only code present in this commit; it is not the complete ERP acceptance run.
- No staging/UAT, production deployment, live licence activation, live channel connector, payroll/finance execution, independent security review, performance/load test, backup/restore or rollback rehearsal, full E2E-001..008 acceptance, merge to `main` or GitHub release has occurred.
## Latest exact-SHA delivery checkpoint — 24 November 2026

- Execution branch: `delivery/autonomous-wp-01-16`; verified commit: `5331468d335350ec68b99417b06989b3c3823581`.
- GitHub Actions [run #659](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/45406572060): all required jobs passed (Laravel/PostgreSQL tenant security, Angular 22 frontend, dependency lockfile reconciliation).
- Backend: **62 tests / 705 assertions**; the run includes the tenant provisioning and membership-lifecycle feature tests, fail-closed security-definer check, restricted PostgreSQL 18 migrations, PHP Pint/syntax, Composer audit.
- Frontend: **27 tests across 7 files**, npm audit and production build passed.
- This verifies the executable slices present at the cited commit. It does not accept WP-03 as a complete package or satisfy WP-16 full E2E/security/performance/recovery/staging/UAT/release gates.

## Next execution

Continue **WP-03** until its remaining identity/invitation, tenant lifecycle, owner succession/leave, effective-dated role/scope, MFA/OIDC/SSO, platform admin/entitlements, complete acceptance matrix and installer/operator/deployment handover requirements are implemented and verified. Do not begin WP-04 as the current package execution checkpoint until WP-03's full definition of done and numbered handover pass. Maintain the fixed WP order. Each domain slice includes migrations/schema, backend policies/commands, Angular task workflows, audit/events, unit/integration/API/UI tests and evidence. Never mark a package complete until its full approved scope and handover definition of done are met.

## Owner-directed product clarification — Miret and current Angular adoption (26 November 2026)

The Product Owner has directed that the approved garment operating-system goal be interpreted through the four connected Miret pillars: product identity/integrity, quality at source, industrial/business efficiency, and modern technology/optimization. This is a cross-cutting clarification to the existing WP-00–WP-16 scope and not a new package, package merge, package reorder or automatic acceptance of implementation.

The canonical model and acceptance journeys are documented in docs/product/miret-system-operating-model.md. Current Angular features and their maturity/adoption limits are recorded in docs/architecture/angular-current-capabilities-and-adoption-standard.md. WP-06/WP-10/WP-11/WP-12/WP-15/WP-16 have explicit links to the Miret contract. Existing package statuses above remain unchanged: a design document is not a tested runtime feature, a CI job is not factory/store acceptance, and an agent prototype is not authority to approve or post a transaction.

Official standard snapshots (ISO 9001:2026, ISO 2859-1:2026, ISO/IEC 17025:2017 and AATCC 2026 Volume 101) are sources for the standards registry, not a blanket certification or a substitute for buyer/product/market and qualified local approval. The Miret document deliberately does not set a global AQL or factory target.


## Superseding exact delivery checkpoint — 26 November 2026

- PR [#5](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/pull/5) **MERGED** into `delivery/autonomous-wp-01-16` at `6bd8990d434d3cbc9f51e58489cc76fb240a83b6`. The repeated owner-acceptance/draft hold is superseded by the 26 November standing delivery amendment.
- Exact candidate source SHA `dbd01b56510e87beebfac454ae49723bfbf5c633` passed all four jobs of [#45891155076](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/45891155076): backend migrations/RLS and 78 tests/967 assertions, Angular 27 tests/7 files/build, WP-01 R3 source package and final artifact assembly.
- The merge commit passed destination push and PR CI [#45891439094](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/45891439094) and [#45891445136](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/45891445136).
- Default `main` remains unchanged. PR #1 remains the final WP-16 production promotion path.
- Active package remains **WP-03**. The parallel implementation branch is `work/wp03-identity-platform-completion-2026-11-26`; ChatGPT's isolated continuation branch is `agent/chatgpt-wp03-continuation-2026-11-27`. The exact application file map is `docs/architecture/application-folder-code-map.md`.
- The current source tree contains candidate code for WP-06–WP-15 but those rows are marked PARTIAL / PACKAGE ACCEPTANCE OPEN. Do not skip the fixed WP sequence or report a design/candidate foundation as a completed package.
- The WP-01 R3 package declares 128 records, while the visible requirements markdown has 120 GAR rows; reconcile the eight-record delta and ID mapping. All 128 package status values are `not_started` in that artifact; WP-01 source verification is not proof of application implementation.

## WP-03 task-level continuation

Requirements currently assigned to WP-03 include GAR-ENT-001..010 plus platform foundation requirements in the traceability matrix. Current source/tests prove foundations for tenant provisioning/context, membership/invitation lifecycle, RLS and a tenant-wide domain role. They do not yet prove complete organization/identity acceptance.

Next work must close and evidence: (1) tenant activation/suspension/closure/export/retention/recovery; (2) owner transfer/succession/leave and last-owner concurrency; (3) effective-dated entity/site/department/warehouse/channel roles tied to real scope records and enforced on target resources; (4) MFA/OIDC/SSO and refresh/session lifecycle; (5) platform entitlements separated from tenant roles; (6) full invitation/domain-role administration Angular journeys; (7) installer/operator/secrets/recovery/rollback/deployment runbook; and (8) executable acceptance evidence for every WP-03 requirement. `TenantDomainRoleAssignmentService` currently writes TENANT scope only, and `DomainCapabilityAuthorizer` explicitly denies scoped members until a specific target-scope check is implemented; preserve this fail-closed behavior.


## Latest verified WP-03 owner-succession increment — 26 November 2026

- Working branch: `work/wp03-identity-platform-completion-2026-11-26`; PR [#7](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/pull/7) **MERGED** into `delivery/autonomous-wp-01-16`.
- Exact candidate source SHA: `7d8d3cc8d94c7cb3e763a7b1174030315bd11382`; merge commit: `f7516de080c24ecd71ce599820e91f8f03ebab56`.
- Combined WP verification [#45896122613](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/45896122613) passed all four jobs: migration/RLS, PHP Pint and syntax, **86 backend tests / 1,026 assertions**, Angular **27 tests / 7 files** and production build, WP-01 R3 source checks and final candidate artifact assembly.
- General ERP CI [#45896122644](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/45896122644) passed on the same exact source SHA.
- Artifact `modern-garment-addis-erp-wp01-wp16-candidate`, ID `15154530114`, 726,099 bytes, expires 24 February 2027.
- The new database invariant requires exactly one active OWNER per tenant at transaction commit and tenant provisioning. Ownership transfer is serialized and audited; voluntary leave refuses OWNER until transfer. These are implemented foundation scenarios; full tenant lifecycle and enterprise identity acceptance remain open.
- Delivery-branch post-merge CI [#45896477349](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/45896477349) completed **SUCCESS** on `f7516de080c24ecd9f51e58489cc76fb240a83b6`.


## Latest WP-03 platform lifecycle/entitlement integration — 27 November 2026

- PR #9 from `agent/chatgpt-wp03-continuation-2026-11-27` is **MERGED** into `delivery/autonomous-wp-01-16` at `bd41c83e141835db3c0f03ac8d711096728a07b4`.
- Migration `backend/database/migrations/2026_11_26_000032_add_platform_entitlements_and_tenant_lifecycle.php` creates platform operator grants, tenant entitlements and append-only global platform audit; adds fail-closed ACTIVE/SUSPENDED/CLOSED lifecycle and read/write functions with restricted runtime privileges.
- Laravel service/controller/routes: `backend/app/Services/PlatformAdministrationService.php`, `backend/app/Http/Controllers/Enterprise/PlatformAdministrationController.php`, `TenantEntitlementController.php`, and `backend/routes/domain-api.php`. Platform endpoints use global authenticated identity; tenant entitlement reads use tenant context.
- No PLATFORM_ADMIN or PLATFORM_SUPPORT identity is seeded. Initial grants remain a two-person DBA-controlled bootstrap. No commercial plan is activated, and no complete module-level entitlement enforcement or platform Angular UI is claimed.
- Exact source SHA `f0688d04c9d9f28722a783086c7efd15500798a2` passed ERP CI [#45899259026](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/45899259026) (**93 backend tests / 1,079 assertions; 27 Angular tests / 7 files**), combined WP verification [#45899259071](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/45899259071) (all four jobs passed) and artifact assembly (ID `15154948146`). Delivery post-merge CI #45899593787 and #45899601895 also passed on `bd41c83`.
- **Follow-on candidate:** the current isolated branch adds immutable `PLATFORM_TENANT_REGISTER_VIEWED` events to global tenant-directory reads for both PLATFORM_ADMIN and read-only PLATFORM_SUPPORT; matching assertions are added to `PlatformAdministrationTest.php`. Candidate head is `e466ecc15de889c59c6b5280686114372ad1b79b`; its PHP formatter passed on intermediate source commits, but full exact-head ERP/WP CI remains pending.
- **Status:** platform lifecycle/entitlement foundation is integrated and technically verified; WP-03 remains PARTIAL. Export/archive, retention/legal hold/recovery, operator grant expiry/revocation, module entitlement enforcement, target-record scopes, MFA/SSO, admin/operator UI and full WP-03 acceptance remain open.


## Superseding corrective-action execution checkpoint — 28 November 2026

The Product Owner has directed execution of CAP-001 through CAP-030 in the dependency order recorded in the master audit. This corrective-action wave overlays, and does not replace or reorder, the approved WP-00–WP-16 sequence. The initial Wave 0 control work remains within WP-00/WP-01.

- **Canonical delivery baseline:** `delivery/autonomous-wp-01-16` at `3438ab47240c10ce5ea5f1f772c1570cc2191134`. The exact delivery ERP CI run [#46086017090](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46086017090) passed all three jobs (Laravel/PostgreSQL, Angular and lockfile reconciliation).
- **Default branch:** `main` at `adca71a053290eb768987a7644d4b13c267cf2a9`; it remains unchanged. No canonical delivery merge or production promotion is performed by this CAP-001 documentation update.
- **Active work branch:** `work/wp00-cap-001-evidence-ledger-2026-11-28`, created from exact delivery SHA `3438ab47240c10ce5ea5f1f772c1570cc2191134`.
- **Master audit:** PR [#30](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/pull/30), exact audit head `12707a51a76c51110d07e9d4375eac1c2ec37d60`. Its ERP CI [#46122655184](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46122655184) and configured WP/component verification [#46122655071](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46122655071) both passed on that audit head. These are audit-document checks, not proof that all 125 tasks, 30 CAPs or E2E-001–008 are complete.
- **Current CAP status (supersedes earlier historical rows):** CAP-001 CLOSED; CAP-002 CLOSED by PR #37 (231/231 semantic dispositions); CAP-003 CLOSED / VERIFIED / MERGED; CAP-004 IN PROGRESS (requirement-to-runtime crosswalk); CAP-030 IN PROGRESS (migrations 000033–000041 consolidated; upgrade/recovery and delivery integration remain).
- **Branch and PR inventory:** all 16 open PRs, their exact heads/bases, mergeability, candidate status and branch ancestry are recorded in `docs/audit/corrective-action-execution-ledger-2026-11-28.md`. In particular, PR #13, #20, #23 and #27 are stale/diverged against the current delivery base; PR #29 is current-base but remains unmerged.
- **Migration control (current):** PR #39 consolidates migration 000033 org masters, 000034 operator lifecycle, 000035 scope controls, 000036 identity-function isolation, 000037 agent/device grants, 000038 quality review, 000039 statutory source document, 000040 payroll-line hash and 000041 payroll-line immutability. Fresh PG18 migrations, RLS checks and backend tests pass; upgrade from 000032 and forward-recovery/restore remain.
- **PR #1 merge-preview distinction (updated 29 November 2026):** ERP CI #46192676906 checked synthetic merge `c8eb2933a1749b267e504b34c62b374e718730b4` (delivery `3f647c6936e335fa4dc42c47f288370f5910fb33` into the main-side tree at `4828ddcc772bd2e8606c6cae05383b054d1a6457`), and Pint reported one style issue in `backend/tests/Feature/QualityInspectionReviewStateTest.php`; the WP-11 test and paired migration 000038 exist on main but are absent from canonical delivery. This is not a failed CI run on delivery; it is a promotion-preview-only WP-11/CAP-021 finding, and candidate migration integration remains gated by CAP-030.
- **Candidate evidence:** PR #29 head `c716757e3b0fe091b2e6223b416237d32e455c8e` passed ERP CI #46089028046 and component/WP-01 verification #46089027993; PR #27 head `b6e5486324e0eca18c065b253d1640ea7e6f2416` passed ERP CI #46080661268 and component/WP-01 verification #46080661241. These results remain candidate-only because neither PR is integrated; outstanding acceptance and CAP-030 migration sequencing remain mandatory.
- **Handover artifacts:** the master CAP ledger is the controlling action/status register. WP-00 source map now links it and PR #30. WP-03/WP-11/WP-14/WP-15/WP-16 source maps are updated with exact candidate and workflow status. Full definitions and exit criteria remain in the master audit.

### CAP-001 close rule

Close CAP-001 only after the final working PR head has passed ERP CI and the configured WP/component/source verification on that exact SHA; the PR and run IDs are recorded in the CAP ledger and this handover; all source-map references point to the exact active branches; and the refreshed inventory matches the same observation. Then begin CAP-002 (the 128 R3 ↔ 120 GAR reconciliation). No WP status or product requirement is changed by this checkpoint.


### CAP-001 exact candidate verification — 28 November 2026

PR [#31](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/pull/31) candidate head `31fc6068e29200651c42db75d996e7b4187e6933` passed ERP CI [#46131204323](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46131204323) and configured WP verification [#46131204313](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46131204313). Both include successful PHP formatting, PostgreSQL 18 migration/RLS, 93 Laravel tests / 1,081 assertions, 27 Angular tests across 7 files and production build; the combined WP workflow also passed WP-01 R3 source integrity and candidate artifact assembly. Artifact ID `15257646381`, SHA-256 `54c6468cc05e8a36204a372cbafc501702208cac298039448efdfd4ee1566a2c`. This evidence is exact-head-bound to 31fc only. A documentation-only evidence amendment is being retested at its own final head before PR merge; CAP-002 must not start until that recheck, delivery merge and post-merge CI succeed.

## Superseding CAP-001 / CAP-002 handover checkpoint — 28 November 2026

**CAP-001 closed:** PR [#31](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/pull/31) final head `c0175bded5113c4ec8b98b4589e641e310b57a0c` passed ERP CI [#46131518062](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46131518062) and configured WP verification [#46131518069](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46131518069). It merged into `delivery/autonomous-wp-01-16` at `217aa9848e1499617aeab76d77349f4bb1805066`; the merge tree is identical to the tested candidate tree. Changes were docs/evidence/handover only. The available workflow-run lookup exposes PR-triggered runs, so a separate delivery push-side run is not asserted. This supersedes older references to candidate head `31fc6068e29200651c42db75d996e7b4187e6933`.

**CAP-002 active:** branch `work/wp01-cap-002-requirement-crosswalk-2026-11-28`, based on delivery `217aa9848e1499617aeab76d77349f4bb1805066`. The draft candidate graph preserves 128 R3 IDs and 120 legacy GAR IDs with 231 candidate edges; all edges remain in draft review. Artifacts: `docs/requirements/wp01-r3-gar-crosswalk-2026-11-28.tsv.gz`, `docs/requirements/wp01-r3-gar-crosswalk-method-2026-11-28.md`, and `scripts/verify-wp01-r3-gar-crosswalk.mjs`, wired into the WP-01 source-package workflow. Local source-package evidence is 20/20 tests and 17 strict checks passed; crosswalk integrity passed locally. Exact PR-head checks remain pending; the relationship map remains a draft. All R3 implementation statuses remain `not_started`.

**Next gate:** execute CAP-004 requirement-to-runtime traceability and build each substantiated gap. CAP-002 is complete (231/231 dispositions); preserve the 128 R3 / 120 GAR inventories and 128 `not_started` implementation statuses.


## Superseding CAP-002 verification and integration checkpoint — 28 November 2026

**CAP-002 technical integration:** PR [#32](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/pull/32) is merged. The exact tested source and merge-tree identity, workflow runs and remaining acceptance boundary are recorded below.

PR #32 (CAP-002) merged to `delivery/autonomous-wp-01-16` at `bc442495df842f8fb06ae8b8d540145c69155023`. Tested candidate SHA: `6e8788be6849a78115ee138eb68a607cbaea1c03`; candidate and merge commits have the identical Git tree `404363a4c89638019a6379500d95da7a89481a95`. Exact-head ERP CI [#46154426395](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46154426395) passed (93 Laravel tests / 1,081 assertions; 27 Angular tests / 7 spec files; PostgreSQL migration/RLS, PHP quality and dependency checks passed). Exact-head combined WP verification [#46154426366](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46154426366) passed all four jobs, including WP-01 R3 source integrity, R3↔GAR validator and candidate artifact assembly. Dedicated WP-01 source package [#46154426369](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46154426369) passed source archive/checksum validation, 20/20 package tests and strict audits A01–A10/F01–F07.

**Acceptance boundary:** the automated graph validator proves record/ID coverage, source-WP allocation, acceptance-ID alignment, allowed graph shapes, retained legacy IDs and unchanged implementation/review states. It does not prove semantic equivalence. All 231 proposed associations remain `DRAFT_REVIEW_REQUIRED` until reviewed against the complete source requirement texts, actors, triggers, workflow, controls, evidence and acceptance boundaries. No R3 or GAR requirement may be retired, weakened or marked implemented from this graph alone. WP-01 remains open for semantic review; CAP-004 may proceed only after that mapping decision is recorded.

**Next dependency action:** CAP-002 semantic review in WP-01. CAP-003 is complete; CAP-004 remains held until all 231 candidate associations have recorded requirement-level dispositions.

## Superseding CAP-003 control and handover checkpoint — 28 November 2026

**Current canonical delivery baseline:** `delivery/autonomous-wp-01-16` at `3f647c6936e335fa4dc42c47f288370f5910fb33`. Current `main` is at `4828ddcc772bd2e8606c6cae05383b054d1a6457` and contains separate WP-11 candidate migration/test files not present in delivery; do not treat those as canonical integration. CAP-003 PRs updated delivery only.

**CAP-002 handover receipt:** PR #33 tested head 37d88f175fffb805d4de38d108045ab8e8859825 passed ERP CI #46162557764, combined WP verification #46162557766 and WP-01 R3 source verification #46162557765. It merged at 0a12c85cbfdc6a18c1bf1b67bf0e543e513b4374; candidate and merge tree 7a687a8954be0d9bf198ecee742f300f4e994439 are identical. The three exact-head workflows and the 93 Laravel tests / 1,081 assertions are evidence for the documented scope of those workflows, not for all 125 tasks.

**CAP-003 implementation and final handover:** PR #34 integrated the decision/assumption/risk/exception register, deterministic schema/source-pin validator, tests and required WP00 gate. PR #35 synchronized README, CAP ledger, WP-00/WP-01 source maps, governance register and handover register. PR #35 head `93a3251c508b6d429b4a4609c043548dbc244854` merged at `3f647c6936e335fa4dc42c47f288370f5910fb33` with identical tree `7636241306cff9cfb8106e5ca775cefffbe2750e`; exact ERP #46164703050, combined WP #46164703040 and WP-01 source #46164703071 all PASS. WP-00 6/6 tests and 7/7 pins; WP-01 20/20 tests and 17/17 strict audits. CAP-003 is CLOSED / VERIFIED / MERGED.

**Authority boundary:** routine in-scope engineering proceeds under the accepted delegation. Statutory/legal activation, real payroll/financial execution, destructive production-data operations, privileged production access and live production release remain subject to the specific qualified/accountable approvals. The register grants no blanket exception or waiver.

**Dependency:** CAP-002's 231 candidate R3↔GAR associations remain DRAFT_REVIEW_REQUIRED; semantic review is still OPEN. CAP-004 remains held until that review has a recorded requirement-level disposition. CAP-030 remains responsible for the collision-free, dependency-ordered migration train before candidate migration integration.

## CAP-003 final handover evidence — PR #34 implementation and PR #35 closeout merged — 29 November 2026

PR #34 tested head `e42db8d4347c01000ce1b189bcc80d10a7235330` merged into `delivery/autonomous-wp-01-16` at `56ff9a88906f0749e5dba9883d4293d2a305c1f8`; tested-head tree and merge tree are identical (`3a46fd213516ad91fb5f41b680a56cdfa827537e`). Exact-head ERP CI [#46164088400](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46164088400) PASS: 93 Laravel tests / 1,081 assertions; Angular 22 build PASS; 27 tests across 7 spec files PASS; PostgreSQL 18 controlled migrations, forced RLS, PHP formatting, route registration and backend integration checks PASS. Exact-head combined WP verification [#46164088349](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46164088349) PASS: all five jobs (Laravel, Angular, WP-01 source integrity, WP-00 governance and combined candidate assembly) succeeded. The WP-00 job ran 5/5 validator tests and reported 13 decisions, 8 assumptions, 12 risks, 6 bounded exceptions, 39 unique IDs and 7/7 source-blob hashes. Dedicated WP-01 source verification [#46164088337](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46164088337) PASS: 20/20 source-package tests, 17/17 strict audits, 128 R3 records, 45 mapping rows, 128 acceptance scenarios, all IDs retained and crosswalk validator pass (231 draft semantic associations preserved).

Combined workflow review-candidate artifact: ID `15270747713`, file `modern-garment-addis-erp-wp01-wp16-candidate.zip`, size 1,163,165 bytes, upload ZIP SHA-256 `1db1212e48178d8045a6eedd568688ffd7ee3660b172694975db5185e333d5af`. This is a review candidate, not a production release.

**WP-00 output:** 13 decisions, 8 assumptions, 12 risks and 6 bounded exceptions (39 unique IDs). Every decision has an accountable role; each risk and exception records affected WPs and source evidence; review/expiry triggers are explicit. The combined release-candidate workflow requires the WP-00 validator job.

**Engineering checks:** five governance validator tests passed; all seven source document Git blob hashes matched; backend 93 tests / 1,081 assertions; Angular 27 tests across seven files and production build passed; WP-01 source package 20 tests and 17 strict audits passed. Combined candidate assembly passed. The candidate artifact is available through the GitHub Actions run above and remains a review artifact rather than a release.

**Boundary and dependency:** no statutory, finance, payroll or live production approval is granted by CAP-003. The 231 CAP-002 associations remain `DRAFT_REVIEW_REQUIRED`; WP-01 semantic review is OPEN and CAP-004 remains held. PR #35 is merged and the WP-00/WP-01 handover is complete; the next dependency action is item-by-item CAP-002 semantic review.


## CAP-002 semantic/identity reconciliation closeout — 29 November 2026

**Working branch:** `work/wp01-cap-002-semantic-review-2026-11-29`  
**Source bundle:** GitHub Actions run #46194377223, artifact 15282609074; all seven source-bundle checksums verified.  
**Decision:** all 231 candidate R3↔GAR edges have one requirement-level disposition: 230 supported scope/dependency associations and one rejected unsupported pair (`PER-001` → `GAR-OPS-007`). The two requirements remain separate. The 128 R3 IDs and 120 legacy GAR IDs are all preserved; all R3 implementation statuses remain `not_started`; no exact equivalence, supersession or scope retirement is asserted.  
**Unmatched-record mapping:** `PER-001` → new `PROD-WP10-007`; `GAR-OPS-007` → existing `PROD-WP10-005`.  
**Result:** CAP-002 semantic/identity reconciliation is complete. CAP-004 remains open for requirement-to-implementation evidence, including actual source paths, schema/migrations, APIs, UI, events, tests, evidence and runbooks. The new WP-10 task is a scoped implementation task, not a claim of implementation acceptance.


## CAP-002 semantic/identity reconciliation closeout — 29 November 2026

**Working branch:** `work/wp01-cap-002-semantic-review-2026-11-29`  
**Source evidence:** immutable source bundle from run #46194377223, artifact 15282609074; all source pins retained.  
**Result:** 231/231 candidate edges dispositioned (230 supported; one false PER-001/GAR-OPS-007 edge rejected). Full source statement, actor, workflow, data, controls, acceptance and evidence are preserved in the edge register; inverse registers preserve all 128 R3 and 120 GAR IDs. PLT-002 and DWR-006 remain explicit additions. All R3 statuses remain not_started.  
**Task mapping:** PER-001 → PROD-WP10-007; GAR-OPS-007 → PROD-WP10-005. The requirements remain distinct.  
**Closeout:** CAP-002 semantic/identity reconciliation is complete. CAP-004 is ready for source-to-implementation traceability; no package completion is inferred from the mapping. No scope or sequence reduction is made.


## 29 November 2026 — CAP-002 integration and CAP-004 schema evidence build

**Canonical delivery update:** PR #37 was merged into delivery/autonomous-wp-01-16 at 79e77a21a72097f0fc985d413eb1a38929c7d6ae. The exact candidate head 262f702b361c63f8e1ae7bb858215e9ed6157c2f passed (1) WP-01 R3 source verification #46251305872, (2) ERP CI #46251305868 including Angular, PHP style/syntax, PostgreSQL migration/RLS and backend tests, and (3) combined WP-00–WP-16 verification #46251305913. CAP-002 is closed for the 231/231 semantic edge dispositions; all 128 R3 and 120 legacy GAR records remain preserved, all R3 implementation states remain not_started, and no exact-equivalence or scope-retirement claim was made.

**CAP-004 next engineering increment:** add a CLI-only erp:database-catalog exporter that introspects the actual migrated PostgreSQL 18 schema (tables, columns, constraints, foreign-key column mappings, indexes, RLS policies/flags and visible grants). Add PostgreSQL integration tests and publish the exact-SHA JSON catalog from both ERP CI and combined WP verification. The artifact describes the clean migrated schema at that tested commit; it is not a production database dump, a Prophecy connection, or proof of workflow completion. Approved requirements still need requirement-by-requirement mapping to services, APIs, Angular journeys, events, tests, evidence and runbooks. Planned columns/tables are not fabricated.

**CI attribution note:** push-triggered run #46252755767 was a pull_request check for PR #1 targeting main (base SHA adca71a053290eb768987a7644d4b13c267cf2a9), using delivery SHA 79e77a21a72097f0fc985d413eb1a38929c7d6ae as its head. Its PHP Pint failure references backend/tests/Feature/QualityInspectionReviewStateTest.php, which exists on main but not on the delivery tree. It is therefore a main-promotion merge-preview finding, not a defect in PR #37's delivery tree; do not copy that main-only test or candidate migrations into delivery to silence it. PR #1 remains draft pending its own migration/style reconciliation and final release qualification.


## 29 November 2026 — CAP-004 schema exporter exact-head acceptance evidence

PR #38 head `a2a4eb1cf6390cca98488bba40ac31154bf411b6` passed all three exact-head workflows before this final RLS-list hardening commit was prepared:
- ERP CI #46253753400 — PASS: PHP style/syntax, PostgreSQL 18 migration, schema export, 96 Laravel tests / 1,100 assertions, Angular tests and production build.
- Combined WP verification #46253753403 — PASS: WP-00 governance, WP-01 R3 source verification, Laravel/PostgreSQL/RLS, 96 tests / 1,100 assertions, Angular tests/build and combined candidate artifact.
- WP-01 source verification #46253753399 — PASS: R3/GAR package, semantic disposition checks and evidence bundle.

The actual schema catalog reported 134 tables, 1,943 columns, 2,595 constraints, 509 indexes and 456 foreign-key relationships. Exactly 130 tables had RLS enabled and forced. The four non-forced tables were `migrations`, `users`, `password_reset_tokens` and `personal_access_tokens`. The exporter now exposes the explicit unprotected-table names in its JSON summary, and the PostgreSQL integration test pins the expected list. The global identity/recovery/token tables are tracked as review-required boundaries rather than silently treated as approved exclusions.

The verified combined-workflow artifact was `postgresql-schema-catalog-ad816309b30f2ec05e3adbb3f69dde70b458d4e7` (artifact ID `15307072316`); the combined candidate artifact ID was `15307730043`. CAP-004 schema-evidence foundation is implemented; full requirement-to-service/API/Angular/events/tests/runbook mapping and identity-table security disposition remain open work.


## 29 November 2026 — WP-03 consolidated build on fresh canonical base

**Working branch:** `work/wp03-enterprise-org-migration-train-2026-11-29`  
**Canonical starting SHA:** `55deb5c00639aab42607decada2fd5dae2647c11`  
**Migration train:** `000033` organization masters → `000034` platform operator lifecycle → `000035` tenant scope mutation controls → `000036` app_control function isolation. Existing `000032` remains unchanged.

Build actions completed on the candidate branch:
- Ported four tenant-owned organization masters and Laravel API/controller/service.
- Registered all eight organization endpoints and four tenant access-scope endpoints within auth/token/tenant-context middleware.
- Ported platform operator request/independent approval/revocation APIs and tenant lifecycle/entitlement services.
- Ported Angular organization, platform-tenant and platform-operator workbenches; connected route/navigation and platform context handling.
- Added `pgsql_control` connection, local Docker role bootstrap and ERP/combined-WP CI setup for the separate app_control login.
- Added the 126-record pagination regression across all four organization registers.
- Added regression tests for control-role privilege isolation, scope mutations and operator lifecycle.
- Updated the WP-03 path map, acceptance matrix, security bootstrap runbook and migration collision disposition.

**Pending acceptance:** exact-head PHP style/syntax, clean PostgreSQL 18 migrations, forced RLS on new org tables, all Laravel tests, Angular tests/build, governance/source verification, PR review and post-merge delivery CI. No previous PR #13/#29 pass is reused for this merged candidate. Operator real-user bootstrap, SSO/MFA, legal hold/retention/export/recovery and concrete record-level SCOPED authorization remain open.


## 29 November 2026 — WP-03 migration-train candidate verification

PR #39 remains draft/unmerged. Source head `0b331c7a1d3103b01180baf28756bcbec9b1898a`; tested pull-request merge candidate `af24422cdba6c17ad5ab33b07323c91d9e59988f`; base `55deb5c00639aab42607decada2fd5dae2647c11`. ERP CI #46256648275 PASS; combined WP #46256648283 all five jobs PASS. Backend 126 tests / 1,418 assertions; Angular 40 tests / 12 files and production build PASS. Exact CI schema: 138 tables, 1,994 columns, 2,677 constraints, 528 indexes, 474 foreign-key relationships; 134 forced-RLS tables. Four non-forced tables: migrations, users, password_reset_tokens and personal_access_tokens. WP-01 source preserved 128 R3 / 120 legacy GAR / 231 semantic dispositions; all R3 implementation statuses remain not_started. Combined artifact ID 15308540179, SHA-256 9ecb4f81c8e89154c54e9d6fa4620da0317c43146517d587c5109dfb51d57c5d.

**Disposition:** candidate exact-CI PASS; WP-03 PARTIAL / OPEN. CAP-030 remains open pending delivery integration, upgrade/recovery proof and other migration-candidate reconciliation.


## 29 November 2026 — verified scoped-read increment (PR #39)

Current tested source head `6046d02b39390210717cea1eb03048780b503d45`, based on delivery `55deb5c00639aab42607decada2fd5dae2647c11`.

- ERP CI [#46261322276](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46261322276): PASS.
- Combined WP-00–WP-16 verification [#46261322312](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46261322312): all five jobs PASS, including candidate assembly.
- Laravel/PostgreSQL: 127 tests / 1,467 assertions PASS. The new `test_scoped_merchandising_reads_require_active_brand_and_market_grants_and_dashboard_fails_closed` passes.
- Angular 22 tests/build PASS; WP-00 governance and WP-01 R3 source-integrity jobs PASS.
- Exact clean PostgreSQL 18 catalog: 138 tables, 1,994 columns, 2,677 constraints, 528 indexes, 474 foreign keys; 134 tables RLS-enabled and forced. The schema register guard passed; four relations remain unforced and three global identity/recovery tables remain review-required.

**Implemented and tested:** active BRAND/MARKET READ/MANAGE filtering for brands, seasons, collections, range plans, range lines and assortment plans/lines; SITE filtering where a site is assigned; unbound brand and unmarketed season creation denied for scoped profiles; merchandising dashboard denied to scoped members until every KPI/queue is filterable. The range-freeze regression uses an independently assigned APPROVE member, preserving maker-checker separation.

**Still open:** entity, department, warehouse, channel and other record-level scopes; all remaining WP API/query paths and non-merchandising dashboards; end-to-end target-resource authorization coverage; MFA/OIDC/SSO, retention/legal hold/export/recovery, audit integrity, expiry jobs, operator bootstrap, browser/accessibility/load/concurrency/restore proof and migration upgrade/recovery. This scoped-read slice does not close WP-03 or CAP-030. PR #39 remains draft/unmerged.


## 29 November 2026 — consolidated corrective-action and exact-head verification receipt

**Active PR:** [#39](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/pull/39), branch `work/wp03-enterprise-org-migration-train-2026-11-29`, exact candidate head `7068f5853896df384fa892e509b4cac9ca829b27`, target `delivery/autonomous-wp-01-16`. PR #39 remains open/draft/mergeable; this is a candidate receipt, not a destination merge.

- ERP CI [#46263877381](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46263877381): PASS.
- Combined WP-00–WP-16 [#46263877375](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46263877375): all five jobs PASS, including candidate assembly.
- Backend: 153 tests / 1,827 assertions; Angular: 40 tests / 12 files and production build PASS; PHP Pint 160 files PASS.
- PostgreSQL 18.7 clean migrations, catalog and forced-RLS gate PASS: 138 tables, 1,997 columns, 2,679 constraints, 528 indexes, 475 foreign-key relationships; 134 tenant/domain tables RLS-enabled and forced. Four global/framework tables remain unforced; three identity/recovery tables remain review-required, not approved exemptions.
- Candidate artifact `15310663925`; schema artifact `15311272513`; WP-01 source artifact `15310149969`.
- Migration 000032 unchanged; 000033–000041 consolidated. Employee-master release and Ethiopian statutory activation remain false. No production migration or live payroll executed.

**Remaining sequence:** CAP-004 complete runtime traceability; all-endpoint entity/department/warehouse/channel authorization; MFA/SSO, operator bootstrap/expiry, audit integrity, retention/legal hold/export/recovery; full HR/HSE/quality/connector workflows; portable installer/SBOM/provenance; E2E-001–008, security, accessibility, load/concurrency, DR and staging/UAT; upgrade/restore rehearsal from 000032; merge PR #39, verify destination merge tree/SHA and run post-merge ERP/WP checks. Publish a GitHub Release only after every AT-REL gate and required human evidence is bound to the same tag SHA.

## 30 November 2026 — PR #39 merged and WP-01 CAP-004 continuation

PR #39 consolidated WP-03/WP-11/WP-14/WP-15/WP-16 corrective work. Exact tested head 3f1eef3a0a331666b4d44a02f9b32cfd3e97f8c5 merged to delivery/autonomous-wp-01-16 at 56a0b93d900f1805d8826dd15896e45cc70a2119. PR-head ERP CI #46325212471, combined WP-00–WP-16 #46325212473 and WP-01 source verification #46325212568 passed. The post-merge delivery ERP CI #46325531439 also passed. main remains unchanged at the then-observed 4828ddcc772bd2e8606c6cae05383b054d1a6457.
  
WP-01 CAP-004 is now the active engineering task on work/wp01-cap004-source-to-runtime-trace-2026-11-30, created from the verified delivery merge SHA. The 128-row R3 candidate register and assessment are in docs/requirements/wp01-r3-cap004-candidate-register-2026-11-30.csv and docs/audit/wp01-cap004-r3-runtime-evidence-assessment-2026-11-30.md. The register is a discovery index only: 123 partial candidate-source rows, five no-runtime-source findings (MNT-001–MNT-005), zero accepted requirement scenarios. The original 128 R3 implementation statuses remain not_started; all 120 legacy GAR IDs remain distinct and preserved. PROD-WP01-001 is closed; PROD-WP01-002 and PROD-WP01-004 onward remain open until their full decomposition and method-level acceptance evidence is complete.

## 30 November 2026 — Cross-cutting technology and ERP-owned agent platform standard

**Starting delivery baseline:** df7ac5acaee69e1cb9eaf0e7197c41d027b4842e on delivery/autonomous-wp-01-16.  
**Working branch:** docs/technology-agent-platform-standard-2026-11-30  
**Scope:** documentation and governance alignment only; no application runtime source, schema migration, provider connection or production behavior changed.

The cross-cutting standard is recorded in [Enterprise Technology and Agent Platform Standard](../architecture/enterprise-technology-and-agent-platform-standard.md). It is linked from README, AGENTS.md, the Project Governance Agreement, platform standard, WP-15 control-tower specification, WP-15 source map and WP-16 release acceptance.

**Decision:** the technology foundation and agent control plane are first-class components of the same ERP. Their requirements apply across relevant WPs; WP-15 owns detailed agent/integration/analytics build, not sole ownership of technology and agent considerations. The approved modular-monolith stack and WP-00–WP-16 sequence remain unchanged. External model/tool providers are optional, versioned and replaceable adapters. The ERP remains authoritative for identity, permissions, domain records, approvals and transactions.

**Code evidence reviewed:** AgentGovernanceService, AgentGovernanceController and migration 000021 provide run, proposal, approval, audit, connector registry and outbox foundations. The inspected controller allows three specific draft-creation capabilities. The WP-15 source map identifies connector lifecycle, provider runtime, inbox/retry/replay/reconciliation, device trust, KPI implementation and end-to-end agent governance as remaining work. A connector-type enum does not constitute an operational provider/tool runtime.

**Disposition:** architecture/documentation consistency updated; implementation acceptance has not advanced. WP statuses, task counts, CAP dispositions and release status are unchanged. New cross-cutting tests map to existing WP-01 requirements, WP-15 task/acceptance records and WP-16 release evidence. This standard is not evidence of a production-ready agent runtime or provider integration.

## 30 November 2026 — WP-00 source-pin correction evidence for PR #42

The initial PR-head combined WP verification run 46334806107 failed in the WP-00 governance-register job at the pinned-source SHA assertion. The other five assertions in that job passed; later steps in that job were skipped. The Angular job and WP-01 source-integrity job passed. The failure was caused by stale source pins after three controlled documents changed blob identity—not by an application runtime or database defect.

**Corrective commits on the same PR branch:**
- WP-00 validator source-pin array: 95ba74085fc0726bc477a2cf8464c909a415040d.
- Governance register source inventory/version 1.1: a14649f705d9bc92ca73a6399cb3d9e2b1d2f287.
- WP-00 source map: 6e19dfe58e4582dfa8e2dfb98ba3fe974cb5111e.

The updated pin set contains eight sources, including the new technology/agent platform standard. Current exact blob identities are Project Governance Agreement b91b7ef666602551f96f1311a1136c0c269953b4, Platform Architecture Standard b1e4b49d97fbc48c4053d369314d5dca8e981a0a, WP-16 acceptance e6294e6f694186b997d4b5ebd62f66af4323f387 and Enterprise Technology/Agent Platform Standard d73223dc6da9438cf686793ee056fd1a52b953f5. The updated exact-head WP-00 and full CI results must be read from the rerun before this correction is considered verified. No WP completion, release status or production approval has changed.

## 30 November 2026 — Process completeness and task-ID crosswalk added

The production execution plan now makes the technology/agent standard a governing baseline, includes QG-13/QG-14, and enriches the existing PROD-WP15-005/-006/-008 descriptions and acceptance. TAP-001–016 now map to existing PROD-WP task IDs without creating a new package or renumbering the existing plan. A process-completeness boundary distinguishes engineering evidence statuses from actual domain transaction states and clarifies provider disablement as an administrative connector control, not an omitted or inactive ERP process.

The standard is version 1.0.1. The WP-00 GARE source inventory is version 1.2 and the validator's pinned source set is synchronized to the exact updated standard and production-plan blobs. The latest PR head must pass the full exact-SHA WP-00, WP-01, backend/PostgreSQL, frontend and release-manifest checks before this documentation increment can be considered verified.

## 30 November 2026 — WP-00 source-map status reconciliation

The current WP-00 SOURCE_MAP gate has been reconciled with the superseding 29 November CAP-002 closeout and current handover: CAP-001/002/003 are closed; CAP-004 is the active WP-01 source-to-runtime traceability/build task. The older PR #35 checkpoint is explicitly identified as historical (its 28 November state preceded the 29 November semantic closeout). The original 128 R3 and 120 GAR identifiers remain distinct; all R3 implementation statuses remain not_started; no requirement implementation acceptance is inferred from source indexes alone. WP-16 release evidence remains outstanding.


## 30 November 2026 — CAP-030 migration-integrity guard handover

**Work branch:** `work/wp16-cap030-migration-static-guard-2026-11-30`
**Base:** `delivery/autonomous-wp-01-16` at `1c3f55a3d565d91d3e8692ca32e6f8036a6259d8`.
**Scope:** WP-16/CAP-030 promotion-integrity control; no migration history or production data is changed.

**New source paths**
- `.github/workflows/migration-static-checks.yml` — PR/push/manual workflow targeting both `main` and canonical delivery. A PR checks its merge-preview tree.
- `scripts/check-migrations.py` — standard-library validator for migration filename/calendar/sequence/name integrity, the approved historical duplicate baseline and malformed dollar-quoted SQL inside PHP SQL heredoc/nowdoc blocks.
- `scripts/migration-sequence-baseline.json` — immutable exception for the two existing sequence 000009 files; baseline membership becomes mandatory after the full migration history is present.
- `scripts/tests/test_check_migrations.py` — 25 regression tests for valid/invalid names, dates, sequence collisions, baseline deletion/addition, SQL quoting, comments/literals and main-promotion collisions.

**Pre-PR local evidence:** 25/25 tests pass. The exact 45-name delivery inventory produces zero errors and the one documented 000009 warning. Adding main's 000038 filename produces two errors: duplicate sequence 000038 and duplicate migration slug. The main file's malformed SQL is covered by the lone-dollar opener/closer regression. These local checks do not replace GitHub Actions scanning the actual migration files or PostgreSQL 18 migration tests.

**Exact-head receipt:** PR #43 is open as a draft to delivery. Static run #46336923904, ERP CI #46336923888 and combined WP verification #46336923913 all passed at `0611af9fa205cc62e3703f55e68233433efec848`. After this documentation-only status refresh, rerun exact-head checks before merge.

**Next CAP-004 implementation order:** PR #40 merged the 128-row candidate-source register at `044f788bb02445845038a2ee654fc1d0db29acd8`; all 128 rows remain candidate-only / NOT_VERIFIED. Method-level source traces are recorded for WP-02 through WP-16. Start the first implementation wave at WP-02 with the authority/instrument/clause/applicability/obligation registry, legal-change proposal/review and authorized statutory activation controls. Then continue in fixed WP order. Build MNT-001–MNT-005 under WP-09 only after WP-02 through WP-08 dependencies are reconciled. Keep statutory activation false until qualified source review and accountable approval.

Keep PR #1 draft and unmerged until the conflicting test and migration-history state are reconciled; then require the main-targeted static guard and full exact-head gates. Full WP-16 product E2E, forward recovery, backup/restore, installer, security/performance, staging/UAT and AT-REL-001–012 remain active.


## 2 December 2026 — WP-02 handover after CAP-037 and Ethiopia locale/calendar integration

**Canonical delivery:** `delivery/autonomous-wp-01-16`.  
**Current base at handover:** `ab3955db0957a183b28f9f25975812c5608ea391` (CAP-037 PR #60 and locale/calendar PR #62 merged).  
**Sequence:** WP-02 remains the active package; do not skip to WP-03/04 until the remaining WP-02 task work has been reconciled and handed over.

### Verified integrated increments

- CAP-037 PR #60 — regulatory source governance workbench route/UI/API integration; exact head `91b96738cd789db8d708897c2626cdeb0cbe2273`.
- Existing PROD-WP02-004 / CAP-006/CAP-007 — Ethiopia locale/calendar runtime PR #62; source head `2da6ffa98263bf700259465eafee3179b52c6b96`; merge commit `ab3955db0957a183b28f9f25975812c5608ea391`; ERP CI #46755981511, migration integrity #46755981533 and combined WP verification #46755981488 passed on the exact source head.

### Next in-sequence work branch

- Existing task ownership: PROD-WP02-001 / PROD-WP02-002 / PROD-WP02-008; existing CAP-006/CAP-007 only.
- Work branch: `work/wp02-regulatory-source-private-upload-2026-12-02`.
- Scope: complete source-byte upload in regulatory UI via existing private document storage, fill immutable document UUID/server SHA, extend private-storage tests, retain registry role/capability and source-verification boundaries.
- Required exact-head checks: ERP CI (Angular, Laravel/PostgreSQL tenant security), migration static integrity, combined WP-00–WP-16. Merge only after they pass at the final PR head.
- No legal rates/source decisions are fabricated. Source upload is not official source verification or legal review. Payroll/statutory activation flags remain false.


## 2 December 2026 — WP-01 CAP-004 runtime-layer trace correction

**Branch:** `work/wp01-cap004-requirement-decomposition-2026-12-02`  
**Pre-refresh verified head:** `d06740523db0f95072859bf7e8ae8947eff786ce`  
**PR:** [#61](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/pull/61)

The 128-row requirement matrix, decomposition and method-trace registers now carry explicit source-layer fields for controller/service, API route, migration/schema, Angular route/component, event/worker, tests, runbooks and runtime disposition. The dedicated source-to-runtime matrix is 18 columns; decomposition is 40 columns; method trace is 36 columns. Validator/test updates check cross-register parity, all 128 matrix rows, controlled task mapping, implementation-status integrity and referenced source paths in the exact repository checkout.

This is requirement-to-source mapping, not full operation-level implementation acceptance. Adjacent foundations and absent layers are named as such. The current matrix highlights absent CRM, cost, MRP, HR, learning, maintenance, logistics, performance/HSE and other domain slices; partial API foundations do not prove full workflow coverage. All 128 implementation states remain `not_started` and acceptance remains `NOT_VERIFIED`.

Run the complete WP-01 source verification, ERP CI, combined WP-00–WP-16 and migration-static workflows against the latest branch head. Continue actual application build in the fixed WP sequence only after exact-SHA results are recorded.


## 6 December 2026 — WP-02 statutory source capture and Ethiopia authority catalogue code increment

**Existing PR:** [#63](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/pull/63).  
**Existing work branch:** `work/wp02-regulatory-source-private-upload-2026-12-02`.  
**Existing delivery target:** `delivery/autonomous-wp-01-16`.  
**Canonical delivery SHA used to refresh the work branch:** `5b325a12e36d14f01915ae37f78204a3dbb37806`. The refresh preserved the newer canonical handover-register content and retained the WP-02 changes on the existing work branch; no force-push or delivery merge was performed.

### Code layers committed under existing task/CAP ownership

- Existing PROD-WP02-001 / PROD-WP02-002 / PROD-WP02-008 and CAP-006 / CAP-007 remain the controlling identifiers.
- Private source upload checksum verification no longer calls `fseek()` on potentially forward-only storage streams. A pipe-backed regression test checks the stream path.
- Angular source uploads now invalidate pending completions on tenant switches and instrument changes; tests exercise both stale-response cases.
- `backend/resources/regulatory/ethiopia-authority-catalogue.v1.json` defines a source-pinned 1.0.0 discovery catalogue: 11 named authority records and 14 sector mappings from the two approved Ethiopia localization documents.
- Backend tenant-scoped GET and selected-import endpoints are protected by the existing `regulatory.view-registry` and `regulatory.manage-authorities` capabilities. Import is explicit, rate-limited, locked and replay-safe using the existing tenant-unique outbox event key; every first import carries the two source pins/catalogue hash into audit/outbox evidence.
- Existing conflicting authority codes are rejected unless their tenant record matches the catalogue details. Regional/municipal establishment-specific authorities and the unnamed personal-data authority are kept non-importable rather than invented.
- The Angular regulatory workbench displays source pins, official links, sector coverage and unresolved scope; an import requires selected entries and a reason. It does not create legal instruments or activate statutory rules.
- `scripts/verify-ethiopia-authority-catalogue.mjs` checks source Git blob SHA-1 values, catalogue shape and no-auto-seed/no-activation policy; the ERP CI workflow invokes this verifier.
- Updated `work-packages/wp-02-ethiopia-legal-localization/SOURCE_MAP.md` and `docs/architecture/application-folder-code-map.md` identify each source/UI/API/service/database/audit/test layer.

### Exact-head verification and remaining WP-02 scope

At the handover point, the latest PR head was `1e9eb29ea8c89a66bfa2a11ae5478bbe9aa6dae8`; the canonical branch comparison showed the work branch ahead by 37 commits and **zero commits behind** the then-current delivery SHA. PR #63 remained open and GitHub reported it mergeable. Exact-head checks had started; the migration-static workflow check was still `in_progress`, while the full CI and frontend results were not yet available in the observed check set. Re-check all workflows against the final PR head before merge; do not infer a pass from queued/running checks.

This is an implementation increment, not completion of PROD-WP02-001/-002/-008 or the entire WP-02 package. Official instrument verification, complete legal-document/source coverage, clause-level evidence, regional/city establishment applicability, independent qualified review, compliance approval and statutory activation remain separate workflow steps. Do not activate payroll/tax/pension values from catalogue discovery. Preserve the 128 R3 implementation-state workflow and the fixed WP-00–WP-16 execution order; do not advance the package sequence by relabelling unfinished WP-02 work.



### 6 December 2026 — regulatory role persistence correction and verification

During API authorization review, the original role-assignment table migration was compared with the later WP-02 source-governance migration. The latter (`2026_12_01_000045_create_regulatory_source_governance.php`) already extends the role-code CHECK constraint with all seven regulatory role codes. A redundant follow-up migration draft was removed; there is no new schema migration in this increment. The API regression test now represents the actual grant lifecycle (ADMIN requester, OWNER approver, MEMBER role recipient) and checks the existing constraint.

**Verification evidence at the preceding code head `2df27e2dcc58c64c02952eb343dee8ad26b0890f`:**
- Migration static integrity: PASS, including the role-code extension migration.
- Dedicated WP-02 catalogue verifier: PASS; both source Git blob pins, 11 authorities, 14 sectors, and discovery-only/no-auto-seed/no-activation controls verified.
- Angular unit tests: PASS.
- Angular production build: PASS.
- PHP formatting: FAILED at that head for two formatting-only findings in `RegulatorySourceGovernanceService.php` (missing blank line before `continue`; expected Laravel `! $matchesCatalogue` spacing). Both were corrected in the subsequent style commit. Backend migration rehearsal and Laravel feature/RLS suite were skipped by the workflow because Pint failed first. They are not marked passed.
- The earlier WP-00 / WP-01 work-package sub-jobs passed in the preceding run, but the combined WP-00–WP-16 workflow was superseded/cancelled when newer PR commits arrived. No whole-WP acceptance or release is claimed.

The final PR head after this handover update must be rechecked. Keep PR #63 open until the exact current head has clean PHP style/syntax, the canonical migration rehearsal, restricted-role migrations, Laravel feature/RLS integration tests, Angular tests/build, migration-static validation, catalogue verifier, and the combined WP checks required by the release plan.
