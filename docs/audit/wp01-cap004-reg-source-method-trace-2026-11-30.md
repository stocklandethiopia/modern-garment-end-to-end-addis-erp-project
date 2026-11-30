# WP-01 CAP-004 method-level trace — WP-02 Ethiopia legal and regulatory localization

**Trace date:** 30 November 2026  
**Source baseline:** immutable WP-01 R3 archive SHA-256 `44f69b36d6ed389633d4e305dacfa825fbdffb99d78cc903e3f050761811a6e7`  
**Target requirements:** REG-001 through REG-005, all allocated to WP-02.  
**Disposition:** candidate source paths inspected; full WP-02 acceptance is NOT VERIFIED.

## 1. Requirement source and acceptance model

All five REG records name the Ethiopia Legal and Regulatory Owner as business owner. Primary roles: Legal Counsel, Ethiopia Compliance Owner, Tax Reviewer, HR Compliance, Customs Reviewer and Auditor. Trigger: new law/directive, authority notice, compliance due date or statutory configuration request. The common workflow is primary source registration → verify jurisdiction/applicability/version/effective date → analyze impact → qualified review → test → accountable owner approval → activate → verify outcome.

The immutable R3 requirements and acceptance IDs are:

| ID | Required outcome | Acceptance |
|---|---|---|
| REG-001 | Maintain an authority-by-authority register across labour, tax, pension, customs, FX, licensing, privacy, environment, HSE and product compliance. | AT-REG-001 |
| REG-002 | Capture primary instrument, authority, clause, jurisdiction, publication/effective/expiry dates, applicability, URL/file hash and verification state. | AT-REG-002 |
| REG-003 | Process new instruments as draft change proposals with impact analysis, affected transaction/module mapping, test vectors and qualified local review. | AT-REG-003 |
| REG-004 | Require explicit authorized approval before statutory activation; unknown or conflicting scope must stay blocked, never guessed. | AT-REG-004 |
| REG-005 | Preserve the exact legal-rule version and calculation snapshot used by every posted payroll, tax, customs, inventory valuation and finance transaction. | AT-REG-005 |

## 2. Current source-path findings

### Existing legal-source documentation

- `docs/localization/ethiopia-legal-regulatory-register.md` (blob SHA `769dd9b48cf95994ae9a2e9cbe8374dff946dbfd`): provides primary authority directory and sector coverage, source-of-truth hierarchy, legal-source checkpoints and the rule that executable statutory values require current complete instruments, applicability, commencement/effective date and qualified local approval.
- `docs/localization/ethiopia.md` (blob SHA `a48244b85f7dc4f17ca51d1b216dbb32f41ab168`): defines country-pack boundaries, source discipline, required rule metadata and activation controls.
- `docs/hr/payroll-and-variable-compensation.md` (blob SHA `926d66a77f7bea9a7e2aba24ebcc9d876b306573`): specifies employee/vendor/creator/reseller classification separation and payroll controls; expressly not a legal approval.
- These documents are useful source inventories and domain-policy specifications. They do not implement a versioned statutory-source register workbench or prove all REG AT scenarios.

### Database and application source

