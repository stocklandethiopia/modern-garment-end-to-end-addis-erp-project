# WP-02 — Ethiopia legal and regulatory localization source map

**Disposition:** tenant-isolated statutory-source governance is integrated in delivery by PR #59; the Angular regulatory source workbench is integrated by PR #60; the reusable Ethiopia locale/calendar foundation and its regulatory-workbench integration are being implemented under the existing `PROD-WP02-004` task and CAP-006/CAP-007 register mapping. This does not accept the full eight-task WP-02 package. Remaining work includes full legal source capture, source-to-rule operationalization, complete module-wide localization and end-to-end statutory/finance/payroll consumers.

## Collected source/artifacts
- `docs/localization/ethiopia.md`
- `docs/localization/ethiopia-legal-regulatory-register.md`
- `docs/hr/workforce-payroll-pension-benefits-compensation.md`
- `docs/hr/payroll-and-variable-compensation.md`
- `source-intake/stockland-garment-erp-local-v0.3.0/source/docs/modules/HR_PAYROLL.md`
- Candidate localization evidence on `work/wp03-wp14-organogram-payroll-plan-2026-11-27` and `work/wp14-ethiopia-payroll-localization-2026-11-27`: legal requirements matrix, engineering release gate, candidate calculation fixtures and rule-payload template. These candidate files are not yet canonical delivery files.

## Canonical target paths
- `docs/localization/` — source register, jurisdiction/effective-date notes and approval history.
- `backend/app/Services/Localization/` (create only when the approved bounded context requires a distinct service).
- `backend/database/migrations/` — effective-dated rules, immutable source evidence, and approval state.
- `backend/tests/Feature/` and `backend/tests/Unit/` — source version, effective-date boundary and approval-gate tests.
- `frontend/src/app/features/localization/` — authorized legal-rule review/configuration UI, not a silent rule editor.

## Remaining build / verification
Inventory every applicable federal/regional authority, source instrument, article, publication/effective date, amendment and official evidence. Store source hash, version, status, supersession, reviewer and qualified approval. Add date-boundary tests and make unverified/expired rules non-activatable. Do not calculate/activate statutory payroll or tax rules from illustrative sample CSVs alone.

## Current integrated baseline — 30 November 2026

**Authoritative cross-WP reconciliation:** `docs/audit/wp00-wp16-integrated-baseline-reconciliation-2026-11-30.md`. This dated record supersedes older task-count, candidate-PR and branch-status statements earlier in this map without deleting historical evidence.

- Existing task inventory for this package: **8** PROD-WP task IDs; checked complete in the execution plan: **0**; remaining open there: **8**.
- Current package disposition: the original PR #44 branch is a stale candidate and is not used for integration. CAP-036 reconstructs its reusable source foundations on `work/wp02-cap036-regulatory-source-governance-2026-12-01` from current delivery base `5dca0c86885bef33c8dd6348daee0dbf816026a0`; regulatory migration is renumbered to 000045 to preserve the already-merged WP-04 migration 000044. Exact-head gates are pending.
- Canonical integration branch at CAP-036 start: `delivery/autonomous-wp-01-16` at `5dca0c86885bef33c8dd6348daee0dbf816026a0`.
- Application source remains in the single canonical `backend/` and `frontend/` trees. This package map owns scope/source/evidence pointers, not a duplicate application implementation.
- The fixed WP-00→WP-16 order, existing task IDs, R3/GAR identity, architecture and human-only production/legal controls are unchanged.


## CAP-036 — WP-02 statutory-source governance engineering slice (1 December 2026)

**Task ownership:** existing `PROD-WP02-001`, `PROD-WP02-002`, `PROD-WP02-003` and `PROD-WP02-008` are the primary task owners for the portions described below; no new PROD-WP task has been created. The full eight WP-02 tasks remain open.

**Candidate:** `work/wp02-cap036-regulatory-source-governance-2026-12-01`  
**Base:** delivery `5dca0c86885bef33c8dd6348daee0dbf816026a0`  
**Migration:** `backend/database/migrations/2026_12_01_000045_create_regulatory_source_governance.php`. Existing WP-04 migration `2026_11_30_000044_create_initiative_condition_fulfillment.php` remains unchanged.

### Implemented source paths in this candidate

- `RegulatorySourceGovernanceController.php` and `RegulatorySourceGovernanceService.php` — tenant-scoped authority/instrument/version, source verification, clause, source relationship, applicability, change proposal, review, approval, activation and obligation APIs/domain workflows.
- Migration 000045 — fourteen tenant-leading, tenant-composite-key regulatory tables; forced RLS; restricted runtime grants; immutable source evidence and transition guards; exact statutory rule provenance on the existing rule version.
- `backend/routes/domain-api.php` — authenticated tenant API routes.
- `DomainCapabilityAuthorizer.php`, `AppServiceProvider.php`, `TenantDomainRoleAssignmentController.php` — domain capability definitions and the named compliance role allowlist.
- `FinanceControlService.php` — payroll rule selection requires active rule, matching activation event/hash, current source verification, APPLIES profile, same legal entity/effective period; the payroll run line receives an immutable input/result rule snapshot.
- `RegulatorySourceGovernanceWorkflowTest.php`, `DomainRlsSecurityTest.php`, `PayrollRunLineIntegrityTest.php` — PostgreSQL test coverage for source-to-activation separation of duties, latest verification decision, payroll same-entity/period provenance, RLS and immutable payroll snapshots.
- `docs/database/wp01-wp16-database-table-inventory-2026-12-01.csv` and the PostgreSQL inventory/upgrade scripts define the candidate post-migration schema contract and 000045 rollback/reapply rehearsal.

