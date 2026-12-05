# WP-01 — requirements and traceability source map

**Disposition:** source-package integrity and package tests are verified; CAP-004 has now decomposed all 128 R3 requirements and mapped them to the existing execution plan, while the canonical ERP implementation remains **not complete**. The R3 package itself keeps every canonical implementation status as `not_started`.

## Collected source/artifacts
- `work-packages/wp-01-requirements-traceability/README.md`
- `work-packages/wp-01-requirements-traceability/REPOSITORY_IMPORT_MANIFEST.md`
- `work-packages/wp-01-requirements-traceability/source/WP01_R3_SOURCE_2026-11-26.tar.xz.b64.part-00` through `part-17`
- `source-intake/stockland-garment-erp-local-v0.3.0/source/docs/REQUIREMENTS_TRACEABILITY.csv` — earlier local-app requirements, not a replacement for R3.
- `source-intake/stockland-garment-erp-local-v0.3.0/CORRECTIVE_ACTION_TRACEABILITY_2026-11-24.csv` — historical corrective-action register.

## Verified package facts
R3 declares 128 requirements across 24 bounded contexts, 45 candidate-source map rows, 20 Node tests and strict audit A01–A10/F01–F07. Archive SHA-256: `44f69b36d6ed389633d4e305dacfa825fbdffb99d78cc903e3f050761811a6e7`. These are requirements-package results only; they do not prove downstream Laravel/Angular/PostgreSQL code is implemented.

## CAP-004 requirement scenario and engineering qualification controls — 5 December 2026

- `docs/requirements/wp01-r3-requirement-decomposition-2026-12-02.csv` retains all 128 immutable R3 identities and now provides nine explicit exception/recovery scenarios per requirement: rejection, retry, cancellation, reversal, hold, rework, expiry, concurrency and recovery. Where ledger reversal is not part of the domain's transaction model, the row records a reasoned NOT_APPLICABLE disposition rather than inventing a reversal.
- `scripts/wp01-r3-exception-scenarios.mjs` validates unique category coverage, an R3-specific statement and a domain reason for each NOT_APPLICABLE result. It is called by `scripts/verify-wp01-r3-cap004-method-trace-register.mjs` and covered by `tests/wp01-r3-cap004-method-trace-register.test.mjs`.
- The same verifier requires all 128 decompositions to include actors, accountable role and basis, trigger, preconditions, workflow, data, outputs, controls, downstream consumers and mapping rationale. It also validates 33 unique NFR rows with target, evidence and owner.
- Evidence-backed execution-plan updates: PROD-WP01-002, PROD-WP01-003 and PROD-WP01-005 are checked complete for the 128-row decomposition, 33-row NFR qualification and 128-row exception catalogue. PROD-WP01-004 remains open because source-to-test paths still include candidate, NOT_FOUND and non-method-specific traces. PROD-WP01-006 remains open because every requirement's own positive/negative acceptance scenario has not yet been run and verified on exact SHAs.
- All 128 R3 implementation statuses remain `not_started`; all 128 acceptance states remain `NOT_VERIFIED`. No downstream workflow is marked implemented by this WP-01 trace work.


## Canonical target paths
- `docs/requirements/requirements-traceability.md`
- `docs/product/domain-map.md`
- `docs/work-packages/production-execution-plan-wp00-wp16.md`
- `backend/app/Http/Controllers/{Domain}/`
- `backend/app/Services/{Domain}/`
- `backend/database/migrations/`
- `frontend/src/app/features/{domain}/`
- `backend/tests/Feature/`, `backend/tests/Unit/`, `frontend/src/app/**/*.spec.ts`

## CAP-002 — R3 ↔ legacy GAR identity reconciliation

