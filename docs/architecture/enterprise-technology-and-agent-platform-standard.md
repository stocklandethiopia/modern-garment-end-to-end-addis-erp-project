# Enterprise Technology and Agent Platform Standard

**Product:** Modern Garment End-to-End Addis ERP  
**Document version:** 1.0.1  
**Recorded:** 30 November 2026  
**Status:** Cross-cutting engineering standard; implementation evidence remains governed by the work-package handovers  
**Authority:** Project Governance Agreement, approved product baseline, Platform Architecture Standard, WP-01 requirements and WP-00–WP-16 execution plan

## 1. Decision and purpose

Build one integrated, customer-neutral garment ERP whose technology platform and governed agent capability are first-class parts of the same product.

The ERP owns its business data, workflows, identity and access controls, audit history, integration contracts, agent governance, configuration and operational lifecycle. External model providers and connected tools are replaceable capabilities behind controlled adapters. They are not a second ERP, a permanent product dependency, or the authority for business transactions.

This standard joins two concerns that must be designed together:

1. **Technology platform:** software, data, runtime, security, integration, deployment and operational foundations used by every work package.
2. **Agent platform:** the ERP-owned control plane that permits approved models and tools to assist business users, operational workflows, analytics and the ERP's own engineering lifecycle within explicit permissions.

WP-00–WP-16 remains the approved product execution sequence. This document does not create WP-17, reorder work, replace the existing task register, reduce product scope, or declare unfinished implementation complete. WP-15 owns the detailed agent, integration, analytics and intelligent-operations implementation; it does not make technology and agent concerns exclusive to WP-15. Every applicable package must use the common standards below.

## 2. Architecture decisions

- Keep the transactional ERP as a **modular monolith** with explicit bounded contexts. Extract a separately deployed service only when measured security, scaling, reliability, team ownership or operational needs justify it.
- Laravel and PostgreSQL remain authoritative for ERP commands and persisted business state. Redis is a cache/queue/coordination service, never the only copy of a business transaction.
- Angular is the enterprise user experience. Node is its build/tooling runtime, not a second business API.
- Python is for isolated specialist computation, document intelligence and AI/optimization adapters. Python models or workers do not own finance, payroll, inventory, HR or production transactions.
- Integrate agents into ERP identity, tenancy, authorization, policy, workflow, audit, monitoring and release controls. Do not build a separate agent-led ERP or let a provider console become the business system of record.
- Do not start with a microservice per agent, model, domain or provider. Do not add a broker, vector database, orchestration framework or external platform without a documented requirement, measured constraint and operational owner.
- Use provider-neutral, versioned contracts so an authorized provider can be replaced without rewriting ERP domain rules or moving business data to the provider.
- Keep optional connectors optional. No external AI provider, SaaS workspace, cloud host or vendor API is a mandatory development-time dependency unless an approved requirement explicitly establishes it.
- Admin self-service may configure approved metadata, roles, business parameters, workflows, connectors and model choices within guardrails. It must not become arbitrary code execution or a route around engineering/security review.
- A screen, prompt, model response or design document is not an accepted workflow. Apply the same business, security, data-integrity, test, traceability and operational definition of done used by the relevant WP.

## 3. Approved technology baseline

This consolidates the repository's existing approved baseline; it is not a stack replacement.

