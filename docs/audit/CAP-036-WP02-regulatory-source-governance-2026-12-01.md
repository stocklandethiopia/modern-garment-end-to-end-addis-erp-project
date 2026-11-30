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

## Verification and release state

No exact-head GitHub workflows have yet been run on the final CAP-036 branch head. Required checks before an integration decision:

1. Migration static integrity; validate the new 000045 filename and embedded PostgreSQL dollar quoting.
2. ERP CI: PHP formatting/syntax, in-place PostgreSQL 18 upgrade from 000032 through 000045, restricted migration role, schema catalog, backend tests and RLS adversarial coverage.
3. Combined WP-00–WP-16 verification including WP-01 source integrity and the same PostgreSQL/Angular gates.
4. Assert the observed schema inventory against the new 2026-12-01 CSV; assert 000045 rollback and reapply in the isolated clone.
5. Review backend test logs, forced-RLS and grants, exact source SHA, combined schema artifact and runbook evidence. Fix and rerun any failures before opening an integration PR.

Expected candidate inventory is 154 tables, 2,252 columns, 3,083 constraints, 594 indexes, 553 FK relationships and 150 forced-RLS tables, with the four established global/framework review boundaries. These values are an arithmetic expectation until the candidate PostgreSQL catalog is observed.

## Remaining work / non-activation boundary

The legal-source Angular review workbench/navigation, complete federal/regional/sector authority and source-byte inventory, Ethiopia calendar and locale pack, effective-dated employment/payroll/pension, tax/VAT/withholding/invoice, customs/FX/licensing, privacy/HSE/environment/product compliance packs, legal-change monitoring, operator runbooks and recovery evidence remain open. The role qualification reference supplied to the system is not independently validated by this code.

No Ethiopian law, official Gazette instrument, clause, legal interpretation, rate, threshold, applicability determination, or professional sign-off is asserted by CAP-036. No statutory rule is pre-seeded or activated. Live statutory payroll, posting, remittance, filing or payment remains disabled under the existing release controls.

**Disposition:** PARTIAL IMPLEMENTATION CANDIDATE; ACCEPTANCE NOT VERIFIED; exact-head verification pending.