- Preserved R3 archive SHA-256: `44f69b36d6ed389633d4e305dacfa825fbdffb99d78cc903e3f050761811a6e7`; source facts: 128 requirements, 24 bounded contexts, 45 candidate-source mappings, 20 package tests.
- Preserved legacy GAR inventory: 120 unique IDs across 13 prefixes. This is a distinct earlier identifier register, not a one-to-one count expectation for R3.
- Draft candidate relationship artifact: `docs/requirements/wp01-r3-gar-crosswalk-2026-11-28.tsv.gz`; uncompressed SHA-256 `5c485ab7dc4ddf5e48a754acfa1ae5857841b4e52bf36b3f43c06bfb6b3cd628`; gzip SHA-256 `2e5f368bc6b2675269a5ca99b75ff8890954194091c880721b14a51023de0bf3`.
- Proposal: 231 candidate edges; 101 SPLIT, 16 PARTIAL, 9 CONSOLIDATED, 2 R3_ADDITION, 0 EXACT. The labels describe provisional graph topology, not semantic equivalence approval; every edge remains draft review. All 120 GAR IDs and 128 R3 IDs are retained. PLT-002 and DWR-006 are explicit additions without a direct legacy GAR predecessor.
- Method: `docs/requirements/wp01-r3-gar-crosswalk-method-2026-11-28.md`. Repository validator: `scripts/verify-wp01-r3-gar-crosswalk.mjs`; it is invoked by `.github/workflows/wp01-16-completion-verification.yml` in `wp01-source-package`.
- Exact PR #32 head `6e8788be6849a78115ee138eb68a607cbaea1c03` is integrated at delivery commit `bc442495df842f8fb06ae8b8d540145c69155023`; candidate and merge trees are identical (`404363a4c89638019a6379500d95da7a89481a95`). ERP CI [#46154426395](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46154426395) PASS: 93 Laravel tests / 1,081 assertions, 27 Angular tests / 7 spec files, migrations/RLS and PHP checks. Combined WP verification [#46154426366](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46154426366) PASS: backend, Angular, WP-01 integrity/crosswalk validator and artifact assembly. Dedicated WP-01 source verification [#46154426369](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46154426369) PASS: archive/checksums, 20/20 tests and strict audits A01–A10/F01–F07.

## Remaining build / verification
Historical checkpoint superseded 29 November 2026: CAP-002 semantic review is CLOSED by PR #37. All 231 R3↔GAR edges have source-level dispositions (230 supported scope/dependency links; one unsupported PER-001→GAR-OPS-007 link rejected). All 128 R3 and 120 GAR IDs are preserved; PLT-002 and DWR-006 remain separate additions; no equivalence or scope retirement is inferred. CAP-004 is the active requirement-to-runtime implementation crosswalk. All 128 R3 implementation states remain `not_started` until their own implementation and acceptance paths are proven.

## WP-00 governance hand-off dependency — 28 November 2026

Historical WP-00 handover statement superseded by PR #37: CAP-002 semantic/identity reconciliation is complete. CAP-004 is active and must map each accepted requirement to its actual source/service, schema/migration, API, UI, event/worker, test, evidence and runbook, then build genuine capability gaps. The 128 R3 and 120 GAR registers remain separate and intact.

## CAP-003 governance handover receipt — 28 November 2026

PR #34 implemented and integrated the WP-00 governance register and mandatory CI gate. Exact-tested head `e42db8d4347c01000ce1b189bcc80d10a7235330` merged to delivery at `56ff9a88906f0749e5dba9883d4293d2a305c1f8`, with identical tree `3a46fd213516ad91fb5f41b680a56cdfa827537e`. The dedicated WP-01 source verification [#46164088337](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46164088337) passed: 128 R3 entries, all 120 legacy GAR IDs, 45 source mappings, 20 source-package tests and all 17 strict audits intact. The combined WP workflow [#46164088349](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46164088349) also passed WP-00 and WP-01 jobs on the same exact PR head. This validates source structure, not requirement semantics: all 231 R3↔GAR associations remain `DRAFT_REVIEW_REQUIRED`; all 128 R3 implementation statuses remain `not_started`. CAP-004 remains dependency-held pending item-by-item semantic review.

## CAP-003 final governance handover — PR #35 merged — 29 November 2026

