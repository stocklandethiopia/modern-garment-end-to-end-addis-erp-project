# Third-party Source and Open-source Adoption Register

**Product:** Modern Garment End-to-End Addis ERP  
**Recorded:** 2 December 2026  
**Purpose:** Use high-quality, reusable open-source components where they fit the approved product architecture, while preserving licence compliance, reproducible builds, tenant/data security and replaceability.

## 1. Adoption rule

A library is a candidate, not an automatic dependency. Before installing, copying, vendoring or linking it into a release, record:

1. Official upstream repository and exact release/tag/commit.
2. SPDX licence for the exact package, every bundled subcomponent and its transitive dependencies.
3. Security advisories, maintenance/release history and supported runtime/platform versions.
4. SHA-256/package integrity, lockfile entry and source provenance.
5. Functional fit against the named WP requirement and a bounded integration contract.
6. Tests for security, tenant boundaries, performance, accessibility and failure/upgrade behavior.
7. Attribution, LICENSE/NOTICE and modification notices where required.
8. A replaceable adapter or module boundary where the component is not authoritative ERP business logic.

Do not copy code from search results, examples, snippets or an unpinned repository branch. Do not import a complete third-party ERP as a substitute for the approved garment requirements. Do not add a new runtime service or dependency without a task, owner module, operational need and exact-SHA checks.

## 2. Candidate register (official-source review on 2 December 2026)

| Candidate | Licence indicated by official source | Suitable use in this ERP | Guardrails / decision |
|---|---|---|---|
| Angular CDK / Angular Material | MIT | Accessible overlay, focus management, drag/drop, virtual scroll and tested UI primitives in the Angular 22 application | Prefer CDK primitives where a custom enterprise design system is required. Keep Material UI optional; pin a stable Angular 22 release and avoid next/canary builds. |
| Apache ECharts | Apache-2.0, with bundled subcomponents carrying their own notices/licences | Operational dashboards, KPI charts, trends, distributions and planning visualisations | Inventory subcomponent notices and any extension separately. It is a presentation layer, not a KPI definition or source-of-truth engine. |
| Google OR-Tools | Apache-2.0 | Specialist scheduling, capacity, line-balancing, allocation and routing optimization proposals | Use only in the isolated Python compute boundary. Validate Python 3.15 wheel/build compatibility and solver licence/transitive components before pinning. Results are proposals; Laravel revalidates and controls business commits. |
| Three.js | MIT | Optional browser-side 3D garment/product/material viewer and spatial review | Viewer only. Do not claim it provides pattern CAD, grading, manufacturing tolerances or an authoritative 3D garment simulation. Preserve asset provenance and run geometry/performance tests. |
| PhpSpreadsheet | MIT | Validated XLSX/CSV import/export, workbook templates and report generation in Laravel | Verify PHP 8.5 and locked dependency compatibility, formula-injection protections, file limits, streaming/memory behavior and upload scanning. Treat every imported value as untrusted. |
| OpenTelemetry JavaScript | Apache-2.0 | Frontend trace context and client telemetry, coordinated with backend/server-side trace IDs | Telemetry must exclude secrets, payroll/bank data and unnecessary personal data. Exporter/backend choice stays configurable. Verify PHP instrumentation package licence and compatibility separately before adoption. |
| axe-core | MPL-2.0 | Automated WCAG accessibility checks in development/CI | Keep as a test/development dependency where possible. Retain notices and track its third-party dependency licences; do not represent automated checks as a complete WCAG audit. |
| ZXing JavaScript ecosystem | The library repository identifies Apache-2.0; the browser package declares MIT; upstream reports maintenance mode | Candidate adapter for barcode/QR scanning in supported devices | **Not selected as a mandatory dependency.** Verify exact package and transitive licences, package version, security and device/browser compatibility. Keep scanner APIs device-independent so the implementation can be replaced. |

### Official references

- Angular licence and CDK package/release metadata: https://angular.dev/license and https://www.npmjs.com/package/@angular/cdk
- Angular support/release policy: https://angular.dev/reference/releases
- Apache ECharts source, licence and release distribution: https://github.com/apache/echarts and https://echarts.apache.org/en/download.html
- Google OR-Tools source/licence and stable installation guidance: https://github.com/google/or-tools and https://developers.google.com/optimization/install/
- Three.js source/licence: https://github.com/mrdoob/three.js and https://threejs.org/license/
- PhpSpreadsheet source/licence and runtime notes: https://github.com/PHPOffice/PhpSpreadsheet
- OpenTelemetry JavaScript source/licence: https://github.com/open-telemetry/opentelemetry-js
- axe-core source/licence and support guidance: https://github.com/dequelabs/axe-core
- ZXing browser package metadata, library release notes and maintenance notice: https://github.com/zxing-js/browser/blob/master/package.json, https://github.com/zxing-js/library/releases and https://github.com/zxing-js/library

These references document the upstream statements observed on the recorded date. Recheck the exact release/package metadata at each dependency update; repository licences can differ from package manifests and bundled subcomponents.

## 3. Build-vs-reuse decisions

- **Build natively:** garment domain model, product/BOM genealogy, route/SOP, departmental MES, stock ledger, RLS, maker-checker, finance/payroll rules, costing, regulatory provenance, workflow state, agent policy and installer/release orchestration. These are the ERP's domain obligations and must remain under Laravel/PostgreSQL ownership.
- **Reuse behind boundaries:** charts, accessible UI primitives, spreadsheet parsing, telemetry SDKs, 3D viewing and optional optimization/scanner engines. The ERP domain API owns authorization and persistence.
- **Avoid by default:** whole-ERP imports, copied unpinned repositories, AGPL/GPL components embedded into the proprietary/customer-deployed application without a documented legal decision, packages with unclear licence metadata, unmaintained packages, and external SaaS services required for normal development/runtime.
- **Portable storage:** keep the local private filesystem adapter available for development and tests; add S3-compatible providers only through the existing storage abstraction. The provider is configurable and never becomes the business record authority.

## 4. Required release evidence for an adopted component

For each adopted package, retain:
- package name, exact version and upstream URL;
- SPDX identifier and corresponding licence text/NOTICE;
- lockfile and integrity hash;
- SBOM component record and transitive dependency scan;
- vulnerability/advisory scan result and compatibility evidence;
- usage boundary, data classification and configuration;
- adapter contract and replacement/deactivation procedure;
- integration and regression test receipt attached to the exact Git SHA.

This register is an initial candidate assessment. No package listed above is installed or approved for production merely by appearing here. Each adoption must land with the feature that needs it and pass the repository quality gates.