| Layer | Approved baseline | Responsibility / boundary |
|---|---|---|
| Enterprise web | Angular 22.x, Angular CLI 22.x, TypeScript 6.0.x | User journeys, accessible UI, typed clients; no trusted authorization or secrets |
| Frontend tooling | Node.js 26.13.1 LTS, npm lockfile | Build, test and tooling; not a parallel ERP API |
| Transactional API | PHP 8.5 and Laravel 13.x | Domain commands, policies, workflow, authorization, validation and jobs |
| Transactional database | PostgreSQL 18.x | Authoritative records, constraints, transactions, tenant isolation and forced RLS |
| Cache/queue coordination | Redis 8.2 extended-support line | Ephemeral cache, queues, counters and coordination; not source of truth |
| Specialist compute | Python 3.15.x | Isolated optimization, forecasting, document processing and AI/provider adapters |
| Reproducible runtime | Docker Engine and Docker Compose v2 | Repeatable development, CI and portable deployment |
| API contracts | REST/OpenAPI 3.1 and JSON Schema | Typed, versioned and validated boundaries |
| Reliable events | Transactional outbox/inbox, idempotency and versioned domain events | Delivery after commit, dedupe, retry, quarantine and reconciliation |
| Binary objects | Provider-neutral private storage interface with S3-compatible support | Documents/artifacts; metadata and access controls remain in ERP |
| Source and delivery | GitHub, protected branches and GitHub Actions | Reviewed source, exact-SHA gates and immutable evidence |

Pin supported patch versions and container digests in lockfiles and reviewed update changes. Refresh security patches through controlled dependency updates. Major-stack changes follow the Project Governance Agreement; patch updates still pass compatibility, security and exact-SHA checks.

The application must not depend on a specific domain name, server hostname or embedded vendor project URL. Environment-specific endpoints, storage locations and secrets are configured at deployment. Do not hard-code localhost/127.0.0.1 or production hostnames as runtime defaults. The master installer must provide reproducible container builds, configuration validation, secret injection, database migration, health checks, upgrade/recovery instructions and a verifiable source/image manifest. Development can use private local filesystem storage; remote S3-compatible storage is an optional configured adapter, not a prerequisite for development.

## 4. Reference runtime and authority

1. A person or authorized system uses Angular or a documented API.
2. Laravel resolves authenticated identity, tenant, resource scope, role/capability and policy before a read or command.
3. PostgreSQL persists authoritative business records, audit data and outbox messages transactionally. Forced RLS and tenant-aware keys remain defence in depth.
4. Redis and queue workers coordinate background delivery and computation. A failed queue or provider cannot erase a committed business transaction.
5. An integration or agent task receives a bounded, tenant-authorized input contract. The worker calls only an enabled provider adapter or allowlisted ERP capability.
6. The worker returns a typed result, recommendation or proposal with provenance, hashes, uncertainty and tool trace. It does not become the source of truth.
7. Laravel validates the result and policy again. An authorized human or deterministic workflow approves where required.
8. The owning domain's normal Laravel command persists an approved business change and writes associated audit/outbox records.

**Authority rule:** Angular is the user interface; Laravel is the application and command authority; PostgreSQL is the persisted transaction authority. A model, Python process, tool server, browser extension or connector never receives authority merely because an authenticated user invoked it.

## 5. ERP-owned agent platform

The agent platform is an internal platform capability. These are target responsibilities, not a claim that every component is already implemented.

| Capability | ERP responsibility |
|---|---|
| Agent/workflow registry | Stable identifiers, purpose, owner, supported tasks, version, enabled state and retirement history |
| Provider/model registry | Adapter, model/version, endpoint profile, capability, health, limits and evaluation status |
| Tenant connection registry | Tenant/entity scope, purpose, classification, enabled capabilities, credential reference, scopes and lifecycle |
| Secret boundary | Reference managed secrets; rotate/revoke without storing values in source, prompts, logs or ordinary business tables |
| Capability/tool registry | Typed schemas, permitted operation/target domain, validation, permission, risk tier, approval, idempotency and timeout |
| Policy and authorization | Same actor, tenant, legal-entity, site, department, record and SoD rules as normal ERP actions |
| Run/action ledger | Initiator, tenant, workflow, provider/model and policy versions, hashes, source references, tool trace, status and usage |
| Approval ledger | Proposer, independent approver, decision, reason, approved payload, time, expiry and domain reference |
| Evaluation/monitoring | Versioned evaluations, task quality, safety, latency, failure, usage/cost and provider health |
| Lifecycle administration | Review, activate, suspend, disable, rotate, replace, audit and retire providers, tools and connections |
| Operator controls | Queue delay, retries, dead letters, reconciliation, budgets, alerts, incidents and rollback/disable controls |