PR #35 exact handover head `93a3251c508b6d429b4a4609c043548dbc244854` merged into canonical delivery at `3f647c6936e335fa4dc42c47f288370f5910fb33`; tested and merge trees are identical (`7636241306cff9cfb8106e5ca775cefffbe2750e`). ERP #46164703050, combined WP #46164703040 and dedicated WP-01 source verification #46164703071 all passed. The WP-00 gate passed 6/6 validator tests; WP-01 source verification passed 20/20 tests and 17/17 strict audits. The structural graph remains only provisional: all 231 R3↔GAR associations are still `DRAFT_REVIEW_REQUIRED`, the 128 R3 implementation statuses remain `not_started`, and CAP-004 is held until every association receives requirement-level semantic review.


## CAP-002 semantic/identity reconciliation closeout — 29 November 2026

All 231 candidate R3↔GAR associations have been dispositioned against the pinned full source statements: 230 supported scope/dependency associations and one rejected false link (`PER-001` → `GAR-OPS-007`). The rejected link is not replaced by a fabricated equivalence. PER-001 remains an R3-only requirement mapped to approved execution task `PROD-WP10-007`; GAR-OPS-007 remains a legacy-only requirement mapped to existing approved task `PROD-WP10-005`. The two R3 additions PLT-002 and DWR-006 remain explicit. All 128 R3 and 120 GAR IDs are preserved, and the 128 R3 implementation statuses remain `not_started`. CAP-002 semantic/identity reconciliation is complete; CAP-004 remains open for task-to-actual-source, migration/schema, API, UI, event, test, evidence and runbook traceability.


## CAP-002 semantic/identity closeout — 29 November 2026

All 231 candidate R3↔GAR edges have source-level semantic dispositions: 230 supported scope/dependency associations and one rejected unsupported pair (PER-001 → GAR-OPS-007). Both requirements remain separate and map to PROD-WP10-007 and PROD-WP10-005 respectively. The complete edge register includes the source requirement text, actors, trigger, workflow, data, controls, acceptance and evidence. Complete inverse registers preserve all 128 R3 and 120 GAR records; PLT-002 and DWR-006 remain standalone additions. R3 implementation state remains not_started. CAP-002 is complete; CAP-004 traces each record to actual code/schema/API/UI/events/tests/runbooks and builds genuine gaps.


## CAP-002 closeout and CAP-004 implementation evidence — 29 November 2026

PR #37, **build(WP-01/WP-10): close CAP-002 semantic reconciliation and preserve unmatched requirements**, merged to delivery/autonomous-wp-01-16 at 79e77a21a72097f0fc985d413eb1a38929c7d6ae. Exact candidate SHA 262f702b361c63f8e1ae7bb858215e9ed6157c2f passed its dedicated WP-01 source verification, ERP CI and combined WP-00–WP-16 verification before merge. The merged semantic register contains 231/231 source-level edge decisions (230 supported associations, one rejected unsupported association) and preserves all 128 R3 and 120 legacy GAR records. It does not assert exact equivalence or implementation.

### CAP-004 schema-evidence foundation

- CLI exporter: **backend/app/Console/Commands/ExportPostgresSchemaCatalog.php**.
- Integration tests: **backend/tests/Feature/DatabaseSchemaCatalogCommandTest.php**.
- Generated schema contract: **docs/database/postgresql-schema-catalog.md**.
- CI jobs: **.github/workflows/ci.yml** and **.github/workflows/wp01-16-completion-verification.yml**.
- Exact migrated PostgreSQL 18 schema catalog is published as a commit-bound Actions artifact, with tables, columns, constraints, composite foreign-key links, indexes, RLS flags/policies and reader-visible grants.
- The exporter reads PostgreSQL metadata only and is not an HTTP endpoint. It does not mark an R3/GAR requirement implemented, infer WP ownership from table names, or fabricate planned schema.
- CAP-004 remains open until every preserved requirement is mapped to its real source/schema/API/UI/events/tests/evidence/runbook and missing capability is built and verified.


### CAP-004 implementation and observed database evidence — 29 November 2026

