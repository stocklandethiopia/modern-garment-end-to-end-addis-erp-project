# CAP-034 — exact-SHA verification receipt

**Work package:** WP-04 — Initiative, market insight, merchandising and commercial planning
**Bounded task:** PROD-WP04-001 / R3 INI-004 / AT-INI-004
**CAP:** CAP-034 (conditional approval; originally merged as PR #53 under provisional CAP-031)
**Candidate branch:** work/wp04-cap034-initiative-lifecycle-2026-11-30
**Verified source SHA:** c1a25b8378376c8482d0496f0852784871446f31
**Canonical base SHA:** 5dca0c86885bef33c8dd6348daee0dbf816026a0
**PR:** https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/pull/54
**Verification date:** 30 November 2026
**Disposition:** exact-head checks PASS; integration merge held for the fixed WP-00–WP-16 predecessor sequence.

## Exact-head CI receipts

| Check | Run | Result |
|---|---|---|
| ERP CI — Laravel 13/PHP 8.5/PostgreSQL 18/Redis 8.2 and Angular 22 | https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46504486203 | PASS |
| Combined WP-00–WP-16 verification and candidate artifact | https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46504486131 | PASS — all 5 jobs |
| Migration filename/embedded PostgreSQL SQL static guard | https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46504486286 | PASS |

### Backend/database result

- Laravel/PHPUnit: 174 tests passed / 2,010 assertions on the exact SHA.
- PostgreSQL 18 upgrade rehearsal: 13 ordered migrations from 2026_11_26_000032_add_platform_entitlements_and_tenant_lifecycle through 2026_11_30_000045_add_versioned_initiative_revision_controls; no migrate:fresh on the target upgrade database.
- Schema: 140 tables, 2,029 columns, 2,728 constraints, 539 indexes, 486 foreign-key relationships, 136 forced-RLS tables; four documented global/framework review boundaries.
- Restricted migration/runtime roles, forced-RLS verification, PHP formatting/syntax, route registration and backend feature/RLS tests passed.
- Migration 000044 is the merged conditional-approval migration and remains unchanged. Migration 000045 adds versioned update guards/grants without creating new tables.

### Frontend and source-integrity result

- Angular 22 unit tests and production build: PASS in both ERP and combined workflows.
- WP-00 governance and release-evidence validators: PASS.
- WP-01 immutable R3 source assembly, 128 requirement trace rows, 231 CAP-002 semantic edge dispositions and source evidence publication: PASS.
- Combined ERP candidate assembly: PASS.

## Immutable GitHub artifact receipts

| Artifact | ID | Size | SHA-256 |
|---|---:|---:|---|
| Combined WP-00–WP-16 ERP review candidate | 15420625754 | 1,569,128 bytes | 395ac2dd36cf1f42a01e0d7d5e88f1022c37b3e5c50302651c7f64ca8faa1bdd |
| PostgreSQL schema catalogue | 15418664764 | 96,265 bytes | 81d5aa84046203a8db27591936cb83aedbb51a37e538d25ac3d89a591b4087ea |
| WP-01 CAP-002 semantic source bundle | 15418639713 | 256,736 bytes | f436dff4611b0f120a850a19696fcda86396355409d07aadc9d1fcd462dc7652 |

All three artifacts are attached to combined run #46504486131 and were generated from exact candidate SHA c1a25b8378376c8482d0496f0852784871446f31.

## Corrective attempt retained in workflow history

The initial integrated source candidate df3c2dedc709598bd2b4f7619ee9394ce49d52dd exceeded the Angular component stylesheet budget by 377 bytes. The correction reused the existing condition-form style system and reduced the component CSS by 827 bytes. The corrected candidate c1a25b8378376c8482d0496f0852784871446f31 passes the Angular budget/build in both the ERP and combined workflows. The original failed attempt is retained in Actions history; no budget threshold was raised or suppressed.

## Scope and release boundary

CAP-034 verifies the versioned draft revision, independent reopening and conditional approval/evidence/verification slice. It does not complete all INI-004 stages, all INI-001–005 acceptance, PROD-WP04-001, or the eight-task WP-04 package. CRM, market feedback/sell-through, collection/range, forecast/OTB, pricing, analytics and initiative-to-sale E2E remain separate work. Canonical R3 implementation statuses remain not_started; acceptance remains NOT_VERIFIED until each requirement-specific scenario is proven.

PR #54 remains draft and unmerged because repository policy preserves the fixed WP-00–WP-16 sequence and the current WP-02/WP-03 predecessor handovers are not accepted. The verified candidate artifact is available from the combined GitHub Actions run; no production release/tag or production deployment is claimed.