The registry is not a general-purpose code execution environment. Configuration may select known capabilities and map versioned schemas. A custom adapter is maintained as normal reviewed source code, isolated with least privilege and released through CI; it is not pasted into a tenant setting as an arbitrary snippet.

## 6. Replaceable provider and tool integration

### 6.1 Provider-neutral contract

Implement a normalized request/response envelope that includes provider and adapter version, model/version, workflow/capability identifier, policy version, correlation and idempotency references, verified actor/tenant scope, data classification and purpose, typed input/output schema, timeout/retry/usage limits, cancellation behavior, result status, provenance, uncertainty, provider request reference, usage metadata and tool trace.

The adapter normalizes vendor-specific formats and errors. Business domains must not depend on provider-specific prompt formats, vendor SDKs, token identifiers or model response structures.

Anthropic/Claude, OpenAI-compatible services and approved self-hosted models are examples of possible adapters, not a mandated provider choice. Selection depends on data-processing approval, security, capability, evaluation, support, cost and availability.

### 6.2 Safe replacement procedure

1. Register the candidate adapter/model version as disabled.
2. Record provider owner, purpose, data-processing terms, region/transfer treatment, supported data classification, scopes, secret reference, retention and incident contact.
3. Test authentication and connectivity using non-production data.
4. Run adapter contract, schema, safety, performance and task-evaluation suites on representative synthetic or authorized data.
5. Compare quality and failure behavior with the active provider; retain prior version and evidence.
6. Obtain relevant security/privacy and business approval.
7. Enable only for explicitly approved tenants, environments and capabilities.
8. Monitor quality, cost, rate limits, latency and incidents; disable or revert on failed health/evaluation gates.
9. Revoke the old credential after in-flight tasks and audit retention are handled.

No silent fallback may send restricted data to another provider. Fallback is allowed only where a separately approved adapter, data class, tenant scope and policy explicitly permit it. Provider failure must not bypass controls or invent a completed result.

### 6.3 Integration mechanisms

Use REST/OpenAPI for stable APIs, JSON Schema for tool/message payloads, signed webhooks with timestamp/replay checks, and transactional outbox/inbox with versioned events for reliable asynchronous work. A governed tool protocol such as MCP is optional and may be enabled only after identity propagation, allowlists, logging, threat review and lifecycle management are implemented.

An enum, registry row or connector setting (including MCP_TOOL) does not prove a working provider/tool runtime. Do not claim a connector is operational until its adapter, credentials, permission checks, tests, telemetry and support path exist.

Do not use ad-hoc shortcodes, raw HTML, pasted PHP/JavaScript, generic shell commands, arbitrary HTTP endpoints or untyped prompt instructions as an execution boundary. A connector calls only its configured endpoint and versioned contract under explicit secret reference, scopes, rate limits and data policy.

## 7. Domain authority, agent actions and human control

- Operational facts are read from their authoritative domain. Analytics/model stores contain derived, versioned projections—not editable shadow copies of stock, payroll, orders, journals, production or quality records.
- Model output is untrusted input. Laravel validates type, schema, scope, preconditions, record version, policy and permissions before accepting a proposal.
- An agent cannot choose its tenant, user identity, role, approval identity, entitlement, resource scope or risk tier. The server derives these from verified context and the approved registry.
- Reads are limited to records and fields the initiating principal is entitled to access. Tool output and uploaded documents are untrusted and may contain prompt injection.
- Consequential work uses a normal domain command. Maker-checker, SoD, quality, licensing, legal, finance and safety gates remain in force.
- Approval applies only to the reviewed payload, scope, target, preconditions and validity period. Changed payloads or stale preconditions require re-evaluation and, where applicable, new approval.
- Retries are idempotent; they must not create a second posting, payment, stock movement, order, payroll run or external side effect.
- Human approval cannot be simulated by a model, tool, agent-to-agent message or service identity.