PR #38 adds the PostgreSQL catalog CLI, deterministic new-file output, integration tests and exact-SHA Actions artifacts. Source head `a2a4eb1cf6390cca98488bba40ac31154bf411b6` passed ERP CI #46253753400, combined WP verification #46253753403 and WP-01 verification #46253753399: all successful. Laravel feature suite: 96 tests / 1,100 assertions. The actual PostgreSQL 18.7 catalog reports 134 tables, 1,943 columns, 2,595 constraints, 509 indexes and 456 foreign-key relationships.

The exporter emits both counts and names for tables missing RLS or FORCE RLS. The integration test currently asserts the only four non-forced tables: `migrations`, `password_reset_tokens`, `personal_access_tokens`, and `users`. The three identity/authentication tables remain review-required global boundaries; this does not claim the identity security review is complete. See `docs/security/postgresql-rls-exception-register.md`. CAP-004's full requirement-to-runtime mapping remains in progress.


## Current execution receipt — 29 November 2026

PR #39 candidate head `7068f5853896df384fa892e509b4cac9ca829b27` passed ERP CI [#46263877381](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46263877381) and combined WP verification [#46263877375](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46263877375). The WP-01 source-integrity job passed. Preserved identity inventory: 128 R3 and 120 GAR IDs; 231/231 semantic dispositions (230 supported, one unsupported edge rejected). All 128 R3 implementation statuses remain `not_started`. CAP-004 is the current engineering workstream; the PostgreSQL catalog is a schema-evidence foundation, not proof that each requirement is implemented.

## CAP-004 candidate-source baseline — 30 November 2026

### Exact scope and evidence
- R3 archive SHA-256: 44f69b36d6ed389633d4e305dacfa825fbdffb99d78cc903e3f050761811a6e7.
- The 128 R3 IDs, 24 bounded contexts, 45 candidate-source map rows and 20 source-package tests are preserved. CAP-002 independently completed 231/231 semantic dispositions (230 supported scope/dependency associations; one rejected unsupported association). All 120 legacy GAR IDs remain intact and distinct.
- PROD-WP01-001 is checked complete based on the source-pinned 128/120 reconciliation, semantic disposition register and exact source verification. PROD-WP01-002 is not marked complete: the source decomposes actors, triggers, workflow, data, controls, owner, acceptance and evidence, but explicit precondition/output/exception/downstream-consumer decomposition still requires a requirement-by-requirement pass.
- Initial CAP-004 candidate register: docs/requirements/wp01-r3-cap004-candidate-register-2026-11-30.csv. Its 128 rows are compared to the immutable R3 source by scripts/verify-wp01-r3-cap004-register.mjs; the validator requires the exact source archive to be reconstructed to the CI path.
- Discovery result: 123 partial candidate-source rows; five confirmed no-runtime-source rows MNT-001–MNT-005. Zero requirements are accepted by this register. Candidate files/tables/test families are navigation leads, not proof of a successful AT scenario.
- Evidence assessment: docs/audit/wp01-cap004-r3-runtime-evidence-assessment-2026-11-30.md. Exact source package verification ran in #46325212568; exact PR-head ERP CI #46325212471 and combined WP verification #46325212473 passed. Post-merge delivery ERP CI #46325531439 passed on 56a0b93d900f1805d8826dd15896e45cc70a2119.
- PR #40 (`WP-01 CAP-004: trace 128 R3 requirements to runtime candidates and verify register integrity`) is merged to delivery at `044f788bb02445845038a2ee654fc1d0db29acd8`. The branch `work/wp01-cap004-source-to-runtime-trace-2026-11-30` is a historical merged branch, not the active implementation branch.

### Next verified engineering steps
1. The first method-level trace set is now recorded for WP-02 through WP-16 in `docs/audit/wp01-cap004-*-method-trace-2026-11-30.md`. Treat each path as a candidate only until its exact route/method, migration/catalogue/RLS, UI journey, event/worker, named acceptance test, operator evidence and runbook are proven together.
2. Begin implementation in fixed WP order with WP-02 REG-001–REG-005: authority/instrument/clause/applicability/obligation registry; source-document provenance; draft legal-change proposal and impact mapping; qualified review; explicit owner activation; effective-date/version snapshots for consumers. WP-15 provides document acquisition/storage infrastructure; it does not decide legal applicability or authorize statutory activation.
3. Continue WP-03 through WP-08 in order. Build the five MNT no-runtime-source requirements under WP-09 only after WP-02–WP-08 dependencies and ownership are reconciled.
4. Keep every R3 source implementation state `not_started` until its own workflow and exact acceptance scenario pass on an exact SHA; keep the candidate register's 128 acceptance states NOT_VERIFIED until then.

