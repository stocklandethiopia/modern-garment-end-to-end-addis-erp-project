# Modern Garment End-to-End Addis ERP

A greenfield, customer-neutral, multi-company SaaS ERP for garment manufacturing, apparel sourcing, wholesale, retail and distribution. Ethiopia-first localization is a first-class capability; it is not the product identity.

This repository is the canonical product source. ERP 16.2.18 and the five approved GitHub projects are reference inputs only. They do not constrain the product's scope, architecture or quality bar.

## Product promise

One connected apparel business operating system beginning with business initiatives, market insight, brand strategy, product ideas, in-house design, collection/range planning, 2D/3D product development, patterns and samples; continuing through specialized, configurable manufacturing departments and their own SOPs, industrial engineering, skill-based planning, process quality and traceability; then through central/regional DCs, own branches and retail stores, wholesale, retailer/reseller, direct and digital channels, POS, delivery and reverse logistics—with finance, HR, learning, improvement, compliance and analytics integrated throughout.

The platform must support multiple tenants, companies, legal entities, factories, branches, warehouses, brands, currencies, languages and operating calendars without hard-coded Stockland identity or sample customer data.

## Architecture decision

- Web: Angular 22 + Angular CLI, TypeScript strict mode.
- API: PHP 8.5 + Laravel 13, organized as a modular monolith with explicit business-domain boundaries.
- Node.js: Node 26.13.1 LTS for Angular CLI, frontend tooling and build pipelines; not a second competing business API.
- Data: PostgreSQL 18.x as the transactional source of truth; Redis 8.2 extended-support line for cache, queues and short-lived coordination.
- Specialist compute: Python 3.15 for isolated optimization, forecasting, document intelligence and AI workloads; it does not own ERP transactions.
- Containers: Docker multi-stage builds and Docker Compose v2 for reproducible development; production deployment is an immutable-image pipeline.
- Contracts: versioned REST APIs with OpenAPI 3.1, schema validation, idempotency for retryable commands and transactional outbox events.

Exact supported patch versions are recorded in the platform standard and must be refreshed during dependency updates. Prefer supported LTS/bug-fix releases over release candidates or unmaintained versions.

## Project governance

- Strict project scope, express change approval, numbered work packages and handover rules: [Project Governance Agreement](docs/agent/project-governance-agreement.md).
- Standing engineering workflow through final product delivery (no separate engineering acceptance stage or second acceptance gate): [Standing Engineering Execution Workflow](docs/governance/standing-engineering-execution-workflow-2026-12-03.md).
- Agent instructions: [AGENTS.md](AGENTS.md). All contributors and coding agents must read these before work.
- Cross-cutting technology and ERP-owned agent architecture: [Enterprise Technology and Agent Platform Standard](docs/architecture/enterprise-technology-and-agent-platform-standard.md).

## Start here

1. Project governance: docs/agent/project-governance-agreement.md
2. Platform architecture and technology standard: docs/architecture/platform-standard.md
3. Exact application folders and file responsibilities: docs/architecture/application-folder-code-map.md
4. Miret four-pillar operating model: docs/product/miret-system-operating-model.md
5. Angular current capabilities and adoption standard: docs/architecture/angular-current-capabilities-and-adoption-standard.md
6. End-to-end business domain map: docs/product/domain-map.md
7. Apparel business operating system charter and manufacturing excellence: docs/product/apparel-business-operating-system-charter.md
8. Distribution network, order management and channel commerce: docs/product/distribution-and-channel-commerce.md
9. Engineering, syntax and code quality rules: docs/engineering/code-quality.md
10. Development, container and deployment standard: docs/engineering/development-deployment.md
11. Security and SaaS tenancy standard: docs/security/saas-security.md
12. Ethiopia localization and statutory controls: docs/localization/ethiopia.md
13. Ethiopia legal and regulatory source register: docs/localization/ethiopia-legal-regulatory-register.md
14. Payroll and differentiated variable-compensation schemes: docs/hr/payroll-and-variable-compensation.md
15. Approved reference repository review: docs/references/reference-repositories.md