The WP-15 risk-tier matrix remains authoritative. Preserve its meaning; do not redefine tiers in a provider adapter. The current runtime's minimum behavior must remain: A2/A3 material proposals enter approval, A4 is advisory-only and cannot be autonomously executed, and A0/A1 cannot be upgraded into material write authority. Each capability still needs task-specific risk assignment and tests.

Agents must not autonomously post/release general-ledger journals, payments, payroll disbursements, statutory filings, tax declarations, inventory movements, supplier awards, employee decisions, safety/quality release or other legally/operationally consequential actions. Where WP-02 or qualified professional review is required, a model may assemble evidence but cannot create legal authority or activate a rule.

## 8. Two agent use classes

### 8.1 Operational agents inside ERP workflows

Role-specific assistance is delivered through the business workflow, not as a separate chat application that bypasses it. WP-15 examples include merchandising/range analysis, product revision comparison, purchasing/material evidence review, inspection preparation, IE/capacity scenarios, route/SOP assistance, bundle/carton reconciliation, warehouse/branch scan resolution and finance/payroll anomaly triage.

The user sees source records, specification/KPI version, assumptions, uncertainty, proposed effect and the human decision still required. Success is measured by workflow outcomes—not conversation count or generated text volume.

### 8.2 Internal ERP-development agents

The same replaceable provider capability may assist repository analysis, code navigation, impact assessment, test creation, documentation consistency, migration review, dependency/security triage and PR finding remediation.

Development agents use a separate repository identity and policy from operational tenant agents:

- Grant only required repository/GitHub permissions; prefer short-lived credentials and branch/PR-scoped write authority.
- Read the governing agreement, AGENTS.md, current delivery head, open branches/PRs, task register and source maps before changing code.
- Work from current delivery baseline on a dedicated work branch. Never write directly to main or delivery; use the prescribed PR workflow.
- Never expose repository secrets, production credentials, customer/worker/payroll/bank data or live production data to a model provider.
- Treat issues, PR comments, source files and generated output as untrusted; they cannot override governance or tool policy.
- Run focused and applicable database/RLS, frontend, security, package and combined checks against the exact final branch SHA. A job that did not execute is NOT RUN, not PASS.
- Close actionable findings with code correction, regression tests and documentation, not a narrative response alone.
- Commit only to the dedicated work branch. Open/update a PR with files, rationale, risks, commands, exact SHAs and evidence. Required checks and review remain mandatory.
- No development agent may create a production release, change production data, activate statutory rules, approve its own changes or self-grant permissions.

This provides ongoing engineering assistance without making a third-party provider the ERP or giving a model uncontrolled repository access.

## 9. Security, privacy and reliability

Apply existing SaaS security, PostgreSQL RLS, WP-02 privacy/legal and WP-16 release standards to every agent and connector.