- Migration `backend/database/migrations/2026_11_26_000020_create_finance_and_payroll_review_foundation.php` (blob SHA `2b163afbe8443c2518ffd4bb7d114aee2f4f99f7`) creates `statutory_rule_versions` with tenant, jurisdiction, rule domain/code, authority/title/source reference, source SHA-256, publication date, effective-from/to dates, rule payload, verification state, verifier/time and professional approval reference. It includes tenant uniqueness, effective-date and hash checks, and requires verifier/time/reference for PROFESSIONAL_APPROVED.
- Migration `backend/database/migrations/2026_11_29_000039_require_stored_statutory_source_document.php` (blob SHA `54d299eb02df985f57f1d12146681dd221bf7c84`) adds a stored source-document UUID and tenant-composite foreign key to `document_assets`; a professionally approved statutory rule must have a source document.
- `backend/routes/domain-api.php` (blob SHA `a138747adc2b77e5ef9abddf2e8a14fdf4b89701`) exposes finance journal and payroll draft/line/submit/professional-decision routes, but no statutory-rule CRUD, source intake, applicability, change-proposal, legal-impact, clause-review or activation endpoint was found.
- `backend/app/Http/Controllers/Finance/FinanceControlController.php` (blob SHA `0584e1be6cc6abab2fcac7db449cc24c40f4eb92`) implements journal and payroll draft endpoints, including submit and professional-decision. It does not expose legal source register or statutory-rule authoring operations.
- `backend/app/Services/Finance/FinanceControlService.php` (blob SHA `f152e585fc6266b42f25469bd8e6b02f9fbb0b23`) consumes only already professionally-approved rules, requires jurisdiction and entire period coverage, freezes a statutory-rule snapshot, requires exactly one income-tax and pension rule, verifies private stored legal-document references and hash evidence, and requires an independently evidenced tax-base legal opinion. It checks payroll line evidence hashes and server-side calculation snapshot integrity. No source registration, rule review lifecycle or activation service was found.
- `backend/app/Services/Payroll/EthiopiaPayrollCalculator.php` (blob SHA `a985d00407320c641dcd7f29681e70c95c178819`) has a candidate-only calculation path and a separate approved-rule calculation path. It requires professional approval, effective dates, independent tax-base method approval and source-backed evidence; candidate calculations are explicitly not payroll.
- `backend/app/Services/Integration/DocumentIntegrationService.php` (blob SHA `b0cab5932c76867714049dbbc4b6261cee7de6f0`) supports private tenant document upload, metadata/checksum verification and human-reviewed extraction. It is a reusable document evidence primitive, not a legal authority registry or statutory rule change workflow.
- `backend/app/Http/Controllers/Integration/DocumentIntegrationController.php` (blob SHA `c58b33af02fb0dbdd322eee4d417ae833e095200`) exposes document upload/register/extraction/review. No endpoint binds extracted instrument text to an Authority/Instrument/Clause/LegalRuleVersion proposal.

### Existing tests

- `backend/tests/Unit/EthiopiaPayrollCalculatorTest.php` (blob SHA `a089e267d9026a78c93ee2f520db8f2ce3b1bdd6`) covers candidate calculations, employee-versus-provider classification, progressive tax band completeness, pension treatment, evidence requirements, source/period coverage and independent tax-base approval. It does not test REG source lifecycle.
- `backend/tests/Feature/PayrollRunLineIntegrityTest.php` (blob SHA `b044e001caf49c95c3c2c65711c5a668d9371f54`) checks runtime DB role cannot update/delete payroll lines and that insert-draft-only/immutable triggers exist.
- `backend/tests/Feature/DocumentIntegrationStorageTest.php` (blob SHA `45869a1a3d0a24f8b359f68a034fdb083c20e388`) tests private uploaded object and tenant-scoped metadata plus compensation when metadata persistence fails.
- No dedicated REG source register, legal-change proposal, authority applicability, qualified rule activation, expiry/supersession or cross-domain historical transaction snapshot acceptance test was found in these inspected source families.

## 3. Requirement-by-requirement disposition

| Requirement | Existing source support | Missing capability/evidence | Current state |
|---|---|---|---|
| REG-001 | Legal/regulatory documentation and statutory_rule_versions table cover authority names and a small rule catalogue concept. | Actual authority-by-authority CRUD; regional/city authority hierarchy; obligation calendar; ownership; source update/monitoring; complete domain coverage; operator UI and AT. | PARTIAL_SOURCE_CANDIDATES / NOT_VERIFIED |
| REG-002 | statutory_rule_versions stores source authority/title/reference/SHA, publication/effective dates, jurisdiction and verification state; document_assets supports private file/hash verification. | Clause identity and citations, URL canonicalization, publication/expiry semantics, applicability facts, source revision/relationship, authoritative fetch snapshot, source hash verification during authoring and UI; adversarial missing/stale/mismatched evidence tests. | PARTIAL_SOURCE_CANDIDATES / NOT_VERIFIED |
| REG-003 | Existing documentation explains source hierarchy and payroll consumes frozen approved evidence; document extraction can stage a document for human review. | Legal instrument draft proposal, impact assessment, module/transaction mapping, test-vector authoring, legal reviewer workflow, change comparisons, notification and qualified approval. No service/API/UI currently joins these steps. | PARTIAL_SOURCE_CANDIDATES / NOT_VERIFIED |
| REG-004 | Payroll calculation and rule consumption fail closed unless source evidence and professional approval are present; approval metadata is stored. | General statutory-rule activation transition with actor capability/scope, distinct proposal submitter/reviewer/activator, two-person or DoA policy, conflict/unknown applicability hold, activation audit and negative tests across tax/VAT/withholding/customs/FX/labour/pension. Payroll consumer checks alone are not general activation acceptance. | PARTIAL_SOURCE_CANDIDATES / NOT_VERIFIED |
| REG-005 | Payroll drafts freeze statutory_rule_set and calculation evidence; payroll line hashes and immutable triggers preserve run evidence. | Apply the same pinned legal rule/evidence snapshot to every finance tax, VAT/withholding, customs, FX and inventory valuation transaction; prove posted transaction references are immutable and reproduce under old rule versions after amendments/supersession; add historical replay/close tests. | PARTIAL_SOURCE_CANDIDATES / NOT_VERIFIED |

