# WP-01 CAP-002 — R3 ↔ legacy GAR semantic review

**Review date:** 29 November 2026  
**Reviewer:** ChatGPT under the Product Owner's standing WP-01–WP-16 delegation  
**Canonical baseline:** `delivery/autonomous-wp-01-16` at `de435d38d8ccba2f7aae826ce4da62ae914d0020`  
**Working branch:** `work/wp01-cap-002-semantic-review-2026-11-29`

## Source and provenance

Source bundle: GitHub Actions run [#46194377223](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46194377223), artifact `15282609074`. All seven source-file checksums in that immutable bundle passed.

Pinned inputs:

- R3 archive SHA-256: `44f69b36d6ed389633d4e305dacfa825fbdffb99d78cc903e3f050761811a6e7`
- Legacy GAR source Git blob: `5e3a7a98e58e5314d65143c762fe9de7d299ed4e`
- Candidate crosswalk gzip SHA-256: `2e5f368bc6b2675269a5ca99b75ff8890954194091c880721b14a51023de0bf3`
- Candidate crosswalk uncompressed TSV SHA-256: `5c485ab7dc4ddf5e48a754acfa1ae5857841b4e52bf36b3f43c06bfb6b3cd628`

The pairwise review register retains the complete R3 statement, WP/context, roles, trigger, workflow, data entities, authorization/control description, acceptance test and evidence alongside the complete legacy GAR statement, owner/actor, workflow/exception, data/evidence and acceptance scenario for every candidate edge. The validator compares those copied source fields against the pinned R3 JSON and GAR matrix, checks that every original crosswalk edge occurs once, and checks each edge has one recorded disposition and rationale. Stable IDs and package proximity are not treated as proof of equivalence.

## Edge dispositions

| Result | Count |
|---|---:|
| Supported scope/dependency association | 230 |
| Rejected unsupported association | 1 |
| **Total candidate edges dispositioned** | **231** |

Of the supported associations, 141 are within the same work-package scope and 89 are cross-WP scope/dependency associations. These association types preserve requirement traceability; they do not establish exact equality or implementation.

No association is asserted as `EXACT`. Original `SPLIT`, `PARTIAL` and `CONSOLIDATED` labels remain candidate topology classifications, not approved equivalence, supersession or retirement decisions.

## Rejected edge and preservation of both requirements

The candidate `PER-001` → `GAR-OPS-007` association is **REJECTED_UNSUPPORTED**.

- `PER-001` concerns individual goals, appraisals, feedback, coaching, development plans, succession and engagement.
- `GAR-OPS-007` concerns daily meetings/huddles, 5S, Kaizen, worker suggestions, root cause and measured countermeasures.
- These capabilities are related to workforce/factory improvement, but they are not the same lifecycle. The daily improvement process does not supply an individual appraisal/coaching/succession lifecycle, and the individual performance record does not specify the daily 5S/Kaizen/countermeasure process.

Both requirements remain distinct and preserved:
- `PER-001` is mapped to new in-scope task `PROD-WP10-007` for individual performance, coaching and succession.
- `GAR-OPS-007` is mapped to existing approved task `PROD-WP10-005` for maintenance and continuous improvement, including daily huddles, 5S, Kaizen, suggestions, root-cause/countermeasure ownership and measured effectiveness.

The two declared R3 additions remain `PLT-002` and `DWR-006`. All 128 R3 IDs and all 120 legacy GAR IDs remain intact. All R3 canonical implementation statuses remain `not_started`.

## Registers and verification

The four compressed CSV registers provide:
1. one record for each of the 231 candidate pairwise decisions;
2. one inverse disposition for each of the 128 R3 requirements;
3. one inverse disposition for each of the 120 legacy GAR requirements;
4. an explicit register for the two R3 additions.

The machine-readable summary pins the input hashes and count totals. The validator and Node regression test are included in the repository and added to WP-01–WP-16 completion verification. The evidence workflow expands the compressed registers to readable CSV in its immutable artifact and includes the review method, summary, validator and regression test in the artifact checksum manifest.

## Closeout boundary

**CAP-002 semantic/identity reconciliation is complete:** all 231 candidate edges have one recorded disposition, all 128 R3 and 120 GAR records have inverse dispositions, and both records without a direct cross-register link have independent approved execution-task mappings.

This does **not** mean implementation is complete. `PROD-WP10-005` and `PROD-WP10-007` still require actual workflow, schema, API, Angular, security/privacy and acceptance implementation. CAP-004 remains open until the approved requirements are mapped to actual source paths, migrations/schema, APIs, UI, events, automated tests, evidence and runbooks. No requirement text, ID, sequence or implementation status is changed by this closeout.