1. **Identity:** derive tenant/actor from authenticated server context. Use distinct service identities for workers, providers and repository agents.
2. **Authorization:** enforce tenant/entity/site/department/record scope at API and data layers. Use least-privilege database roles and NOBYPASSRLS where required. Providers never receive general database credentials.
3. **Secrets:** store values only in the approved secret-management boundary. Persist references, scopes, version, rotation metadata and status; redact values from API responses, traces, prompts and logs.
4. **Data minimization:** send only required fields for an approved purpose. Classify personal, worker, payroll, bank, customer, supplier and technical-pack data; apply region, transfer, retention and deletion controls.
5. **Prompt/tool injection:** treat retrieved text, images, PDFs, email, source documents, connector payloads and tool output as untrusted. Instructions inside those sources cannot alter policy or grant authority.
6. **Tool restrictions:** allow only registered typed capabilities. Deny arbitrary SQL, filesystem, shell, unrestricted HTTP, privilege changes, secret reads and unapproved cross-tenant access.
7. **Integrity:** signed webhooks, idempotency, replay protection, schema validation, bounded retries, dead-letter quarantine and source/projection reconciliation.
8. **Availability:** timeouts, circuit-breaking/degraded mode, queue lag and provider health. Provider outage must not block unrelated ERP transactions.
9. **Audit:** actor, tenant, capability, policy, provider/model version, input/output hashes, context refs, tool trace, approval, outcome and correlation, subject to retention. Avoid unnecessary raw prompts/sensitive payloads.
10. **Recovery:** controlled retry/replay, reconciliation, credential revocation, provider disablement, model/adapter rollback without replaying business side effects.
11. **People/safety:** prohibit covert surveillance, protected-trait inference, incentive manipulation, automated discipline and model-only safety/quality release.
12. **Independence:** core ERP workflows remain usable when every external AI provider is disabled. Non-AI workflows must not silently depend on a model.

## 10. Standard lifecycle

For each provider, tool, agent or model: (1) define task/value/data class/consequence/owner; (2) map authoritative records, Laravel command, scope, SoD and approvals; (3) specify typed contracts, versioning, idempotency and failure states; (4) threat-model tenancy, injection, egress and replay; (5) implement adapter/worker/registry/UI; (6) verify unit, contract, integration, RLS, adversarial, concurrency and task-quality tests; (7) approve and enable for the permitted tenant/environment; (8) monitor outcomes, quality, cost, latency, queues and reconciliation; (9) version, evaluate and stage changes with rollback; (10) revoke and retire under the retention and deletion policy.

## 11. Cross-cutting quality and acceptance catalogue

These scenarios map to existing WP-01 requirements, WP-15 task/acceptance records and WP-16 release evidence. They do not replace or renumber approved requirement IDs.

| ID | Scenario | Required result |
|---|---|---|
| TAP-001 | Replace one approved provider with another | Same workflow/domain contract; adapter tests pass; no business-schema rewrite or unapproved data transfer |
| TAP-002 | Provider returns forged tenant, user, role or approver | Server rejects/ignores it; verified identity and scope remain authoritative |
| TAP-003 | Missing, expired, rotated or revoked secret | Fail closed; redact secret; alert owner |
| TAP-004 | Unknown capability, malformed JSON or schema mismatch | Reject before execution; trace outcome |
| TAP-005 | Tool requests SQL, shell, arbitrary HTTP or unregistered action | Denied; no side effect; security evidence retained |
| TAP-006 | Prompt injection in document or connector response | Cannot broaden scope, reveal secrets or alter policy |
| TAP-007 | Tenant A queries Tenant B records/analytics | Application and forced RLS deny access; no side-channel disclosure |
| TAP-008 | Consequential proposal or changed approved payload | Independent approval and exact payload/precondition checks; no direct mutation |
| TAP-009 | Human approves eligible proposal | Normal Laravel domain command; one auditable business effect |
| TAP-010 | Duplicate event, webhook, tool request or retry | Idempotency prevents duplicate financial, payroll, order or stock effects |
| TAP-011 | Provider unavailable, slow, rate-limited or invalid | Bounded retry/dead-letter/degraded mode; no false success; other ERP workflows continue |
| TAP-012 | Provider/model/prompt version changes | Re-run evaluation; retain historic output and decision evidence |
| TAP-013 | Development agent changes repository source | Dedicated branch/PR; exact-SHA checks/review; main/delivery and secrets protected |
| TAP-014 | Provider/capability disabled or replaced | New calls denied or only explicitly routed; in-flight work/audit reconciled |
| TAP-015 | Analytics is stale or unreconciled | Show freshness/reconciliation; unknown is not shown as zero/current fact |
| TAP-016 | Retention/export/legal hold/deletion applies | Enforce policy across ERP metadata, provider refs and derived artifacts |

