# WP-15 — analytics, integrations, intelligent operations and agent governance source map

**Disposition:** integration outbox, document, device and agent-governance foundations exist; complete connector lifecycle, event reliability, KPI catalogue and human-governed intelligent operations remain partial.

## Canonical source paths
- Controllers: `backend/app/Http/Controllers/{Agents/AgentGovernanceController,Integration/DocumentIntegrationController}.php`.
- Services: `backend/app/Services/{Agents/AgentGovernanceService,Integration/DeviceScanResolutionService,Integration/DocumentIntegrationService,Integration/IntegrationOutboxService}.php`.
- Baseline migration: `backend/database/migrations/2026_11_26_000021_create_documents_integrations_and_agent_controls.php`.
- Specs: `docs/analytics/integration-ai-control-tower.md`, `../../docs/architecture/enterprise-technology-and-agent-platform-standard.md`, `docs/references/reference-repositories.md`.
- Runtime review: AgentGovernanceService records tenant-scoped runs, input/output hashes, policy snapshots, usage and tool traces; proposal/approval paths preserve independent human decisions and A4 advisory-only behavior.
- Consolidated PR #39 agent/device grants: `backend/database/migrations/2026_11_29_000037_grant_agent_and_device_runtime_transition_columns.php`, restricted to designated transition columns and verified against app_runtime privileges.
- Consolidated PR #39 private document storage: private local disk default, byte/checksum verification, transactional metadata registration and compensation. Quality review migration 000038 is the WP-11 responsibility in this same train.

## Collected source/artifacts
- X POS limited reference files: durable invoice submit/idempotency and offline policy examples.
- Local app integration catalogue documents barcode, spreadsheet, document management, accounting and analytics adapters; not full canonical connector runtime.

## Remaining build / verification
Complete tenant-scoped connector registry, secret references, webhook/EDI contracts, outbox/inbox retries, dead-letter/replay/reconciliation, device registration and trust, scan provenance, object storage retention/access, BI KPI dictionary and event contracts. AI/optimization must provide explainable recommendations with human approval for consequential mutations. Verify no cross-tenant leaks, exact one-effect retry, replay and security grants on restricted roles.




## Verified corrective-action receipt — 29 November 2026

PR #39 exact candidate head `7068f5853896df384fa892e509b4cac9ca829b27` passed ERP CI [#46263877381](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46263877381) and combined WP verification [#46263877375](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46263877375). The backend suite passed 153 tests / 1,827 assertions, including `DocumentIntegrationStorageTest`, `DomainRlsSecurityTest`, dynamic forced-RLS inventory and least-privilege agent/device transition-column tests. The runtime role is granted only designated transition fields; approval/action history remains append-only. Private local storage is the default development disk; object storage remains optional.

Remaining: tenant-scoped connector/secret lifecycle; actual provider adapters and provider-substitution contract tests; governed capability/tool schemas and restricted worker execution; webhook/EDI adapters; durable inbox, outbox dispatch, retry, dead-letter replay and reconciliation; device registration/trust; exactly-one-effect proof; retention/legal hold/export/deletion; encrypted remote storage/restore; semantic KPI catalogue; user-facing operational agent workflows; and end-to-end safety/effectiveness evaluation.

**Implementation boundary clarification — 30 November 2026:** the inspected AgentGovernanceController permits only three enumerated draft-creation capability codes (purchase-order draft, customer-order draft and quality-inspection draft). AgentGovernanceService provides run/proposal/approval and restricted draft foundations; it is not evidence of a generic model-provider runtime or complete agent tool execution. The integration registry's MCP_TOOL connector type is a registry value, not proof of a deployed MCP runtime. Extend this only through the shared standard, with tenant/resource authorization, typed allowlists, independent approval, exact-SHA tests and operational controls. WP-15 remains active implementation; no capability is marked complete by this source-map update.

## Current integrated baseline — 30 November 2026

**Authoritative cross-WP reconciliation:** `docs/audit/wp00-wp16-integrated-baseline-reconciliation-2026-11-30.md`. This dated record supersedes older task-count, candidate-PR and branch-status statements earlier in this map without deleting historical evidence.

- Existing task inventory for this package: **8** PROD-WP task IDs; checked complete in the execution plan: **0**; remaining open there: **8**.
- Current package disposition: PR #39 integration/agent foundations and PR #42 cross-cutting technology/agent standard are merged. Provider adapters, tenant connections, secrets lifecycle, workers/inbox replay, semantic KPI/control tower and operational agent safety/evaluation remain open.
- Canonical integration branch: `delivery/autonomous-wp-01-16`; current audited head at this snapshot: `a8342ce5b1c4fb9bf8f993de4d3da31b2a3ccc1d`.
- Application source remains in the single canonical `backend/` and `frontend/` trees. This package map owns scope/source/evidence pointers, not a duplicate application implementation.
- The fixed WP-00→WP-16 order, existing task IDs, R3/GAR identity, architecture and human-only production/legal controls are unchanged.