## 4. Source-model gaps to implement

The current `statutory_rule_versions` table is a rule-consumption store, not the full legal source-of-truth model requested by REG. The complete bounded-context model needs (names remain subject to the domain owner and CAP-004 mapping):

1. Authority master and issuing authority hierarchy (federal, regional, city and delegated authority), source domains, jurisdictions, official domains, responsible owner and monitored publication channels.
2. Instrument master with immutable source bytes/URL, instrument type/number, Gazette/publication identity, language, issue/commencement/publication/effective/expiry dates, source SHA-256, supersession/amendment relationships and clause locator.
3. Applicability profile: taxpayer/employer/entity/activity, site/region, transaction/payee/product/customs category, thresholds and effective period. Unknown or conflicting facts are an explicit REVIEW_REQUIRED/HOLD state.
4. Clause-level legal rule revisions, source-document and evidence links, impacted bounded contexts/API events/transactions, tests/vectors and version compatibility.
5. Draft change proposal lifecycle: capture → extraction/staging → human source verification → impact assessment → qualified review → test-vector pass → authorized approval → controlled activation/effective date → supersession/withdrawal and monitor.
6. Obligation calendar and recurring due-date records tied to legal entities/sites, source provision, owner, filing/payment evidence, extension/late/failure handling and audit trail.
7. Immutable per-transaction rule snapshots for payroll, tax, invoices, AP/AR withholding, customs, FX, inventory valuation and finance journals; each posted transaction records the exact source and rule revision, input snapshot, calculation result and checksum.

The source-document service is reusable. Do not put legal interpretation or statutory calculation into an ungoverned AI extraction result: it remains a proposal and an authorized reviewer confirms source text and applicability.

## 5. Required acceptance extensions

Add and execute requirement-specific tests before claiming REG acceptance:
- REG-001: authority inventory completeness by legal sector and relevant federal/regional/city jurisdiction; tenant/entity/site scope; authorized read/write; audit and obligation calendar.
- REG-002: exact source bytes/URL/hash, instrument and clause, language, date ambiguity, effective/expiry range, amendment/supersession chain, checksum mismatch rejection and tenant-scoped evidence.
- REG-003: draft-only proposal; complete impact map; test-vector evidence; review separation; rejected/deferred/amended proposal; no source overwrite.
- REG-004: denied activation for missing source, unreviewed status, unknown/conflicting scope, expired/superseded rule, wrong legal entity/site, same-person maker-checker and unauthorized actor; idempotent activation; atomic audit.
- REG-005: historical transaction snapshot survives a later rule update/supersession; payroll/tax/customs/inventory/finance transaction replay agrees with the frozen version; posted values are immutable and corrected only by controlled reversal/adjustment.

## 6. Immediate build ownership and order

- WP-02 owns Authority, Instrument, Clause, Applicability, Obligation, legal proposal/review and statutory activation workflows.
- WP-15 owns document acquisition, private storage, checksum, extraction staging, source-page evidence, retention and connector/notification events. It must provide reusable infrastructure, not legal authority decisions.
- WP-13/WP-14 own finance and payroll consumers and immutable rule/calculation references; WP-07/WP-12 own customs/material valuation and commerce consumers where applicable.
- Build the WP-02 source registry and proposal workflow before adding more tax constants or rates to payroll code. Keep statutory activation false until professional and authorized owner evidence exists.

## 7. Release/legal boundary

The existing legal source register is an engineering research register, not a legal opinion. The system must preserve discrepancies between Gazette and catalogue metadata, and current official issuing-authority sources. Do not activate an Ethiopia rule, execute actual payroll, calculate a statutory filing for live use or submit/remit a tax or pension payment without qualified current source review and accountable approval. Synthetic test vectors, source capture, source hashes, data model, services, API/UI, migration, RLS and automated acceptance implementation continue without such live actions.