## Current delivery checkpoint — 3 December 2026

**Canonical integration branch:** `delivery/autonomous-wp-01-16`  
**Current delivery SHA:** `41848d3d81ab997c725fe4a581eee7cea1ebdf36`  
**Latest integrated increments:** WP-02 CAP-037 / PR #60; WP-01 CAP-038/CAP-039 trace decomposition / PR #61.  
**Current corrective work branch:** `work/wp01-cap039-trace-validator-corrections-2026-12-03` (validator hardening under existing `PROD-WP01-004/006`).

PR #61 is merged at the current delivery SHA. It provides requirement decomposition, task/source-path trace and internal NFR qualification assets. It does **not** mean the 128 requirements are implemented: all 128 canonical implementation statuses remain `not_started` until actual capability code is delivered. Their requirement scenarios are mapped as engineering tests; there is no additional acceptance-status gate or separate engineering sign-off. The 126-task plan remains the execution authority. Apply the [standing workflow](docs/governance/standing-engineering-execution-workflow-2026-12-03.md). This delivery SHA supersedes the dated 30 November snapshot below.

## Current canonical delivery and WP-00–WP-16 baseline — 30 November 2026

**Canonical integration branch:** `delivery/autonomous-wp-01-16`  
**Current delivery SHA:** `a8342ce5b1c4fb9bf8f993de4d3da31b2a3ccc1d`  
**Integrated package reconciliation:** [WP-00–WP-16 Integrated Baseline Reconciliation](docs/audit/wp00-wp16-integrated-baseline-reconciliation-2026-11-30.md)  
**Current task authority:** [Production Execution Plan WP-00–WP-16](docs/work-packages/production-execution-plan-wp00-wp16.md)  
**Current handover:** [Delivery Handover Register](docs/work-packages/handover-register.md)

The approved scope, package order, requirements and product ambition are unchanged. The execution plan contains **126 existing PROD-WP tasks**; **1 is checked complete and 125 remain open** in its checkbox register. The owner-accepted WP-00 governance/delegation decision is recorded separately and does not silently check the five WP-00 task rows.

PR #47 merged the WP-01 128-row CAP-004 method-trace register and validator into delivery at the current SHA. Its exact source head passed ERP CI [#46478346980](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46478346980), combined WP verification [#46478347064](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46478347064), WP-01 source verification [#46478347066](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46478347066), and migration static integrity [#46478347021](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46478347021). Destination push ERP CI [#46479052332](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46479052332) and migration static integrity [#46479052348](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46479052348) also passed on the merge SHA.

The trace register preserves all 128 R3 requirements and their disposition data. Its trace depth is 55 identifier-level candidates, 68 domain-summary-only entries and five no-runtime-source findings; all 128 implementation states remain `not_started` until implementation is built. The mapped scenarios are executable test specifications, not a second acceptance approval state. This trace register is not WP-01 package completion; the standing workflow governs execution.

Merged PRs #39–#43 and #47 are part of canonical delivery. PR #44 remains a draft WP-02 candidate and must not be promoted ahead of the WP-01 predecessor. PR #46 remains an unmerged documentation-only certification/product-quality roadmap. The current per-WP maps and integrated reconciliation supersede older PR/branch snapshots further below; those earlier records are retained as historical evidence.

**Release boundary:** component CI and the integrated source candidate are not the production release. Complete E2E-001–008, AT-REL-001–012, security/penetration, NFR/load/soak, database upgrade/recovery, backup/restore/DR, reproducible signed installer/SBOM/provenance, staging/UAT and accountable legal/business approvals remain WP-16 obligations. No production GitHub Release or production deployment is claimed.

## Historical application foundation and verified integration delivery (superseded 30 November 2026)

