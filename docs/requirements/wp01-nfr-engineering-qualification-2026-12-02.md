# WP-01 NFR Engineering Qualification Catalogue — 2 December 2026

**Task ownership:** PROD-WP01-003 (Functional and non-functional requirement coverage), with implementation/qualification responsibilities in PROD-WP03-005, PROD-WP15-006, and PROD-WP16-007/008/009.  
**Architecture:** Angular 22 / TypeScript 6; PHP 8.5 / Laravel 13; PostgreSQL 18 forced tenant RLS; Redis 8.2; Python 3.15 isolated specialist compute; Docker / Compose v2; REST/OpenAPI 3.1; provider-neutral private storage.  
**Decision class:** delegated engineering qualification targets. They are internal build/release test thresholds, not a customer-facing SLA, infrastructure warranty or owner-approval process.

**Standing workflow:** [Engineering Execution Workflow — effective 3 December 2026](../governance/standing-engineering-execution-workflow-2026-12-03.md). These qualification checks are executed as part of implementation and release engineering; they do not form a separate engineering-acceptance stage or second approval gate.

## 1. Qualification rules

1. Tests must record exact source SHA, test profile, dataset shape, infrastructure size, runner/environment, load generator version, warm-up, sample duration, result artifact and failure reason.
2. Performance figures below are initial engineering qualification budgets for a single-region reference deployment. Before any external SLA is advertised, run a representative workload against the selected production topology and publish the measured baseline.
3. Exclude intentional business rejections (4xx validation, authorization denial, insufficient stock, duplicate idempotency key) from technical error-rate calculations; they must still be checked for correctness and latency.
4. Separate synchronous API latency from long-running work, external provider latency, scheduled batches, report exports and integration delivery.
5. Any tenant-isolation leak, duplicate financial/stock/payroll effect, secret exposure, unbalanced ledger, silent data loss, unauthorized consequential agent action or bypass of a required statutory/domain control is a hard failure regardless of aggregate score.
6. Do not claim an NFR is verified by a unit test alone. Each target names the appropriate integration, browser, load, adversarial, restore or operational evidence.

## 2. Measurable baseline

