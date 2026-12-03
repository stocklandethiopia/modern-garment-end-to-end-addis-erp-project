# Standing Engineering Execution Workflow — Effective 3 December 2026

**Authority:** The Product Owner's explicit agreement in the project conversation on 3 December 2026, read together with the 2 December 2026 standing delegation amendment in `docs/agent/project-governance-agreement.md`.  
**Scope:** All WP-00–WP-16 work, all existing CAPs and PROD-WP tasks, all 128 R3 requirements, source registers, branches, pull requests, code, tests, handovers, project documents, installer work and final product delivery.  
**Status:** OWNER-DIRECTED STANDING WORKFLOW — EFFECTIVE IMMEDIATELY AND CONTINUOUS THROUGH FINAL PRODUCT DELIVERY.

## 1. One continuous engineering workflow — no second acceptance gate

There is **no separate formal engineering-acceptance stage and no second acceptance gate**. Do not create or require another engineering acceptance form, signature, meeting, acknowledgement, package sign-off, approval ceremony or duplicate per-requirement acceptance status to complete implementation, tests, a pull request, a work package, integration or GitHub technical release.

The existing delegation remains active. In-scope engineering decisions and delivery proceed autonomously in the approved WP sequence. Evidence and self-review are part of engineering execution; they are not an additional approval stage.

## 2. Build the approved product; act on findings

- The objective remains the complete, customer-neutral, end-to-end garment ERP and reproducible canonical master installer across WP-00–WP-16. Do not narrow the scope to fit a tool, runner, source sample or partial implementation.
- Use the existing 126-task execution plan and existing CAP/WP/R3/GAR identities. Do not create duplicate tasks, identifiers, approval states or parallel workflows.
- Every actionable in-scope finding receives an implementation response: **fix, improve or build** the affected source/capability, add the relevant regression or workflow test, and update the dependent code map, migration/API, operator guidance and handover.
- Continue in the fixed WP-00 → WP-16 order. When a particular item is blocked by a genuine external, legal/professional or human-only operational boundary, record its exact cause and next action, then continue all independent safe engineering work. A blocker on one action is not a stop on the project.
- The 128 R3 requirements are implementation scope. Their single canonical implementation status changes only when the corresponding target capability is actually implemented. Trace matrices and documentation do not count as business capability delivery.

## 3. Tests are engineering verification, not another acceptance procedure

The existing requirement scenarios (including AT-* identifiers), task definitions of done, automated tests and exact-SHA checks are executable engineering specifications and evidence. Run the applicable unit, feature, API/contract, PostgreSQL migration/RLS, authorization, concurrency/idempotency, frontend, browser, integration and end-to-end tests as the capability is built.

A passing test, build, security check or exact-SHA workflow is evidence for the scope it actually exercised. It is not a request for another acceptance meeting or a separate acceptance sign-off. A check that did not run is NOT RUN, never PASS; fix the cause or use an equivalent supported verification route without weakening the check.

Where historic trace CSVs retain a field named `acceptance_status`, treat it as legacy scenario-evidence metadata only. It is **not** a second approval state, separate engineering gate or reason to pause implementation. Do not maintain duplicate implementation and acceptance approval workflows.

## 4. Preserve real business, legal and operational authority

This direction removes the extra engineering-acceptance layer; it does not remove controls that are part of the ERP's actual business and security behavior. Qualified statutory/legal review and activation, authorized live financial/payroll execution, privileged production access, destructive production-data operations, and irreversible high-impact production actions remain subject to their specific accountable authority and controls.

These boundaries hold only the action that genuinely requires them. Continue design, source implementation, migrations, tests with synthetic data, non-production rehearsal, integration and installer/recovery preparation wherever safe.

## 5. Final product delivery

Complete the existing product scope and defined WP-16 engineering/release work: full connected business journeys, tenant/security controls, production builds, installer reproducibility, upgrade/rollback, backup/restore and disaster recovery, concurrency/performance/reliability, vulnerability/dependency checks, staging and operational/UAT scenarios where specified, exact-SHA evidence and the canonical GitHub release.

These are implementation and verification activities within the same continuous workflow. Do not append a second formal engineering acceptance or package sign-off after they pass. An actual production deployment may still require the relevant production credentials or accountable operator action; that is not another engineering-acceptance stage.

## 6. Documentation rule and precedence

This policy governs **all project documents**, including older documents, CAP ledgers, work-package plans, source maps, handovers, test matrices, audit reports, agent instructions and release records. Every new or materially updated project document must link to this policy or carry its operative rule. Existing historical records may preserve what was written at the time, but any conflicting historical wording is superseded for current and future execution by this standing direction.

Primary references:
- `docs/agent/project-governance-agreement.md` — owner delegation and standing amendments.
- `AGENTS.md` — mandatory contributor and coding-agent instructions.
- `docs/work-packages/production-execution-plan-wp00-wp16.md` — authoritative existing task sequence.
- `docs/audit/corrective-action-execution-ledger-2026-11-28.md` — CAP action/status evidence.
- `docs/work-packages/handover-register.md` — active branch, SHA, checks and next action.

**Operational instruction:** continue the build. Report actions, changed files, commits, exact verification, current implementation status and the next executable task. Do not ask the Product Owner to approve routine engineering or to repeat this instruction.