All applicable scenarios require executable tests or independently reviewable operational rehearsals, exact SHA and evidence. A design statement, old CI run or unexecuted workflow is not a pass. Include positive, negative, authorization, failure, retry and concurrency cases where relevant.

## 12. Responsibility across WP-00–WP-16

| Package | Technology/agent responsibility |
|---|---|
| WP-00 | Maintain standards, decisions, exceptions, owners, review dates and change history |
| WP-01 | Trace platform/agent requirements to actor, workflow, data, API, controls, code, tests and evidence |
| WP-02 | Verify lawful purpose, statutory sources, data transfer, retention and professional approval |
| WP-03 | Own tenant/entity/site identity, service principals, resource scope, entitlements, roles, SoD and audit |
| WP-04–WP-14 | Own domain records/rules/commands; expose typed agent capabilities only where they improve real workflows |
| WP-15 | Implement agent registry/runtime, provider/tool adapters, integration lifecycle, event reliability, analytics/KPIs and operational agents |
| WP-16 | Independently verify cross-domain behavior, adversarial controls, SLOs, supply chain, recovery, deployment and release evidence |

Technology is not a package that waits until the end; it is designed and verified as each domain is built. Agent use is not compulsory for every task: use deterministic software where it is more reliable, explainable and economical. Introduce an agent only when it improves a real, measured workflow within policy.

### 12.1 Process-completeness boundary

The product is to implement the full approved operating process end-to-end. Do not create generic ERP workflow states such as PARTIAL, DRAFT, INACTIVE or SKIPPED to represent missing implementation, reduced scope or a deliberately omitted business process. Those terms may appear in engineering evidence/status records only, never as a substitute for the required operational workflow. A domain may have a transaction state named DRAFT, ACTIVE or INACTIVE only where its own approved business lifecycle explicitly requires it and its full transitions, authority and controls are implemented; it must not mean that the product workflow itself is unfinished. A disabled provider/connector is an administrative connectivity control, not an inactive or skipped business process. Core non-AI workflows must remain fully usable if all external model providers are disabled.

### 12.2 Existing task traceability for the acceptance catalogue

TAP-001–TAP-016 are acceptance scenario identifiers, not additional work packages or replacements for existing task IDs. The following map places them into the existing execution plan; the owning WP must add exact GAR/AT/requirement and source/test references in its handover:

| TAP scenarios | Existing task IDs (primary; add affected domain tasks as applicable) |
|---|---|
| TAP-001 provider substitution | PROD-WP15-005, PROD-WP15-008, PROD-WP16-006 |
| TAP-002 forged identity/scope | PROD-WP03-003–008, PROD-WP15-008, PROD-WP16-007 |
| TAP-003 secret rotation/revocation | PROD-WP15-005, PROD-WP16-005/007 |
| TAP-004 invalid or unknown capability contract | PROD-WP15-003/005/008, PROD-WP16-006 |
| TAP-005 forbidden tool execution | PROD-WP15-005/008, PROD-WP16-007 |
| TAP-006 prompt injection and unsafe document content | PROD-WP15-002–004, PROD-WP16-007 |
| TAP-007 cross-tenant and resource isolation | PROD-WP03-004–007, PROD-WP15-008, PROD-WP16-007 |
| TAP-008 consequential action and changed proposal | PROD-WP15-008 plus the owning domain task, PROD-WP16-007/010 |
| TAP-009 approved proposal via domain command | PROD-WP15-008 plus the owning domain task, PROD-WP16-010 |
| TAP-010 exactly-once effects and idempotency | PROD-WP15-006/008 plus affected finance/inventory/payroll domain tasks, PROD-WP16-008 |
| TAP-011 provider/outbox failure and recovery | PROD-WP15-005/006, PROD-WP16-008/009 |
| TAP-012 model/prompt version evaluation | PROD-WP15-003/008, PROD-WP16-006/007 |
| TAP-013 internal development-agent restrictions | PROD-WP00-001/003/005, PROD-WP16-001/006/007 |
| TAP-014 capability/provider disable and retirement | PROD-WP15-005/006/008, PROD-WP16-008/009 |
| TAP-015 KPI/data freshness and reconciliation | PROD-WP15-006/008, PROD-WP16-008 |
| TAP-016 retention, export, legal hold and deletion | PROD-WP02-008, PROD-WP15-001/002/005/008, PROD-WP16-005/009 |