| ID | Quality attribute | Engineering qualification target | Verification evidence / owner |
|---|---|---|---|
| NFR-PERF-01 | Standard API latency | At the reference load profile, tenant-scoped read endpoints p95 ≤ 300 ms and p99 ≤ 1,000 ms; standard transactional commands p95 ≤ 500 ms and p99 ≤ 1,500 ms, measured at the API boundary excluding external providers | k6/Gatling equivalent result, endpoint grouping and percentile output; WP-16 |
| NFR-PERF-02 | Complex reads and exports | Interactive analytical/list queries p95 ≤ 2 s for their bounded interactive dataset; larger reports/exports must be asynchronous with progress, cancellation, tenant scope and durable result reference | Query plan, result size, queue/report completion record; WP-12/WP-13/WP-15/WP-16 |
| NFR-PERF-03 | Browser responsiveness | Authenticated shell and primary workbench route interactive ≤ 3 s on the documented reference browser/device profile; keyboard interaction and common form-state updates respond within 200 ms excluding network waits | Browser performance trace, route-by-route measurements and accessibility automation; WP-03–WP-15 |
| NFR-SCALE-01 | Reference concurrent load | Sustain 100 concurrent active user sessions and 50 API requests/second for 30 minutes with the PERF-01 limits met; include mixed tenant, domain, list, read and transactional workloads | Reproducible load profile, tenant distribution, CPU/memory/DB/Redis metrics and result artifact; WP-16 |
| NFR-SCALE-02 | Scale envelope | Validate a 2× burst (100 requests/second for 5 minutes) without data loss, cross-tenant effects or uncontrolled worker growth; degraded throughput is recoverable after burst | Burst report, queue-depth/recovery curve and DB pool/lock metrics; WP-15/WP-16 |
| NFR-AVAIL-01 | Service availability | Internal reference objective ≥ 99.5% monthly for the API/web application excluding documented planned maintenance and external dependencies; health checks must distinguish app, database, Redis, object storage and optional provider health | Synthetic probes, incident/error budget report and dependency dashboards; WP-16 |
| NFR-RELI-01 | Technical error rate | Under the reference load, unexpected 5xx/worker failures ≤ 0.1% of eligible requests/jobs; no unhandled exception may commit a partial business transaction | Load report, application logs, job failure/retry and transaction-integrity tests; all WPs |
| NFR-CONC-01 | Inventory and reservations | At least 50 concurrent requests competing for the same bounded stock/lot must never create negative eligible stock, duplicate allocation or unbalanced transfer; each accepted effect is reflected exactly once | PostgreSQL race tests, lock/constraint evidence and repeatable stress test; WP-07/WP-09/WP-12 |
| NFR-CONC-02 | Finance/payroll posting | Concurrent duplicate command submission and replay must result in one immutable posting/run effect per idempotency key; balanced journals and immutable posted-period snapshots are invariant | Concurrent PHPUnit integration tests and subledger-to-GL/payroll-line reconciliation; WP-13/WP-14 |
| NFR-CONC-03 | Master data edit conflicts | Concurrent edits to versioned master records must detect stale revision, reject/merge by explicit policy and preserve the winning audit history; no last-write-wins silent overwrite | Optimistic version/ETag tests, conflict UI evidence and audit comparison; WP-03–WP-15 |
| NFR-DATA-01 | Tenant isolation | 100% of tenant-leading domain tables must have forced RLS and least-privilege runtime access as recorded in the exact PostgreSQL catalogue; zero cross-tenant read/write/aggregate/export/integration/agent leaks in adversarial test matrix | Exact catalogue artifact, restricted-role test, cross-tenant IDOR/list/export/worker/agent tests; WP-03/WP-16 |
| NFR-DATA-02 | Transaction integrity | Every journal balances; material movements preserve units, owner, custody and source; production WIP and finished goods reconcile; no failed multi-record command leaves partial business state | Domain invariant suite, reconciliation reports and transaction rollback tests; WP-07–WP-14 |
| NFR-DATA-03 | Auditability | Every sensitive command/approval/posting records tenant, actor/system identity, role/scope, target, decision, reason, timestamp, correlation/idempotency key and immutable before/after or payload hash where required | Audit contract tests, privileged access/approval trace and append-only DB grants; all WPs |
| NFR-SEC-01 | Security findings | No unresolved Critical or High exploitable finding in application, dependency, container, secret, RLS, API or agent threat review; Medium/Low findings require owner, due date, scope and compensating control | Dependency/SAST/secret/container reports, threat review and remediation evidence; WP-16 |
| NFR-SEC-02 | Authentication and authorization | Every API/job/worker/device/agent capability resolves server identity, tenant context, resource scope and active authorization; frontend guards are never the only control | Route/policy inventory, denied-access tests and actor/scope matrix; WP-03/WP-15 |
| NFR-SEC-03 | Secret protection | No provider/database/signing credential in source, logs, artifacts, prompts or frontend bundles; all external credentials are references to environment/secret-manager bindings and rotate without code changes | Secret scan, container/image inspection, redaction tests and rotation rehearsal; WP-15/WP-16 |
| NFR-PRIV-01 | Data minimization | HR, payroll, identity, banking and medical/fitness data are purpose-scoped; logs/analytics/agent context exclude sensitive fields unless an approved purpose and explicit field allowlist require them | Field-classification map, API/export/analytics and prompt-context negative tests; WP-03/WP-14/WP-15 |
| NFR-PRIV-02 | Retention and disposition | Every data class has configurable retention, legal hold, archival/export and deletion/anonymization treatment; posted ledger/audit history is not hard-deleted to satisfy a generic delete request | Retention catalogue, expiry/legal-hold tests, export and deletion rehearsal; WP-03/WP-15/WP-16 |
| NFR-A11Y-01 | Accessibility | WCAG 2.2 AA for all primary authenticated workflows: keyboard-only completion, visible focus, semantic labels, error announcements, contrast, reflow/zoom and reduced-motion behavior | Automated axe scan plus keyboard and screen-reader manual test evidence per workbench; WP-03–WP-15 |
| NFR-UX-01 | Workflow usability | Each workbench exposes role-appropriate next action, validation/error recovery, queue/status, evidence/context and audit history; no critical task is completed only through raw IDs or JSON entry | Scripted role-based browser journeys and usability task checklist; WP-03–WP-15 |
| NFR-LOC-01 | Ethiopia localization | Canonical timestamps stored timezone-safe; user presentation follows Africa/Addis_Ababa; English/Amharic Unicode round-trip; Gregorian/Ethiopian date input/display where required; currency precision follows configured ISO currency policy | Date-boundary, Unicode, locale, calendar, number/currency and export round-trip tests; WP-02 |
| NFR-INT-01 | API contracts | All externally consumed commands/events have versioned OpenAPI 3.1/JSON Schema contracts; backward-incompatible changes require a new version and contract tests; no silently divergent generated client | OpenAPI lint/diff, schema validation, client/server contract tests; WP-15/WP-16 |
| NFR-INT-02 | Event delivery | Outbox event committed atomically with business transaction; retries/replay are durable and idempotent; a duplicate delivery produces one domain effect; dead letters are observable/reconcilable | Fault-injection, worker crash/restart, replay and one-effect integration tests; WP-15 |
| NFR-INT-03 | Queue health | Under the reference mix, normal operational event queue age p95 ≤ 60 s; backlog after a 2× burst returns to the pre-burst envelope within 10 minutes, with retries and DLQ visible | Queue-depth/age/worker-capacity metrics and burst recovery evidence; WP-15/WP-16 |
| NFR-STO-01 | Document/object storage | Private-by-default tenant/site access, checksum verification, malware/type validation, immutable version lineage and DB/object reconciliation; failed object write leaves no false “stored” metadata | Storage fault-injection, cross-tenant retrieval and orphan/missing-object reconciliation tests; WP-15 |
| NFR-AGT-01 | Agent governance | Agents use only tenant/resource-scoped typed capabilities; cannot issue arbitrary SQL/shell, bypass RLS, access raw secrets or directly post consequential transactions; A2/A3 actions retain independent approval and A4 remains advisory | Adversarial capability, prompt injection, scope, replay, actor separation and provider outage tests; WP-15 |
| NFR-AGT-02 | Provider continuity | Provider/model adapters are replaceable; provider outage or missing key disables only AI-assisted capabilities and leaves conventional ERP workflows operational; no silent fallback leaks restricted data | Deterministic local-provider tests, adapter contract suite, provider-down chaos test and secret-reference scan; WP-15 |
| NFR-DR-01 | Recovery point | Baseline reference deployment target RPO ≤ 15 minutes for PostgreSQL transactional data; object/document metadata and private object versions must reconcile to the same or stricter recovery point | Backup/WAL/PITR design and measured restore/replay evidence; WP-16 |
| NFR-DR-02 | Recovery time | Baseline reference deployment target RTO ≤ 4 hours for core ERP API/database/document access after declared regional/service-loss scenario; queue/cache recovery must not lose committed ERP facts | Timed isolated restore/DR rehearsal and workflow smoke test; WP-16 |
| NFR-DR-03 | Restore correctness | A restore must prove migration level, tenant counts, FK/check constraints, forced RLS, file hashes, ledger balances, payroll snapshots and outbox/inbox reconciliation before service is declared healthy | Automated restore verifier and signed test artifact; WP-16 |
| NFR-OPS-01 | Observability | Correlated structured logs, traces and metrics expose API latency/error, queue age/retries/DLQ, DB lock/pool, cache, storage, provider health and tenant-specific service failures without leaking restricted data | Dashboards, alert simulations, redaction and runbook drills; WP-15/WP-16 |
| NFR-OPS-02 | Deployment | Reproducible pinned container images, non-root runtime, config/secret injection, health checks, forward migration and rollback/forward-recovery instructions; no localhost/127.0.0.1 or fixed domain as runtime defaults | Clean-environment installer run, SBOM/provenance, image scan and upgrade/recovery rehearsal; WP-16 |
| NFR-MAINT-01 | Maintainability | Domain commands/policies/services are modular, typed and documented; migration/source maps and tests change with code; no generated or candidate source is treated as integrated runtime until exact commit includes it | Static analysis, architecture boundary tests, trace validator, source inventory and clean build; all WPs |

