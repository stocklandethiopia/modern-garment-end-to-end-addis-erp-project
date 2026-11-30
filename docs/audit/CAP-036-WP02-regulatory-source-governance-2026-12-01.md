# CAP-036 — WP-02 regulatory source governance

**Date:** 1 December 2026  
**Repository:** `stocklandethiopia/modern-garment-end-to-end-addis-erp-project`  
**Work package:** WP-02 — Ethiopia legal and regulatory localization  
**Existing tasks:** PROD-WP02-001, PROD-WP02-002, PROD-WP02-003 and PROD-WP02-008 (partial engineering implementation only)  
**Delivery base:** `5dca0c86885bef33c8dd6348daee0dbf816026a0`  
**Work branch:** `work/wp02-cap036-regulatory-source-governance-2026-12-01`  
**Initial code integration commit:** `ae7ef5bc66b92bd82fb39e8c0a15beca546a1645`  
**Migration/CI integration commit:** `ed4fdc62b7b7c55215dd0105fbf82e604d102793`  
**R3 task mapping commit:** `b8e28effdbd92c4d6171485df7284dff7d39b4fd`

## Why this recovery branch exists

The earlier WP-02 PR #44 candidate was opened from delivery SHA `33ea873e7f59c4321609165b79d1ee5004301f57` and its migration used sequence 000044. Since then, WP-04 PR #53 merged the conditional-approval workflow using migration `2026_11_30_000044_create_initiative_condition_fulfillment.php`. CAP-036 therefore starts from the current delivery baseline, preserves the merged 000044 migration byte-for-byte and assigns regulatory source governance migration `2026_12_01_000045_create_regulatory_source_governance.php`. No migration already integrated into delivery was renamed or edited.

## Implementation in the candidate

- Fourteen new tenant-scoped relational tables cover regulatory authorities, instruments and immutable versions, source verification decisions, clauses, instrument relationships, applicability profiles, change proposals, proposal impacts, professional review decisions, activation events, obligations, obligation occurrences and immutable transaction rule snapshots.
- Tenant-leading unique/composite foreign keys enforce same-tenant relationships. All fourteen regulatory tables enable and force PostgreSQL RLS. Runtime grants are restricted by table/column; immutable source and decision history are guarded by database triggers.
- The domain service supports authority/instrument/version registration, stored source hash verification, clause and relationship evidence, applicability, change proposal, qualified review, compliance approval, statutory activation and obligation lifecycle.
- Source verification uses a transaction-scoped advisory lock to serialize monotonically sequenced decisions while keeping the evidence table append-only and avoiding UPDATE privilege.
- Activation requires the latest source verification, exact instrument version and clause, APPLIES legal-entity profile covering the full rule period, ACCEPT professional review with all four review checks, compliance approval, and eight distinct source-capture/verifier/clause/applicability/proposer/reviewer/approver/activator actors. The activation hash binds the payload, evidence identities/hashes and actor decision chain.
- Payroll rule consumption now checks active status, activation event/hash, latest source verification, matching applicability and legal entity/effective period; payroll run lines receive immutable rule input/result snapshots. Payroll remains draft-only under the existing release flags.
- Domain API, dedicated role/capability allowlists and PostgreSQL workflow/security test suites are included.
- Database inventory and PG18 upgrade script are updated for migration 000044 initiative conditions followed by 000045 regulatory governance; upgrade verifier expects 13 migrations from baseline 000032 and rehearses rollback/reapply of 000045.

## REG-001–REG-005 crosswalk

| R3 requirement | Existing primary task | Evidence boundary |
|---|---|---|
| REG-001 — authority-by-authority source register | PROD-WP02-001 | Inventory framework exists in this candidate; actual official instrument coverage remains NOT_VERIFIED. |
| REG-002 — immutable instrument, date, source and hash capture | PROD-WP02-002 | Source version/document/hash records exist; authoritative bytes, publication dates and full instrument inventory still need verification. |
| REG-003 — draft legal change, impact mapping, test vectors and qualified review | PROD-WP02-008 | Workflow foundation exists; full bounded-context impact and legally reviewed test vectors remain outstanding. |
| REG-004 — explicit approval before statutory activation | PROD-WP02-008 | Role/actor/database guards exist; no external legal approval or live activation is claimed. |
| REG-005 — preserve exact rule/version/calculation snapshots | PROD-WP02-003 | Rule version and payroll draft snapshots are implemented; WP-07/WP-13/WP-14 downstream transaction coverage remains open. |

The CAP-004 method-trace and requirement-disposition registers now carry these mappings and explanations. All five REG acceptance states remain `NOT_VERIFIED`; candidate branch code is not canonical integrated implementation evidence.

## Exact-head verification and release state

**Verified code/evidence head:** `b8731a95a714d6d02cfa6621fa8ea585f6d3e7d4` (PR #59, base `5dca0c86885bef33c8dd6348daee0dbf816026a0`).

- ERP Continuous Integration [#46528320478](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46528320478) — **PASS**; backend `176 tests / 2,146 assertions`, Angular tests and production build PASS.
- Combined WP-00–WP-16 [#46528320497](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46528320497) — **PASS**; WP-00 governance, WP-01 R3 integrity, Angular, Laravel/PostgreSQL, route registration and combined artifact assembly all PASS; backend `176 / 2,146`.
- Migration static integrity [#46528320474](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46528320474) — **PASS**.
- PostgreSQL 18 upgrade from canonical 000032 through 000045 — **13 ordered migrations PASS**. Restricted-role migrations PASS. Migration 000045 rollback/reapply PASS.
- Observed schema inventory: **154 tables, 2,252 columns, 3,083 constraints, 594 indexes, 553 foreign-key relationships, 150 RLS-enabled and forced tenant tables**, four documented global/framework review boundaries.
- Combined review artifact: `15430143951` (`modern-garment-addis-erp-wp01-wp16-candidate`).
- Exact PostgreSQL schema catalog: `15430148873`.
- WP-01/CAP-002 semantic-source artifact: `15429449123`.

These checks verify the engineering candidate, not external Ethiopian legal content, qualified professional sign-off, any statutory rule activation, or complete WP-02 acceptance.

PR #59 is an open draft, not yet merged into delivery. Integration requires the reviewed PR action and the subsequent destination-delivery checks. No GitHub Release, production deployment or statutory activation is claimed.

## Remaining work / non-activation boundary

The legal-source Angular review workbench/navigation, complete federal/regional/sector authority and source-byte inventory, Ethiopia calendar and locale pack, effective-dated employment/payroll/pension, tax/VAT/withholding/invoice, customs/FX/licensing, privacy/HSE/environment/product compliance packs, legal-change monitoring, operator runbooks and recovery evidence remain open. The role qualification reference supplied to the system is not independently validated by this code.

No Ethiopian law, official Gazette instrument, clause, legal interpretation, rate, threshold, applicability determination, or professional sign-off is asserted by CAP-036. No statutory rule is pre-seeded or activated. Live statutory payroll, posting, remittance, filing or payment remains disabled under the existing release controls.

**Disposition:** PARTIAL IMPLEMENTATION CANDIDATE; ACCEPTANCE NOT VERIFIED; exact-head verification pending.