## CAP-004 128-row method-trace register — 30 November 2026

- Full register: `docs/requirements/wp01-r3-cap004-method-trace-register-2026-11-30.csv`.
- CI integrity validator: `scripts/verify-wp01-r3-cap004-method-trace-register.mjs`; test: `tests/wp01-r3-cap004-method-trace-register.test.mjs`; mandatory combined WP verification step: `.github/workflows/wp01-16-completion-verification.yml`.
- The register preserves all 128 immutable R3 IDs, their WP and bounded context, source requirement text, primary roles, trigger, workflow, data entities, controls, AT identifier/scenario, required evidence and canonical `not_started` implementation state.
- Current trace-depth inventory: **55 identifier-level candidate traces**, **68 domain-summary-only traces**, and **5 explicit no-runtime-source findings** (MNT-001–MNT-005). The 55/68 distinction describes documentation granularity, not implementation completeness.
- The register deliberately leaves all 128 acceptance states `NOT_VERIFIED`; every runtime path remains a candidate until its exact API, schema/RLS, UI, event/worker, tests, operator evidence and recovery/runbook links are demonstrated.
- Domain-summary-only groups requiring requirement-by-requirement method decomposition include MRP, QLT, LND, PER, INV, DST, LOG, OMS, FIN, HRM, PAY and DWR-001–013. MNT remains an explicit no-runtime-source gap and must be implemented under WP-09 only when its approved sequence/dependencies are reached.
- The register is additive traceability evidence for existing PROD-WP01-002 through PROD-WP01-006. It creates no new WP, task ID, acceptance result, owner-acceptance gate or change to WP-00→WP-16 sequence.
- Source baseline remains the immutable R3 archive SHA-256 `44f69b36d6ed389633d4e305dacfa825fbdffb99d78cc903e3f050761811a6e7`; original 120-record legacy GAR identity system remains separate and unchanged.

## Current integrated baseline — 30 November 2026

**Authoritative cross-WP reconciliation:** `docs/audit/wp00-wp16-integrated-baseline-reconciliation-2026-11-30.md`. This dated record supersedes older task-count, candidate-PR and branch-status statements earlier in this map without deleting historical evidence.

- Existing task inventory for this package: **6** PROD-WP task IDs; checked complete in the execution plan: **1**; remaining open there: **5**.
- Current package disposition: PR #47 merged at a8342ce5b1c4fb9bf8f993de4d3da31b2a3ccc1d. The 128-row CAP-004 register/validator is integrated; 55 ID-level candidate traces, 68 domain-summary-only traces, 5 no-runtime MNT findings; all 128 acceptance states remain NOT_VERIFIED. PROD-WP01-002–006 remain open.
- Canonical integration branch: `delivery/autonomous-wp-01-16`; current audited head at this snapshot: `a8342ce5b1c4fb9bf8f993de4d3da31b2a3ccc1d`.
- Application source remains in the single canonical `backend/` and `frontend/` trees. This package map owns scope/source/evidence pointers, not a duplicate application implementation.
- The fixed WP-00→WP-16 order, existing task IDs, R3/GAR identity, architecture and human-only production/legal controls are unchanged.

## CAP-004 requirement decomposition and task mapping — 2 December 2026

