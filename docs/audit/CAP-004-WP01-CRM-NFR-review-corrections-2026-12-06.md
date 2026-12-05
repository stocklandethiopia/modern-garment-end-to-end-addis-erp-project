# CAP-004 — WP-01 CRM exception and NFR evidence corrections

**Date:** 6 December 2026  
**Work package:** WP-01 — Requirements and traceability  
**Existing corrective action:** CAP-004  
**Existing execution tasks:** PROD-WP01-005 and PROD-WP01-006  
**Source baseline:** delivery/autonomous-wp-01-16 at `5b325a12e36d14f01915ae37f78204a3dbb37806`  
**Correction branch:** `work/wp01-cap004-crm-nfr-fixes-2026-12-06`

## Findings addressed

### Finding 1 — CRM exception scenarios were not party-specific

Codex review on merged PR #70 identified that CRM-001–CRM-005 used initiative/range/assortment cancellation, hold and rework text. Those actions do not prove the party, account, supplier or buyer processes described by the CRM requirements.

**Engineering correction:** replace only the three affected scenario categories for CRM-001–CRM-005 with requirement-specific lifecycle paths:
- CRM-001: party onboarding, PartyRole activation/revocation, relationship history and controlled correction.
- CRM-002: party hierarchy, legal identity, TIN/licence evidence, bill-to/ship-to and account terms.
- CRM-003: supplier due diligence, conflict/screening/certification evidence, qualification, suspension and re-review.
- CRM-004: buyer briefs, RFQs, quotations, sample requests, correspondence and claims.
- CRM-005: restricted party-role, contract, bank-detail and compliance-document changes with maker-checker and immutable history.

The scenario validator rejects initiative, opportunity, range, assortment, promotion, forecast or OTB language in these CRM cancellation/hold/rework paths and requires relevant CRM-domain terms.

### Finding 2 — NFR verification could pass with an owner label but no evidence

Codex review identified that checking the combined NFR evidence/owner cell for a WP marker did not prove verification evidence remained present.

**Engineering correction:** add a dedicated parser that separates the final semicolon-delimited owner from the preceding evidence description. Both parts are validated independently. Accepted owner syntax is an explicit WP-## identifier/list/range or `all WPs`; owner-only, evidence-only, too-short/non-evidence text and unsupported owner values fail.

## Preservation controls

- Exactly 128 canonical R3 requirement IDs are preserved.
- The 128 existing implementation states remain `not_started`; the 128 acceptance states remain `NOT_VERIFIED`.
- Existing 126 execution tasks, task mappings, GAR dispositions and WP order remain unchanged.
- No new CAP, PROD-WP, R3, GAR or acceptance-gate identifiers are introduced.
- This correction does not mark PROD-WP01-006 complete. It strengthens the existing PROD-WP01-005 catalogue and validator while exact-SHA positive/negative execution evidence remains part of PROD-WP01-006.
- No legal rule, payroll/finance execution, production data or live deployment is changed.

## Changed source

- `docs/requirements/wp01-r3-requirement-decomposition-2026-12-02.csv`
- `scripts/wp01-r3-exception-scenarios.mjs`
- `scripts/wp01-nfr-evidence.mjs` (new)
- `scripts/verify-wp01-r3-cap004-method-trace-register.mjs`
- `tests/wp01-r3-cap004-method-trace-register.test.mjs`
- `work-packages/wp-01-requirements-traceability/SOURCE_MAP.md`

## Verification requirements

Run on the exact final branch SHA:
1. WP-01 CAP-004 Node validator/regression suite, including all 128 decompositions and 33 NFR rows.
2. Full ERP CI (PHP/Pint, Laravel/PostgreSQL 18 migration/RLS and backend tests, Angular tests and production build).
3. Dedicated WP-01 source integrity and combined WP-00–WP-16 verification.
4. Migration static integrity and artifact assembly where configured.

**At this record's creation:** workflow results are pending. No PASS is claimed until GitHub reports completion for this exact SHA.


## Codex review cycle 2 — NFR evidence integrity

Two additional findings on the first correction head `c40a4515d12021ebda42a05f23fc506d760a65ee` are corrected in this follow-up commit:

- Evidence strings containing explicit absence/placeholder statements (for example, "No verification evidence is defined") now fail even if they contain evidence keywords and exceed the minimum length.
- Owner values are parsed as actual approved work-package identifiers. Single IDs, lists and ascending ranges are limited to WP-00 through WP-16. Unknown endpoints (such as WP-99), descending ranges, overlapping ranges and malformed tokens fail.

Regression coverage includes placeholder and pending evidence, WP-99, WP-17, an invalid range endpoint, descending/overlapping ranges, the valid WP-00/WP-16 endpoints, valid multi-WP lists, valid WP-03–WP-15 ranges and the all-WPs owner.

The first four exact-head runs on `c40a4515d12021ebda42a05f23fc506d760a65ee` completed successfully: ERP CI run #47575407245, combined WP verification #47575407214, WP-01 source verification #47575407232 and migration static integrity #47575407199. These results are historical for that earlier head; this follow-up commit requires its own exact-head reruns.