## 3. Reference workload profile

The performance thresholds use the following repeatable initial qualification profile:

- 100 concurrent authenticated users distributed across at least 5 synthetic tenants, 3 legal entities, 2 factories/sites, one distribution centre, and multiple retail/wholesale channels.
- Sustained 50 requests/second for 30 minutes, followed by 100 requests/second for a 5-minute burst.
- Mixed workload: tenant-scoped list/detail, organization lookup, initiative/range, style/BOM/route reads, material receipt/issue, reservation/order writes, production operation reporting, quality inspection, shipment, finance journal draft, payroll draft and document metadata operations.
- Dataset sizes and distributions are recorded in the load profile: users, parties/accounts, styles/variants/SKUs, BOM lines, supplier/PO/receipt lines, inventory lots/movements, production orders/bundles/events, quality inspections, customer orders, journal lines and documents.
- External provider and carrier response latency are measured separately; synthetic deterministic adapters are used for reproducibility.

## 4. Evidence and implementation crosswalk

| Evidence item | Required implementation/evidence locations |
|---|---|
| NFR catalogue + profile | This file; docs/requirements/ |
| API, command and event contracts | Laravel routes/controllers/services, OpenAPI, JSON Schema, outbox/inbox |
| Database integrity and scope | PostgreSQL migration catalogue, forced-RLS inventory, restricted-role tests |
| UI performance/accessibility | Angular routes/components/specs, browser traces, axe and keyboard results |
| Integration and queue reliability | Redis worker, outbox dispatcher, retry/fencing/dead-letter/reconciliation tests |
| Recovery and installer | docker/, Compose, Makefile, upgrade/restore scripts, exact release artifacts |
| Agent safety/continuity | ERP agent registry/control plane, typed capability adapters, secret references, deterministic provider and adversarial tests |

## 5. Status discipline

This catalogue sets measurable engineering test objectives. A target is NOT_RUN until the named workload/verification is executed and linked to an exact SHA. PASS applies only to the tested source SHA and recorded profile. Performance values are not advertised as a customer SLA until a representative deployment workload and topology are measured. No Product Owner sign-off is required for implementing, testing or merging this catalogue; the repository quality and release gates govern the engineering result.

## 6. Source standards

- docs/engineering/code-quality.md
- docs/architecture/platform-standard.md
- docs/security/saas-security.md
- docs/engineering/development-deployment.md
- docs/release/end-to-end-acceptance-security-deployment.md
- docs/architecture/enterprise-technology-and-agent-platform-standard.md
- docs/work-packages/production-execution-plan-wp00-wp16.md