**Active branch / PR:** `work/wp01-cap004-requirement-decomposition-2026-12-02` / [PR #61](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/pull/61).
**Initial PR branch base:** `fa3d34cd88a3bca19a29fcac072f7e56abd3aaa3`. The PR branch was subsequently refreshed through merge commit `835b6821d312cefa45023b9fc742e7ea6539c8c8` from canonical delivery `ab3955db0957a183b28f9f25975812c5608ea391`; the current branch comparison uses that refreshed delivery SHA.
**New decomposition matrix:** `docs/requirements/wp01-r3-requirement-decomposition-2026-12-02.csv`.
**Updated source registers:** `docs/requirements/wp01-r3-requirement-dispositions-2026-11-29.csv` and `docs/requirements/wp01-r3-cap004-method-trace-register-2026-11-30.csv`.
**NFR catalogue:** `docs/requirements/wp01-nfr-engineering-qualification-2026-12-02.md`.

### Decomposition result

- All 128 canonical R3 requirements have a primary task mapping to one of the existing 126 PROD-WP task IDs. No new task ID or work package is introduced.
- 110 primary mappings are owned by the same WP as the R3 record; 18 are explicit cross-WP primary mappings with task-level rationale and supporting dependencies.
- Every supporting task ID and task title resolves against `docs/work-packages/production-execution-plan-wp00-wp16.md`.
- The decomposition records primary actor roles, accountable function, trigger, preconditions, workflow/state transitions, data entities, outputs/evidence, exception/retry/concurrency/recovery controls, authorization, cross-WP consumers and source-trace depth.
- 125 accountability references use the A-role from supported legacy GAR scope/dependency links. The three R3 records without a supported legacy GAR link (PLT-002, PER-001 and DWR-006) use accountable functions assigned from their R3 primary-role list. This does not treat R3 and GAR identities as semantically equivalent.
- The existing 120-record GAR register remains separate from the 128-record R3 register.
- Existing implementation states remain `not_started`; all 128 acceptance states remain `NOT_VERIFIED`. The matrix is trace/decomposition evidence, not a claim that application workflows are implemented.

### Validator

`scripts/verify-wp01-r3-cap004-method-trace-register.mjs` now checks immutable source-field parity, all 128 IDs, method-trace depth, all 126 plan task IDs/titles, the primary/supporting dependency references, task mapping parity across registers and the 110/18 ownership classification. `tests/wp01-r3-cap004-method-trace-register.test.mjs` asserts these counts in the mandatory combined WP workflow.

### Remaining WP-01 build

Complete PROD-WP01-004 source-to-runtime mappings at method/route/schema/RLS/UI/event/worker/test/runbook level; finish the domain scenario/exception catalogue under PROD-WP01-005; verify each requirement on exact SHAs under PROD-WP01-006. Implement actual runtime gaps in the owning WP sequence. Five MNT requirements remain explicit source gaps and are not silently marked implemented.

---


## CAP-004 source-to-runtime mapping — 2 December 2026

**Canonical matrix:** `docs/requirements/wp01-r3-cap004-source-to-runtime-matrix-2026-12-02.csv` (a distinct 128-row, 18-column implementation-path projection). The same source-to-runtime fields are mirrored into the CAP-004 method-trace and requirement-decomposition registers.

The trace records controller files and candidate method groups, route definitions, migration files, Angular routes/components/services, existing backend and frontend tests, event/worker paths, operator-runbook disposition and a per-family gap description. A found controller, route, migration, UI component or generic test is candidate source evidence only; it does not prove that the individual R3 acceptance scenario passes.

The trace explicitly identifies no dedicated runtime source for MNT-001–005, learning/training, people-performance, full CRM and MRP workflows. Other partial areas include full costing, specialist departmental MES, quality and warehouse workbenches, logistics/carrier/returns, finance subledgers, HR/payroll UI and durable outbox/agent/provider workers. Missing UI, worker and operator-runbook layers are recorded as `NOT_FOUND`, not inferred from adjacent APIs.

Canonical operator runbooks by WP/domain were not found in the current docs tree. Legacy source-intake operating material is reference input, not a substitute for canonical runtime operator instructions.

All 128 canonical R3 implementation states remain `not_started`, and all 128 acceptance states remain `NOT_VERIFIED`. CAP-004 decomposition/source mapping is a trace-control increment; actual business workflow implementation and exact requirement tests remain to be built.


## CAP-004 requirement-to-runtime matrix — corrected 2 December 2026

**Artifacts**
- `docs/requirements/wp01-r3-cap004-source-to-runtime-matrix-2026-12-02.csv` — 128 R3 rows, 18 columns, projected for implementers to work requirement-by-requirement across backend, API, schema/RLS, UI, worker, tests and runbooks.
- `docs/requirements/wp01-r3-requirement-decomposition-2026-12-02.csv` — the full 128-row, 40-column decomposition and ownership record.
- `docs/requirements/wp01-r3-cap004-method-trace-register-2026-11-30.csv` — 128 R3 rows, 36 columns.
- Validator and regression: `scripts/verify-wp01-r3-cap004-method-trace-register.mjs`, `tests/wp01-r3-cap004-method-trace-register.test.mjs`.

The trace fields separately identify controller/service source, API route file/family, migration/schema source, Angular route/component, event/worker status, supporting test files, canonical operator-runbook status and runtime disposition. Candidate foundations are explicitly distinguished from dedicated implementations; missing source is stated as `NOT_FOUND`/no dedicated source. The validator compares method-trace/decomposition fields, requires the separate 128-row matrix to match the controlled 18-column schema and checks referenced source paths against the exact checkout.

**Important status boundary:** these are requirement-level source/file and route-family candidates, not proof that every R3 method or acceptance scenario has passed. Every requirement remains `canonical_implementation_status=not_started` and `acceptance_status=NOT_VERIFIED`. Do not count a related module as equivalent: for example, supplier onboarding is not full CRM; tenant membership is not HR employee lifecycle; a finished-goods receipt/reservation is not full WMS; a generic operation event is not departmental MES.

Confirmed major missing/partial layers include customer-neutral CRM, costing engine, full distribution network, workflow engine/KPI catalogue, connector/provider registry and durable outbox dispatcher, MRP, HR employee lifecycle, learning/certification, HSE/performance lifecycle, transportation/returns, dedicated maintenance, full WMS/OMS, finance subledgers, time/attendance/payroll workbench, full PLM CAD/3D, and WP-specific operator runbooks. The rows identify what to build rather than treating intake/sample artifacts as application source.

No duplicated runtime has been added under `work-packages/`; canonical executable code remains under `backend/`, `frontend/`, migrations, tests and CI.


## 6 December 2026 — CAP-004 Codex review corrections

- Corrected category-specific cancellation, hold and rework paths for CRM-001–CRM-005. Scenarios now address party/role lifecycle, legal identity and account hierarchy, supplier qualification, buyer/RFQ/quotation handling, and restricted party/contract/bank-detail/compliance-document changes. Initiative, range, assortment, forecast and OTB scenarios are not accepted as substitutes for CRM lifecycle coverage.
- Extended `scripts/wp01-r3-exception-scenarios.mjs` to enforce these CRM-specific paths and reject unrelated merchandising lifecycle language for the three affected scenario categories.
- Added `scripts/wp01-nfr-evidence.mjs`; the CAP-004 verifier now validates substantive evidence text separately from the WP owner field. Owner-only, evidence-only and unsupported-owner cells fail.
- Added regression cases for the CRM scenario misclassification and NFR owner-only bypass. The full 128-row verifier preserves canonical R3 IDs, task mappings, implementation states and acceptance states.
- Existing task disposition remains: PROD-WP01-005 scenario catalogue; PROD-WP01-006 exact-SHA requirement verification. PROD-WP01-004 source-to-test trace remains open. No new WP, CAP, R3, GAR or PROD-WP identifiers are created.
- Verification is pending on the exact commit produced by this branch; prior workflow results are not carried forward.


### CAP-004 NFR verification integrity follow-up — 6 December 2026

- Reject explicit placeholder/absence/pending evidence descriptions even when they contain evidence-related keywords.
- Parse evidence owners against the approved WP-00–WP-16 set, supporting valid single packages, explicit lists, ascending ranges and `all WPs`; reject nonexistent endpoints, descending or overlapping ranges and malformed tokens.
- Add focused regression coverage. All 33 current catalogue rows remain valid after the stricter rules; the evidence fields themselves are unchanged.