### REG-001–REG-005 task crosswalk

- REG-001 → PROD-WP02-001 (authority-by-authority primary-source inventory).
- REG-002 → PROD-WP02-002 (immutable source bytes/snapshots, versions, hashes and provenance).
- REG-003 → PROD-WP02-008 (draft change proposal, impact, test-vector and qualified-review lifecycle; PROD-WP02-003 supplies the reusable rule-version structure).
- REG-004 → PROD-WP02-008 (formal approval, activation, suspension and change monitoring).
- REG-005 → PROD-WP02-003 (effective-dated reproducible rule versions and transaction snapshot contract; downstream consumers still depend on WP-07/WP-13/WP-14).

The CAP-004 method trace and requirement-disposition rows now contain those primary task IDs and their rationale. All five `REG-001–REG-005` acceptance states remain `NOT_VERIFIED`; canonical implementation status remains `not_started` until this candidate is integrated and each acceptance scenario passes.

### Release and legal boundary

This is source-governance infrastructure, not substantive Ethiopian legal validation. No official legal instrument, clause, rate, threshold, applicability determination or professional qualification is pre-seeded or claimed verified. No rule has been activated. The code can capture a proposed source/checksum and workflow evidence; it cannot replace qualified local legal/payroll/tax/customs review. Live statutory execution, payroll posting, remittance, tax filing and payment remain disabled pending their separate approved gates.

### Remaining WP-02 work

Complete authority-by-authority official source inventory and immutable source-byte capture; full module-wide English/Amharic resources and adoption of the locale/calendar APIs by all applicable workflows; effective-dated tax, payroll, customs, FX, employment, pension, privacy/HSE/environment/product-compliance domain rule packs; full change monitoring and operational notices; requirement-specific negative/retry/concurrency/adversarial tests; per-task operator runbooks, export/restore and recovery evidence; independent qualified local reviews and approvals. This CAP is a partial source-governance implementation only.

**Exact-head evidence at PR #59 code head `b8731a95a714d6d02cfa6621fa8ea585f6d3e7d4`:** ERP CI #46528320478, combined WP-00–WP-16 #46528320497 and migration static integrity #46528320474 all PASS. PostgreSQL 18 upgrade 000032→000045 (13 migrations), restricted-role migration, 000045 rollback/reapply and forced-RLS/catalog checks pass. Observed inventory: 154 tables, 2,252 columns, 3,083 constraints, 594 indexes, 553 FKs and 150 forced-RLS tables. Backend: 176 tests / 2,146 assertions; Angular tests/build pass; combined candidate artifact 15430143951 and schema catalog artifact 15430148873. These results verify the CAP slice only; all eight PROD-WP02 task acceptances and REG-001–005 remain open/NOT_VERIFIED, and no statutory rule is activated.


## CAP-037 — Regulatory source workbench and route completion (2 December 2026)

**Existing task ownership:** `PROD-WP02-001`, `PROD-WP02-002`, `PROD-WP02-003`, `PROD-WP02-008`; no new task or work-package identifier is introduced.

