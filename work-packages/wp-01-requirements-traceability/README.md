# WP-01 — requirements and traceability (r3)

**Status:** internal requirements-package verification PASS; canonical application implementation NOT CLAIMED.

The attached source is the corrected r3 requirements deliverable. It is stored as a SHA-256-verified TAR.XZ archive in ordered Base64 text parts because the repository connector's UTF-8 file interface does not write binary Git blobs directly. GitHub Actions reconstructs the exact archive and publishes the source and ZIP as a build artifact.

## Contents and current verified counts
- 128 total requirements across the approved 24 bounded contexts.
- Six Product-Owner-supplied agent/device/capability records are included in the total (122 baseline + 6).
- 45 candidate-source map rows; controlled decisions use `reimplement`, `extend`, `replace`, `exclude`.
- WP-08 route/SOP is explicitly allocated; WP-09 is departmental execution; WP-16 has an exact-SHA release assurance requirement.
- Each requirement has a distinct workflow/control/evidence profile and named acceptance scenario.
- Candidate-source evidence is limited to requirement IDs actually present in the source map.
- All requirement canonical_implementation_status values remain `not_started`.

## Integrity results
A01–A10 and F01–F07 PASS in the source package's strict audit. This is traceability-level verification, not proof of the downstream Laravel/Angular/PostgreSQL implementation. See `docs/WP01_AUDIT_RESULT.md` and `docs/WP01_REVIEW_FINDINGS.md` inside the reconstructed source.

## Rebuild locally
From the repository root:

```bash
cat work-packages/wp-01-requirements-traceability/source/WP01_R3_SOURCE_2026-11-26.tar.xz.b64.part-* | base64 --decode > WP01_R3_SOURCE_2026-11-26.tar.xz
echo '44f69b36d6ed389633d4e305dacfa825fbdffb99d78cc903e3f050761811a6e7  WP01_R3_SOURCE_2026-11-26.tar.xz' | sha256sum --check
tar -xJf WP01_R3_SOURCE_2026-11-26.tar.xz
cd wp01-r2-release/package
node scripts/validate-work-package.mjs
node --test
node scripts/audit-quality.mjs --strict
```

The source archive digest and embedded package checksums are both verified by the repository workflow. For downstream ERP acceptance, use the pinned toolchain and required WP-specific tests.


## CAP-002 semantic review — 29 November 2026

- 231/231 candidate R3↔GAR edges have item-level dispositions: 230 supported, 1 rejected unsupported.
- Rejected false pair: PER-001 → GAR-OPS-007. The two records remain independent; PER-001 maps to PROD-WP10-007 and GAR-OPS-007 to PROD-WP10-005.
- All 128 R3 and 120 legacy GAR IDs are retained; all R3 implementation statuses remain `not_started`.
- Reproducible evidence: four complete CSV disposition registers, review method, machine-readable summary, validator and regression test.
- Verify with `node --test tests/wp01-r3-gar-semantic-review.test.mjs` and `node scripts/verify-wp01-r3-gar-semantic-review.mjs` after the pinned R3 source archive has been reconstructed to the documented CI path.
- CAP-002 semantic/identity review is complete. CAP-004 implementation traceability remains open.

## CAP-004 runtime implementation trace — 30 November 2026

The immutable R3 source remains a requirements baseline, not an implementation-status register. The first candidate-source inventory is in docs/requirements/wp01-r3-cap004-candidate-register-2026-11-30.csv. It contains 128 unique requirement IDs and AT IDs, matches source work-package and bounded-context allocation, and leaves every source implementation status at not_started and every candidate acceptance at NOT_VERIFIED. Its exact source-checking validator is scripts/verify-wp01-r3-cap004-register.mjs and its test is invoked by the existing WP-01 source verification test file.  
The accompanying assessment, docs/audit/wp01-cap004-r3-runtime-evidence-assessment-2026-11-30.md, records 123 candidate-source groups and five confirmed missing-runtime-source records (MNT-001–MNT-005). This is a discovery register only; it is not requirement acceptance, and it does not convert generic CI into an AT pass.  
Current engineering continuation: work/wp01-cap004-source-to-runtime-trace-2026-11-30, based on delivery merge 56a0b93d900f1805d8826dd15896e45cc70a2119.


## CAP-004 source-to-runtime trace — 2 December 2026

The 128-row decomposition is now accompanied by a separate 18-column source-to-runtime matrix and a 36-column method-trace register. Each requirement has explicit candidate controller/service, API route, migration/schema, Angular route/component, event/worker, test, operator-runbook and runtime-disposition fields. The validator checks register parity, matrix equality, existing task IDs/titles, preserved requirement IDs/statuses and referenced repository paths.

This is a source mapping and build-gap inventory, not proof of application completion. All 128 implementation statuses remain `not_started`; all 128 acceptance statuses remain `NOT_VERIFIED`. The next engineering increments must build missing layers in the fixed WP sequence and prove the named R3 acceptance scenarios against exact SHAs.