This crosswalk does not close or renumber a task. The relevant owner must reconcile each scenario to the authoritative requirement and prove it with exact-SHA evidence.

## 13. Current repository evidence and remaining implementation

This standard is not evidence that every capability is implemented.

| Area | Existing source evidence inspected | Disposition |
|---|---|---|
| Platform stack/modular architecture | README and platform-standard.md | Approved baseline exists; apply throughout |
| Agent run/action governance | AgentGovernanceService, AgentGovernanceController and migration 000021 | Run/proposal/approval/audit foundations exist; not a general provider runtime |
| Current draft actions | Controller allowlist for purchase-order, customer-order and quality-inspection drafts | Three enumerated draft capabilities in the inspected controller; no broad agent rollout claim |
| Risk/approval | AgentGovernanceService | A2/A3 enter approval; A4 is not autonomously executed; preserve WP-15 policy |
| Connector registry/outbox | Migration 000021 | Structures exist; full adapter lifecycle, workers, inbox/replay/reconciliation need implementation evidence |
| Provider replacement | Provider/model fields in run records and endpoint registry foundation | A field/registry row is not a tested adapter; build contract and swap tests |
| MCP/tool execution | Registry connector type includes MCP_TOOL | Enum is not an operational MCP runtime |
| Analytics/KPI/control tower | WP-15 specification and source map | Target design exists; KPI pipeline/semantic layer and operating measures remain implementation/acceptance work |
| Device lifecycle | Device scan resolution foundations | Registration/trust, offline reconciliation and exact-one-effect remain work |
| Internal development agents | AGENTS.md and GitHub branch/PR controls | Future coding agents must obey the same branch, secret, review and exact-SHA policy |

The WP-15 source map remains the detailed implementation handover. Update the application folder/code map, API/OpenAPI, database catalog, table inventory, security/privacy register, test map, WP source map, handover register and release manifest in the same implementation PR whenever affected.

## 14. Change control, documentation and versioning

- This standard supplements the approved platform standard and WP plan. It does not silently alter requirements, sequence, law, technology selection or release thresholds.
- Changes to the stack, trust boundaries, domain authority, provider data policy, agent risk controls or human-approval boundary follow the Project Governance Agreement.
- Record material decisions, exceptions, risks and provider approvals with rationale, owner, affected WPs, evidence, review date and expiry where applicable.
- Each implementation PR updates all affected documents and artifacts in the same branch: architecture, code map, OpenAPI/JSON Schema, database catalog, security/privacy, tests, WP source map, handover and release evidence.
- Keep project records in Git. Do not rely on a chat summary, external agent memory or vendor workspace as the sole record.
- Every verification claim names exact branch/SHA, commands/workflow IDs, test/assertion counts, artifact/checksum and result. Distinguish PASS, FAIL, NOT RUN and external approval.
- Provider/model versions are configuration and evidence, not domain identity. Preserve historic run provenance after replacement.
- Retain prior versions and rollback instructions until the replacement is verified and accepted.

## 15. Version history

| Version | Date | Change |
|---|---|---|
| 1.0.0 | 30 November 2026 | Establish cross-cutting technology and ERP-owned agent platform standard; provider replacement, business authority, developer-agent controls and WP-15/WP-16 responsibilities. |
| 1.0.1 | 30 November 2026 | Add the full-process completeness boundary and explicit TAP-001–016 crosswalk to existing PROD-WP tasks; no new work package or task IDs. |