**Branch / PR:** `work/wp02-cap037-regulatory-review-workbench-2026-12-01` / [PR #60](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/pull/60)  
**Base delivery:** `d23534ca77db170d3339f13d9230e01cd10d53e7`  
**Verified implementation SHA before feature-test additions:** `8475c3b3e3f7d392c0d2eeabc5978f144f7629e2`  
**Subsequent test additions:** `ca5876e4819ecf45aebdf2fd650d2ff6b1f2a36a` (component behavior tests) and `883a0b7b8140786131419ecdea95b24c2c1a9ef8` (API client contract tests); CI rerun is required for this newer branch head.

### Implemented source paths

- `frontend/src/app/features/localization/regulatory-workbench.component.ts` — tenant-aware authority, instrument/version, source-verification, clause, applicability, proposal/review/approval and obligation/occurrence orchestration.
- `frontend/src/app/features/localization/regulatory-workbench.component.html` — tabbed forms, source registers, version detail, hash display, review queues and obligation evidence forms.
- `frontend/src/app/features/localization/regulatory-workbench.component.css` — responsive component-scoped layout, register cards, forms, states and keyboard focus styling.
- `frontend/src/app/features/localization/regulatory-workbench.service.ts` — typed HTTP access to `/api/v1/regulatory` tenant endpoints.
- `frontend/src/app/features/localization/regulatory-workbench.component.spec.ts` — component loading, active-tenant boundary, command serialization and denied-capability handling tests (new candidate).
- `frontend/src/app/features/localization/regulatory-workbench.service.spec.ts` — API route, method, body and source-version linkage contract tests (new candidate).
- `frontend/src/app/app.routes.ts` and `frontend/src/app/app.component.ts` — route and navigation registration.
- `docs/architecture/application-folder-code-map.md` — updated canonical frontend source map.

### Exact-head verification already observed

On SHA `8475c3b3e3f7d392c0d2eeabc5978f144f7629e2`:
- ERP Continuous Integration [#46543307620](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46543307620): PASS; Laravel 13/PostgreSQL 18 job, Angular 22 tests/build, dependency audits and schema/migration checks passed.
- Combined WP-00–WP-16 verification [#46543307516](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46543307516): PASS; backend/database, Angular build/tests, WP-00 governance, WP-01 source integrity and combined artifact assembly all passed.
- Migration static integrity [#46543308841](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46543308841): PASS.

The two added regulatory UI/API test files post-date this verified SHA, so they must run on the latest branch head before this CAP increment is merged. This exact-SHA distinction is a technical verification rule, not a request for owner sign-off.

### Engineering policy

The submitted project legal evidence package is an accepted project input. Do not request a duplicate owner submission or formal project acceptance. Link existing source registers and evidence to executable workflows and rule versions. Preserve legal-source provenance and domain-level controls required for actual statutory actions. No Product Owner sign-off is required for code, PR merge, integration release or GitHub engineering verification.


## PROD-WP02-004 — Ethiopia locale and calendar pack (existing CAP-006 / CAP-007 task linkage)

**Canonical base at start:** `delivery/autonomous-wp-01-16` at `fa3d34cd88a3bca19a29fcac072f7e56abd3aaa3`.  
**Working branch:** `work/wp02-cap038-ethiopia-locale-calendar-2026-12-02`.  
**Task identity:** existing `PROD-WP02-004`; no new PROD-WP task or CAP identifier is created.

### Runtime source paths

- `frontend/src/app/core/localization/ethiopian-calendar.ts` — strict Gregorian/Ethiopian date parsing and bidirectional conversion.
- `frontend/src/app/core/localization/ethiopia-locale.service.ts` — active-tenant `locale` and IANA `timezone`, English/Amharic date labels, date-time conversion, ETB/ISO currency and number presentation, local address formatting and document-number pattern rendering.
- `frontend/src/app/core/localization/ethiopian-date-input.component.*` — standalone accessible Angular ControlValueAccessor/Validator supporting Gregorian and Ethiopian entry.
- `frontend/src/app/core/date-input.ts` — preserved browser-local helper plus tenant-IANA-zone conversion.
- `frontend/src/app/features/localization/regulatory-workbench.component.*` — 14 source/effective-date fields use the calendar-aware input; date-time observations are converted from tenant wall-clock values to UTC instants before submission.

### Engineering behavior and verification scope

- Date-only API values remain canonical Gregorian `YYYY-MM-DD` regardless of the calendar selected for entry.
- Ethiopian calendar conversion covers 12 thirty-day months, Pagume and sixth-day leap boundaries; both conversion directions and known New Year anchors have regression tests.
- Date-time fields use the tenant's configured IANA time zone. Non-existent and ambiguous DST wall-clock values are rejected; UTC timestamps are rendered back into tenant context.
- ETB is the Ethiopia locale default; other ISO currencies can be formatted without inventing exchange rates.
- English/Amharic calendar month names and local address labels preserve Unicode.
- Document-number patterns support Gregorian/Ethiopian date tokens and a sequence placeholder; sequence allocation remains server-side and transactional.

This is a locale/calendar engineering increment, not whole-task acceptance. Full module-wide adoption, complete resource catalogs, other country packs, all local number/document/address rules and the remaining WP-02 statutory source/rule/domain consumers continue as existing task work.


## 2 December 2026 — tenant-private statutory source byte intake (existing PROD-WP02-001 / PROD-WP02-002)

**Canonical base:** `delivery/autonomous-wp-01-16` at `ab3955db0957a183b28f9f25975812c5608ea391`.  
**Working branch:** `work/wp02-regulatory-source-private-upload-2026-12-02`.  
**Task mapping:** existing `PROD-WP02-001`, `PROD-WP02-002`, `PROD-WP02-008`; retains CAP-006/CAP-007 ownership. No new task, CAP or acceptance ID is created.

### Implemented source ownership

- `backend/app/Http/Controllers/Localization/RegulatorySourceGovernanceController.php` — registry-capability protected multipart statutory-source upload endpoint; it fixes document type to `STATUTORY_SOURCE` and access classification to `RESTRICTED`.
- `backend/routes/domain-api.php` — rate-limited `POST /api/v1/regulatory/source-documents/upload`.
- `backend/app/Services/Integration/DocumentIntegrationService.php` — existing private tenant document store; computes SHA-256 from bytes, records tenant-scoped metadata, performs compensating object deletion on metadata failure and chooses object extensions from detected MIME rather than a client-supplied suffix.
- `backend/tests/Feature/DocumentIntegrationStorageTest.php` — private tenant path, server hash, exact-byte checksum verification, statutory source metadata and non-trusted file-extension regression tests.
- `frontend/src/app/features/localization/regulatory-workbench.service.ts` — typed multipart upload client; no public storage URL or object path is returned.
- `frontend/src/app/features/localization/regulatory-workbench.component.*` — upload controls for initial instrument capture and later immutable versions; returned document UUID/SHA are filled as read-only form values. The form refuses registry submission without a successful private upload during the current form session.
- `frontend/src/app/features/localization/regulatory-workbench.*.spec.ts` — HTTP multipart and component workflow tests.

### Storage, authorization and acceptance boundary

- Upload requires the existing `regulatory.register-instrument` tenant capability; this does not broaden the generic `documents.register` role matrix.
- Maximum upload is 100 MiB; MIME types are checked server-side against the existing ERP document allow-list; object keys are random and tenant-namespaced.
- The server selects the fixed `STATUTORY_SOURCE` / `RESTRICTED` metadata; it calculates SHA-256 and returns only document UUID, document code, original filename, media type, byte size, checksum, classification status, access classification and uploaded timestamp.
- No client-supplied object path, disk name, document type, checksum or public URL is accepted as authority for storage.
- The upload's checksum is a captured-byte integrity value, not an official-source truth decision. `verifySource` continues to require a distinct verifier, qualification reference, explicit official-source confirmation, checksum confirmation and complete legal metadata. Clause, applicability, proposal, independent review, approval and activation remain separate actions.
- No legal values, employment/pension rates, payroll calculations or activation flags change. The payroll employee-master/statutory release flags remain false.


## 6 December 2026 — source-pinned Ethiopia authority discovery and selected tenant import

**Existing task ownership:** PROD-WP02-001 / PROD-WP02-002 / PROD-WP02-008; CAP-006 / CAP-007. No new task, CAP or acceptance identifier is created.  
**Working branch:** `work/wp02-regulatory-source-private-upload-2026-12-02`.  
**Canonical delivery refresh:** the existing work branch was refreshed with the then-current `delivery/autonomous-wp-01-16` commit `5b325a12e36d14f01915ae37f78204a3dbb37806` before further implementation. The PR is still open; no delivery merge is claimed.

### Source catalogue and backend layer

- `backend/resources/regulatory/ethiopia-authority-catalogue.v1.json` — versioned 1.0.0 discovery catalogue containing 11 uniquely named source-directory authority records and all 14 authority/sector mappings from the pinned Section 2 directory.
- The catalogue is derived only from `docs/localization/ethiopia-legal-regulatory-register.md` (Git blob `769dd9b48cf95994ae9a2e9cbe8374dff946dbfd`) and `docs/localization/ethiopia.md` (Git blob `63842bbcf94086a5765fd44f5cecef0a98d18d74`). A CI verifier computes Git blob SHA-1 from the checked-out bytes and checks those pins.
- Where the source files do not classify an authority into the runtime authority-level enum, the catalogue records `OTHER` with an explicit mapping explanation rather than asserting a federal, regional or professional classification not stated by the sources.
- Ministry of Justice cross-index paths are retained on the relevant sector mappings. Establishment-specific regional revenue, labour, municipal, investment and licensing authorities remain unresolved and non-importable until an establishment context and official source are supplied. The unnamed personal-data-designated authority is not fabricated.
- No legal instrument, statutory rate, tax table, employment threshold, applicability outcome, payroll rule or statutory activation is inserted by the catalogue.

### Authenticated API, tenant persistence and replay behavior

- `GET /api/v1/regulatory/authority-catalogue` is guarded by `regulatory.view-registry` and overlays only the active tenant's import state.
- `POST /api/v1/regulatory/authority-catalogue/import` is guarded by `regulatory.manage-authorities`, rate limited, and accepts a catalogue version, an explicit selection of authority codes and a reason.
- `RegulatorySourceGovernanceService::importAuthorityCatalogue()` validates the current catalogue version and selected codes, locks the tenant/catalogue/authority key in PostgreSQL, and uses the existing tenant-unique integration-outbox event key as its replay receipt. The same request returns the original `ALREADY_IMPORTED` receipt without another authority record or duplicate catalogue audit/outbox event.
- A pre-existing tenant authority code is reused only when its registered name, classification, jurisdiction, official website, domains and sector codes match the catalogue; a conflicting tenant record is rejected for explicit reconciliation.
- Each first import records source catalogue version/hash and both source pins in the outbox/audit evidence. The event explicitly records `rule_seeded=false` and `statutory_activation=false`. Existing tenant RLS and domain capability gates remain in force; no new cross-tenant API path is introduced.

### Angular workbench and regression coverage

- `frontend/src/app/features/localization/regulatory-workbench.service.ts` — typed catalogue GET/import contracts.
- `regulatory-workbench.component.ts` and `.html` — source pins, catalogue version/hash, eleven selectable source entries, official source links, sector coverage, unresolved-scope display, import reason, explicit selected import and stale-tenant response suppression.
- `regulatory-workbench.component.css` — responsive catalogue list and selection controls.
- The existing source upload handler also now invalidates responses after tenant/instrument changes; source bytes/hash cannot be attached to a different selected instrument after a delayed upload response.
- `backend/tests/Feature/RegulatorySourceGovernanceWorkflowTest.php` covers source pins, catalogue scope, unknown/stale code rejection, and idempotent import/audit/outbox behavior; `backend/tests/Feature/RegulatoryAuthorityCatalogueApiTest.php` exercises authenticated tenant HTTP routes, domain-role denial, allowed read/import and replay persistence.
- `backend/tests/Feature/DocumentIntegrationStorageTest.php` adds a forward-only pipe-stream checksum regression. `DocumentIntegrationService::verifyStoredDocumentChecksum()` now consumes the newly opened storage stream from byte zero without assuming `fseek()` support.
- `frontend/src/app/features/localization/regulatory-workbench.component.spec.ts` covers delayed tenant/instrument upload responses plus explicit catalogue selection/import and delayed tenant-change suppression.
- `scripts/verify-ethiopia-authority-catalogue.mjs` is wired into the ERP CI workflow to verify both source Git blob pins and the discovery-only/non-activation policy on the exact PR commit.

### Verification boundary

This is a code increment within the existing WP-02 CAP/task ownership, not whole-WP-02 acceptance. The source upload byte/hash integrity, source-catalogue discovery and selected authority import are distinct from official instrument verification, full legal-source completeness, clause evidence, establishment applicability, qualified professional review, compliance approval, and statutory activation. Run ERP CI, migration/static checks and combined WP verification on the latest PR head before any merge. Keep WP-03+ work in its existing fixed sequence and preserve all 128 R3 implementation states.



### Authorization schema dependency

The seven regulatory role codes already exist in the CHECK constraint added by the existing WP-02 governance migration `backend/database/migrations/2026_12_01_000045_create_regulatory_source_governance.php`. The new API tests verify this existing persisted-role boundary; no additional migration is needed. Existing domain-role RLS, separate owner approval, immutable grant terms and membership-change revocation remain unchanged.


## 6 December 2026 — official-source change monitoring (existing PROD-WP02-008 / REG-001–REG-005)

**Existing ownership:** PROD-WP02-008; CAP-006 / CAP-007; REG-001 through REG-005. No new task, CAP or R3 identifier is created.  
**Working branch:** \`work/wp02-cap008-official-source-monitoring-2026-12-06\`.  
**Canonical base:** \`delivery/autonomous-wp-01-16\` at \`24015dac510fbb15feafa1f31a387be0656f8f1f\`.

### Executable source-monitor layers

- \`backend/database/migrations/2026_12_06_000047_create_regulatory_source_monitoring.php\` adds tenant-scoped monitor configuration and append-only observation history. Both tables use forced RLS and least-privilege \`app_runtime\` grants; observations cannot be updated or deleted.
- \`backend/app/Services/Localization/RegulatorySourceMonitorService.php\` polls only explicitly enabled immutable instrument versions. It checks HTTPS and the issuing authority's registered domain allowlist, refuses redirects and IP-literal/localhost hosts, sends ETag/Last-Modified conditional headers, streams with a 10 MiB response ceiling, and records response SHA-256/status/metadata only.
- \`backend/app/Console/Commands/MonitorOfficialRegulatorySources.php\` exposes \`php artisan regulatory:monitor-official-sources\`. A PostgreSQL advisory lock prevents overlapping runs. Tenant reads/writes use the runtime connection and transaction-local \`app.current_tenant_id\`; the migration connection is used only to enumerate tenant IDs needing a due-check pass.
- \`backend/routes/console.php\` schedules the monitor every 15 minutes. The deployment must invoke Laravel Scheduler with \`php artisan schedule:run\` every minute.
- \`backend/app/Services/Localization/RegulatorySourceGovernanceService.php\`, \`RegulatorySourceGovernanceController.php\` and \`backend/routes/domain-api.php\` expose tenant capability-protected GET/PUT monitoring configuration/history for one exact instrument version.
- \`frontend/src/app/features/localization/regulatory-workbench.service.ts\` and \`regulatory-workbench.component.*\` expose opt-in enable/pause controls and observation history for the selected immutable source version.
- \`docs/runbooks/ethiopia-regulatory-source-monitoring.md\` documents operator review, schedule execution, source-change response and recovery.

### Detection and legal-control behavior

- First successful response creates a \`BASELINED\` fingerprint; matching content creates \`UNCHANGED\`; HTTP 304 creates \`NOT_MODIFIED\`; changed response bytes create \`CHANGED\`.
- A \`CHANGED\` outcome moves the watch to \`REVIEW_REQUIRED\`, records an immutable observation, and stops further checks for that source version. The operator must capture a new private source document and a new immutable instrument version.
- Network/HTTP/safety failures create \`ERROR\` or \`UNAVAILABLE\` observations and remain retryable after the configured interval.
- Monitoring never downloads into the statutory evidence store, overwrites captured source bytes, edits clauses or rule payloads, changes source verification, or automatically creates/activates statutory rules.

### Regression evidence

- \`backend/tests/Feature/RegulatorySourceGovernanceWorkflowTest.php\`: baseline → changed bytes → review hold with no statutory rule mutation; redirect refusal.
- \`frontend/src/app/features/localization/regulatory-workbench.service.spec.ts\`: GET/PUT monitor API route contracts.
- Exact-head ERP CI, migration-static integrity and combined WP-00–WP-16 verification must pass on the final PR SHA before integration. This is a source-monitoring increment, not whole-WP-02 completion.

The 128 R3 requirement IDs and their implementation/acceptance state fields are unchanged; REG-001–REG-005 remain \`PARTIAL_FOUND_NOT_ACCEPTED\` until the remaining source inventory, rule packs, runtime consumers, local legal evidence and task-level verification are complete.


## 6 December 2026 — Ethiopia legal-source discovery catalogue (existing PROD-WP02-001 / PROD-WP02-002; CAP-006 / CAP-007)

**Active branch:** \`work/wp02-cap009-legal-source-discovery-catalogue-2026-12-06\`.  
**Canonical base:** \`delivery/autonomous-wp-01-16\` at \`017a103a0405863bc48fac2667c13387e7faeb76\`.  
**Source input:** accepted \`docs/localization/ethiopia-legal-regulatory-register.md\`, pinned by Git blob SHA-1 \`769dd9b48cf95994ae9a2e9cbe8374dff946dbfd\`.

### Code layers

- \`backend/resources/regulatory/ethiopia-legal-source-catalogue.v1.json\` — versioned discovery-only catalogue of 33 distinct HTTPS source references already present in the accepted legal register, including official file links, official indexes and catalogue records.
- \`scripts/verify-ethiopia-legal-source-catalogue.mjs\` — recalculates the accepted source register Git blob SHA-1 and validates all 33 source URLs, hosts, identifier/sector metadata, unique codes and non-activation policy. ERP CI runs it on the exact commit.
- \`backend/database/migrations/2026_12_06_000048_create_regulatory_legal_source_discovery_items.php\` — tenant-scoped discovery records, forced RLS, app_runtime SELECT/INSERT only and immutable database trigger.
- \`RegulatorySourceGovernanceService\`, \`RegulatorySourceGovernanceController\` and \`backend/routes/domain-api.php\` — tenant capability-protected GET/POST catalogue and selection import, idempotent by tenant/catalogue version/source code, with audit/outbox evidence.
- Angular regulatory workbench presents the source URLs, source-register sections, sector mappings, host-directory hint, capture/verification/applicability/activation state and explicit selection/reason for tenant import.

### Legal and issuer boundary

This catalogue is a discovery index derived from the accepted research register. A source URL host-directory code is stored only as a host hint, not as an issuing-authority or legal-issuer determination. Entries are not regulatory instruments. Import creates no \`regulatory_instruments\`, source version, source-verification record, clause, applicability profile, statutory rule, payroll/tax rate or activation event. All rows remain DISCOVERED / NOT_CAPTURED / NOT_VERIFIED / NOT_DETERMINED / NOT_ACTIVE until the separate private source capture and independent legal-governance workflow is completed.

### Verification

Regression tests cover the pinned 33-entry catalogue, tenant import replay/idempotency only when the stored and current catalogue SHA-256 match, same-version content-drift rejection, audit/outbox receipt, unknown code/stale version rejection and absence of statutory rule creation. A conflicting same-code/same-version row with a different content hash is surfaced as CONTENT_CONFLICT, rejected by the backend importer, and disabled in Angular until a new catalogue version is published. Frontend tests cover GET/import routes, workbench selection and conflict handling. The PostgreSQL inventory includes the tenant discovery table; exact-head ERP CI, migration static integrity and combined WP-00–WP-16 verification are required before merge.

The PostgreSQL upgrade rehearsal in `scripts/verify-postgresql-upgrade.sh` now carries migration 000048 in the ordered train and independently rolls back/reapplies 000048, 000047 and 000046, verifying discovery-table RLS, its tenant policy and immutable trigger while preserving the existing source-monitor and inventory-payload controls. The source-register SHA-1 check still pins the repository-root register; only the Laravel test path was corrected to resolve that same root-level file.

This is an executable source-discovery increment under existing task/CAP ownership. It does not close CAP-006 or CAP-007, PROD-WP02-001/002/008 or whole WP-02; actual official instrument capture, regional/establishment source completeness, professional legal review, effective-dated rule/domain integration and downstream payroll/finance evidence remain in scope. The WP-01–WP-16 fixed sequence and all 128 R3 implementation states remain unchanged.


## 6 December 2026 — tenant-aware localization across ERP workbenches (existing PROD-WP02-004 / CAP-006–CAP-007)

**Working branch:** `work/wp02-tenant-locale-runtime-adoption-2026-12-06`.  
**Base includes the in-flight CAP-008 monitoring code at:** `9185cfee10834d556f464a3d8a62c0fd6dacef88`.  
**Existing ownership:** PROD-WP02-004 and its existing CAP-006/CAP-007 mapping; no task, CAP, R3 or GAR identifier is created.

### Shared executable formatting layer

- `frontend/src/app/core/localization/tenant-format.pipes.ts` defines standalone impure Angular pipes that read the active tenant's existing `EthiopiaLocaleService`: `tenantDate` (Gregorian, Ethiopian or both calendars), `tenantTimestamp` (tenant IANA time zone), `tenantNumber` (locale-aware decimal presentation), and `tenantCurrency` (ETB default or an explicit ISO currency code).
- Persisted API date-only values remain canonical Gregorian `YYYY-MM-DD`; timestamps remain UTC instants. The pipes only change presentation and do not mutate stored values or apply FX conversion.
- Null/malformed display values resolve to a neutral em dash so a single invalid field cannot break a workbench render.

### Tenant-facing workbench adoption

- `frontend/src/app/features/enterprise/tenant-members.component.*`
- `frontend/src/app/features/manufacturing/manufacturing-routes.component.*`
- `frontend/src/app/features/merchandising/evidence-policy-workbench.component.*`
- `frontend/src/app/features/merchandising/initiatives.component.*`
- `frontend/src/app/features/merchandising/market-insights.component.*`
- `frontend/src/app/features/merchandising/merchandising-dashboard.component.*`
- `frontend/src/app/features/merchandising/planning-workbench.component.*`
- `frontend/src/app/features/merchandising/range-planning.component.*`
- `frontend/src/app/features/product-development/product-development.component.*`
- `frontend/src/app/features/product-development/sample-fit.component.*`
- `frontend/src/app/pages/overview/overview.component.*`

Tenant business date/time and number display now uses the shared tenant format pipes rather than browser-default Angular date/number formatting. Platform-wide operator and tenant administration views retain explicit UTC presentation because they are global control-plane records, not tenant business screens.

### Regression coverage

- `frontend/src/app/core/localization/tenant-format.pipes.spec.ts` covers Gregorian/Ethiopian and Amharic rendering, tenant IANA time-zone switching, number/currency output, and null/malformed values.
- Existing `EthiopiaLocaleService`, Ethiopian calendar, date-input and regulatory workbench tests remain authoritative for conversion boundaries and tenant date/time behavior.

This is a runtime localization adoption increment, not whole-task completion. Additional domain-specific forms, document-number policies, address fields, complete Amharic resource catalogs, legal-source/rule packs and task-level end-to-end scenarios remain part of the existing PROD-WP02 tasks. No legal value, exchange rate, statutory rule or activation state is introduced.


## 6 December 2026 — tenant-aware Ethiopian date and tenant-local datetime form controls (existing PROD-WP02-004 / CAP-006–CAP-007)

**Working branch:** `work/wp02-ethiopian-date-time-input-2026-12-06`.  
**Canonical base:** `delivery/autonomous-wp-01-16` at `c7ac7d47204ad2cc34994bf0c15357cbba9bc36d`.  
**Existing ownership:** PROD-WP02-004 and the existing CAP-006/CAP-007 mapping; no new task, CAP, R3 or GAR identity is created.

### Canonical date-only entry

- The existing `EthiopianDateInputComponent` is adopted across manufacturing route effective dates, evidence-policy dates, conditional initiative review date, forecast and OTB dates, range/assortment timelines, product-brief delivery need-by dates and sample required/session dates.
- Forty-two date-only business fields now use the CVA. It retains date-only semantics: the form/API value remains canonical Gregorian `YYYY-MM-DD`, while the operator may select Gregorian or Ethiopian calendar entry, including Pagume/leap-year behavior.
- Optional fields use nullable form controls; required controls keep their existing domain validators and the control's own required-state validator. Empty optional input is sent as null by the existing API mapping rather than as an empty string or a stale previous value.

### Tenant-local datetime entry

- `frontend/src/app/core/localization/tenant-datetime-input.component.*` provides a reusable standalone CVA/validator for tenant-facing `datetime-local` values.
- The control reads the authenticated tenant IANA time zone from `EthiopiaLocaleService`, displays persisted UTC instants in that zone, and converts edits back to UTC ISO instants using the existing DST-aware conversion routine.
- Nonexistent and repeated DST wall-clock values are rejected; the last valid UTC form value is preserved and the control remains invalid until corrected. Tenant switching refreshes the displayed wall time without changing the stored instant.
- Market-insight observed-at time and pricing/promotion effective instants now use this control. Their submit handlers send the explicit UTC form value directly; browser `Date` parsing and `getTimezoneOffset()` conversion were removed from these paths.

### Regression coverage

- `ethiopian-date-input.component.spec.ts` now covers a required Ethiopian/Gregorian calendar CVA in addition to canonical-value, conversion, leap Pagume, invalid entry, touched and disabled paths.
- `tenant-datetime-input.component.spec.ts` covers Addis Ababa and New York zone rendering, UTC round-trip, tenant-zone switch, DST gap/overlap rejection, malformed/empty optional values, required validation, touched and disabled state.
- `ethiopia-locale.service.ts` provides matching English and Amharic hint/error messages. Application code map records the new controls and form adoption paths.

Date-only values remain date-only. Datetime values remain explicit instants. No currency conversion, statutory rate, legal interpretation or activation state is introduced. This is a continuation of PROD-WP02-004, not whole-WP-02 completion; document numbering, full locale resource coverage, legal-source capture/rule packs and remaining localization tasks remain in scope.


### Additional tenant form adoption — same PROD-WP02-004 / CAP-006–CAP-007 increment

- Date-only entry uses the existing Gregorian/Ethiopian CVA in manufacturing route effective windows, evidence-policy effective windows, initiative conditional review, planning forecast/OTB periods, range/assortment season and delivery timelines, product brief delivery need-by, sample required-by/session date and tenant organization structure (unit/position/manager/reporting effective windows).
- The organization-structure workbench no longer seeds a 2026 effective date into new records. Required start dates begin empty and remain validated; end dates are nullable.
- Regulatory source-instrument and source-version `source_observed_at`, market insight `observed_at`, price-list effective instants, and promotion start/end instants now use `TenantDateTimeInputComponent`. The component writes UTC ISO instants into the form; each request sends that value directly instead of re-parsing a local browser string.
- The two regulatory source-observation forms no longer use the local-time-to-UTC helper because the reusable CVA owns the single conversion boundary. Existing timezone-aware display remains in `EthiopiaLocaleService`.
- Platform-wide operator effective-window dates remain outside tenant-calendar adoption as global control-plane dates.

The date-only and datetime controls are not interchangeable: date-only API values remain Gregorian `YYYY-MM-DD`; datetime values are UTC instants. The new component tests cover the IANA-zone round-trip, tenant-zone changes and DST rejection, while Ethiopian date input tests include required and nullable values. No legal source capture/verification, statutory rule value, currency conversion or activation is inferred by this UI work.

 
## 6 December 2026 — VAT Amendment Regulation 596/2026 source-date provenance (existing PROD-WP02-001 / PROD-WP02-002 / CAP-006–CAP-007)

**Branch:** `work/wp02-cap006-vat-amendment-596-2026-12-06`.  
**Canonical base:** `delivery/autonomous-wp-01-16` at `21b357c16621472e37a0dca1d02a0af15c2a54bd`.  
**Catalogue:** `backend/resources/regulatory/ethiopia-legal-source-catalogue.v1.json`, version 1.1.0, 34 entries; new item `ET-LEGAL-034`.

### Implemented source and data layers

- `docs/localization/ethiopia-legal-regulatory-register.md` now records Regulation No. 596/2026 with two independently sourced dates: Gazette publication/effective date 27 October 2026 and Ministry of Justice register listing date 3 December 2026. It identifies Federal Negarit Gazette 33rd Year No. 2, pages 20308–20312, and links the official Gazette PDF and MoJ Finance & Tax index.
- The catalogue is versioned from 1.0.0 to 1.1.0 rather than mutating the prior catalogue identity. The previous 33 discovery records are retained; the new 34th record links the PDF and index page, records related instruments and sector mappings, and leaves capture, integrity verification, official verification, applicability and activation in their non-complete states.
- `backend/database/migrations/2026_12_06_000049_add_legal_source_date_provenance.php` adds tenant-row fields for source publication date, authority listing date, listing URL and Gazette publication reference. Pair constraints prevent a date/reference or listing date/URL from being stored incompletely. The existing app_runtime table-level SELECT/INSERT privileges are unchanged and remain governed by forced tenant RLS; no additional grant is required for added columns.
- `RegulatorySourceGovernanceService.php` validates the 1.1.0 schema and date/HTTPS provenance, writes the new fields into the immutable tenant discovery snapshot, and includes them in the transactional audit/outbox payload.
- `scripts/verify-ethiopia-legal-source-catalogue.mjs` checks the 34-entry catalogue, exact register Git blob SHA, official URL/host pins, the two source dates and their distinction, and the no-rule/no-activation boundary.
- `RegulatorySourceGovernanceWorkflowTest.php` verifies both dates survive tenant import into the database and outbox event, while no instrument or statutory rule is created.

The exact-SHA PostgreSQL upgrade rehearsal (`scripts/verify-postgresql-upgrade.sh`) now includes migration 000049 in the 17-step upgrade train and verifies independent rollback/reapply of the four date columns, two pair constraints and the existing app_runtime table-level SELECT/INSERT privileges while preserving the existing source-discovery table's forced RLS, tenant policy and immutability trigger.

### Boundary retained

The PDF is publicly listed, but its bytes have not yet been captured and read-back hashed in the tenant-private source store. ET-LEGAL-034 therefore remains DISCOVERED / NOT_CAPTURED / NOT_VERIFIED / NOT_DETERMINED / NOT_ACTIVE. Its Gazette content is source-register evidence only. No VAT registration, cash transaction, input-credit/refund, exemption or repeal rule is seeded, interpreted as tenant applicability, or activated by this increment. Source capture, full version/clause verification, applicability, qualified local tax/legal review and approved test vectors remain required under the existing WP-02 tasks.

This is an executable extension of the existing WP-02 source inventory/provenance builder, not whole-WP-02 completion and not a new CAP/R3/PROD-WP item.