**Canonical integration branch:** `delivery/autonomous-wp-01-16`  
**Latest canonical delivery commit:** `3f647c6936e335fa4dc42c47f288370f5910fb33`  
**Latest WP-03 integration:** [PR #9 — platform lifecycle and entitlement foundation](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/pull/9), merged into delivery at `bd41c83e141835db3c0f03ac8d711096728a07b4`.  
**Default branch:** `main` at `4828ddcc772bd2e8606c6cae05383b054d1a6457`; it contains separate WP-11 candidate migration/test changes not present in canonical delivery. The CAP-003 PRs did not modify `main`.

Exact-head verification for the latest integrated WP-03 platform lifecycle/entitlement foundation passed before merge on source SHA `f0688d04c9d9f28722a783086c7efd15500798a2`:
- [ERP Continuous Integration #45899259026](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/45899259026): PostgreSQL 18 migration/RLS, Composer audit, PHP Pint/syntax and **93 backend tests / 1,079 assertions** passed; Angular **27 tests across 7 files**, dependency audit and production build passed.
- [Combined WP-01–WP-16 verification #45899259071](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/45899259071): backend, frontend, WP-01 R3 integrity/strict audit and final artifact assembly all passed.
- Delivery post-merge CI on exact merge SHA `bd41c83e141835db3c0f03ac8d711096728a07b4`: [push run #45899593787](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/45899593787) and [PR run #45899601895](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/45899601895) both passed.

Combined candidate artifact: `modern-garment-addis-erp-wp01-wp16-candidate`, ID `15154948146`, 739,862 bytes, expiry 24 February 2027. It is a verified source/review artifact, not a signed production installer or deployment image.

The repository now contains Laravel backend foundations and candidate services/migrations for enterprise identity, platform tenant lifecycle/entitlements, merchandising, PLM, IE, sourcing/material genealogy, route/MES execution, quality/CAPA, distribution, finance/payroll review, documents/integrations and governed agents. Angular executable user journeys are currently concentrated in authentication, enterprise setup, merchandising and initial product development. See the [application folder/code map](docs/architecture/application-folder-code-map.md) for exact file paths.

**Current corrective-action checkpoint (29 November 2026):** CAP-001 is CLOSED at delivery `217aa9848e1499617aeab76d77349f4bb1805066`. CAP-002 structural reconciliation is integrated (128 R3 IDs, 120 legacy GAR IDs, 231 provisional associations), all 231 candidate edges now have semantic dispositions (230 supported; one false PER-001/GAR-OPS-007 association rejected), and CAP-004 implementation traceability is ready. CAP-003 is CLOSED / VERIFIED / MERGED: PR #34 implementation and PR #35 final handover are integrated. PR #35 exact head `93a3251c508b6d429b4a4609c043548dbc244854` merged at delivery `3f647c6936e335fa4dc42c47f288370f5910fb33` with identical tree `7636241306cff9cfb8106e5ca775cefffbe2750e`; ERP #46164703050, combined WP #46164703040 and WP-01 source #46164703071 passed. The WP-00 validator passed 6/6 tests (13 decisions, 8 assumptions, 12 risks, 6 bounded exceptions, 39 unique IDs, 7/7 source pins); WP-01 source verification passed 20/20 tests and 17/17 strict audits. PR #34 implementation verification remains recorded at ERP #46164088400, combined WP #46164088349 and WP-01 source #46164088337. PR #1 synthetic merge preview #46192676906 found one Pint style issue in a WP-11 test and candidate migration present on main@`4828ddcc772bd2e8606c6cae05383b054d1a6457` but absent from delivery@`3f647c6936e335fa4dc42c47f288370f5910fb33`; this remains a separate CAP-021 finding with CAP-030 migration sequencing, not a CAP-003 delivery failure. CAP-002 semantic/identity reconciliation is complete on `work/wp01-cap-002-semantic-review-2026-11-29`: 231/231 candidate edges dispositioned (230 supported; one false PER-001/GAR-OPS-007 edge rejected); all 128 R3 and 120 GAR IDs retained; unmatched requirements map independently to `PROD-WP10-007` and `PROD-WP10-005`. CAP-004 remains open for implementation/source/test traceability. The full WP-16 release verification and accountable promotion gates remain part of the agreed sequence.

**Release wording:** successful CI is technical evidence for the exact checks and SHA only. It does not mean WP-01–WP-16 are all complete. Full factory/store/customer E2E, independent security review, production concurrency/load/soak, backup/restore/DR/rollback, external integration UAT, professional/statutory sign-offs, staging/UAT and accountable production deployment remain WP-16 gates. No production release is claimed.

- [Local development guide](docs/development/local-development.md)
- [Laravel backend](backend/)
- [Angular frontend](frontend/)
- [Application file/code map](docs/architecture/application-folder-code-map.md)
- [WP-03 requirement-level acceptance matrix](docs/verification/WP03-implementation-acceptance-matrix.md)
- [Platform administration and tenant entitlement bootstrap](docs/security/platform-administration-bootstrap.md)
- [Local infrastructure](docker-compose.yml)
- [CI workflow](.github/workflows/ci.yml)
- [WP-00 to WP-16 handover register](docs/work-packages/handover-register.md)

## Work-package delivery status

The numbered design packages WP-00 through WP-16 have been prepared and internally reviewed under the Product Owner's autonomous delegation. See the [handover register](docs/work-packages/handover-register.md) for exact commits, limitations and implementation status.

- [WP-01 Requirements traceability](docs/requirements/requirements-traceability.md)
- [WP-02 Ethiopia legal-source register and holds](docs/localization/ethiopia-legal-regulatory-register.md)
- [WP-03 Tenant, organisation and identity architecture](docs/architecture/tenant-organization-identity.md)
- [WP-04 Initiative, market insight and merchandising](docs/product/initiative-merchandising-range-planning.md)
- [WP-05 PLM, design studio and product development](docs/product/plm-design-studio-product-development.md)
- [WP-06 Industrial engineering and capacity](docs/engineering/industrial-engineering-capacity-standard.md)
- [WP-07 Supplier sourcing and material traceability](docs/procurement/supplier-sourcing-material-traceability.md)
- [WP-08 Route, SOP and work-instruction framework](docs/manufacturing/route-sop-work-instruction-framework.md)
- [WP-09 Departmental manufacturing execution](docs/manufacturing/departmental-manufacturing-execution.md)
- [WP-10 Production planning, skills and improvement](docs/manufacturing/production-planning-skills-incentives-improvement.md)
- [WP-11 Quality, compliance, CAPA and HSE](docs/quality/quality-compliance-capa-hse.md)
- [WP-12 WMS, distribution and channel commerce](docs/distribution/wms-order-management-channel-commerce.md)
- [WP-13 Finance, accounting, treasury and tax](docs/finance/finance-accounting-treasury-tax-costing.md)
- [WP-14 Workforce, payroll and compensation](docs/hr/workforce-payroll-pension-benefits-compensation.md)
- [WP-15 Analytics, integration and AI control tower](docs/analytics/integration-ai-control-tower.md)
- [WP-16 E2E acceptance, security and release controls](docs/release/end-to-end-acceptance-security-deployment.md)

**Important:** these are accepted design/requirements deliverables, not proof that the ERP application exists or has passed a build/test/release. Runtime implementation and executable verification are tracked separately.

## Delivery rule

A feature is not complete because a screen exists. It must include its business workflow, permissions, validations, audit trail, API contract, persistence, tests, reporting impact, localization behavior where applicable, and operational documentation. Only a version that passes the repository's quality gates may be promoted to a release.

## Current status

The latest canonical delivery revision is `3f647c6936e335fa4dc42c47f288370f5910fb33`.
