# WP-03 — enterprise SaaS, identity, organization and authorization source map

**Disposition:** substantial canonical foundation exists. Consolidated PR #39 was merged into delivery at `56a0b93d900f1805d8826dd15896e45cc70a2119`; full WP-03 acceptance remains open.

## Canonical source paths on delivery
- Controllers: `backend/app/Http/Controllers/Enterprise/{TenantController,TenantMembershipController,TenantInvitationController,TenantOwnershipController,LegalEntityController,BusinessSiteController,InventoryLocationController,TenantDomainRoleAssignmentController,AccessScopeController,PlatformAdministrationController}.php`
- Services: `backend/app/Services/{Tenant/TenantContextResolver,TenantMembershipService,TenantInvitationService,TenantOwnershipService,TenantProvisioningService,Authorization/DomainCapabilityAuthorizer,Authorization/TenantDomainRoleAssignmentService,ScopedAccessService,PlatformAdministrationService}.php`
- Middleware/models/support: `backend/app/Http/Middleware/{ResolveTenantContext,ResolveAuthenticatedIdentityContext}.php`, `backend/app/Models/{Tenant,TenantMembership,LegalEntity,User}.php`, `backend/app/Support/TenantContext.php`.
- Migrations: `2026_11_22_000001` tenant/entity/site foundation; `2026_11_24_000013` membership lifecycle; `000014` invitations; `2026_11_26_000027` domain roles; `000028` revoke roles; `000029` non-overlapping periods; `000030` locked membership reader; `000031` owner succession/exit; `000032` platform entitlements/lifecycle.
- Frontend: `frontend/src/app/features/auth/` and `frontend/src/app/features/enterprise/`.
- Tests: `backend/tests/Feature/{TenantIsolationTest,TenantMembershipLifecycleTest,TenantInvitationLifecycleTest,TenantProvisioningServiceTest,PlatformAdministrationTest}.php`; the corresponding merged tests are in the canonical backend tree, while complete WP-03 acceptance coverage remains open.

## Collected/candidate source — refreshed 28 November 2026
- Source-intake local app includes fixed Stockland roles/locations and a SQLite identity model; it is reference input only.
- PR #13 / `work/wp03-completion-2026-11-27`, head `735d404fdf996e58bd07140cd900dc55c50c13ed`: platform operator/scoped-access candidate. It is stale/diverged against delivery `3438ab47240c10ce5ea5f1f772c1570cc2191134` (122 ahead / 78 behind; merge base `f948bb85de4194ae18dc8ee8c974c3ad0986623c`); PR mergeable=false; exact-head workflow run was not observed in the current commit lookup. Candidate migrations 000033, 000034 and 000037 must enter the CAP-030 train.
- PR #29 / `work/wp03-org-structure-canonical-2026-11-28`, head `c716757e3b0fe091b2e6223b416237d32e455c8e`: current-base organization-master candidate; migration 000035. ERP CI #46089028046 and component/WP-01 verification #46089027993 passed on this candidate head. It remains unmerged; 125+ stress/browser/accessibility/organization acceptance remains NOT RUN.
- PR #21 / `work/wp03-org-master-runtime-2026-11-27` was superseded/closed and is not the active organization candidate. Preserve its review history; do not duplicate its implementation.
- PR #16 / `work/enterprise-organogram-doa-2026-11-27` and PR #19 / `work/wp03-wp14-organogram-payroll-plan-2026-11-27`: organogram/DoA design evidence, documentation candidates on older delivery base.
- PR #24 / `work/wp03-full-engineering-design-2026-11-27`: WP-03 engineering design; PR #25 / `work/wp03-enterprise-technical-design-2026-11-27`: separate enterprise technical design. Do not misattribute the branch names.
- The full live inventory and migration collision register is in `docs/audit/corrective-action-execution-ledger-2026-11-28.md`.

## Remaining build / verification
Finish WP-03 definition of done: delegated organization structure, job/position reporting, platform operator grant lifecycle, tenant/member scope design, API/RLS/identity isolation, concurrency and recovery tests, UI, operations bootstrap, and exact-SHA handover. Re-sequence migration collisions before integration. Scope must never weaken owner succession, RLS, or app_runtime least privilege.


## Consolidated WP-03 candidate — 29 November 2026

Base delivery SHA: `55deb5c00639aab42607decada2fd5dae2647c11`. Candidate branch: `work/wp03-enterprise-org-migration-train-2026-11-29`.

**Current migration order:**
- `2026_11_29_000033_create_organization_structure_masters.php`
- `2026_11_29_000034_create_platform_operator_grant_lifecycle.php`
- `2026_11_29_000035_secure_tenant_access_scope_mutations.php`
- `2026_11_29_000036_isolate_identity_control_functions.php`

**Current implementation paths:** organization API/controller/service; platform administration and operator-grant controllers/services; scoped-access controller/service and four registered tenant member access-scope routes; organization Angular workbench; platform tenant/operator Angular workbenches; isolated PostgreSQL `pgsql_control` connection; Docker/CI role bootstrap; feature and component tests.

**Security rule:** `app_control` is a separate non-superuser, non-CREATEROLE, non-BYPASSRLS role. It receives schema USAGE and EXECUTE only on explicitly granted fixed-search-path SECURITY DEFINER APIs; it gets no direct table DML. `app_runtime` has no execute on privileged operator/scope mutation functions. No platform operator identity is seeded. `SCOPED` domain authorization remains fail-closed outside the explicitly verified merchandising BRAND/MARKET/SITE read slice; all other APIs and dashboard metrics must not be treated as resource-scoped.

A PostgreSQL test seeds 126 records in each organization list, checks both pages and verifies page disjointness; it passed in combined exact-head verification #46261322312. Migration 000032 remains unchanged.


## Consolidated PR #39 exact verification — 29 November 2026

Source head `0b331c7a1d3103b01180baf28756bcbec9b1898a`; tested merge candidate `af24422cdba6c17ad5ab33b07323c91d9e59988f`; base `55deb5c00639aab42607decada2fd5dae2647c11`. ERP CI #46256648275 and combined WP #46256648283 passed. Backend 126 tests / 1,418 assertions; Angular 40 tests / 12 files and production build passed; 126-record pagination regression ran. Schema catalog: 138 tables, 1,994 columns, 2,677 constraints, 528 indexes, 474 FK relationships; 134 forced-RLS tables. Four non-forced tables are migrations, users, password_reset_tokens and personal_access_tokens; three global identity/recovery tables remain review-required. WP-03 acceptance remains PARTIAL: scoped target-resource enforcement, MFA/SSO, retention/legal hold/export/recovery, audit integrity, accessibility/browser/load/restore proof and real operator bootstrap remain open.


## 29 November 2026 — verified scoped-read increment (PR #39)

Current tested source head `6046d02b39390210717cea1eb03048780b503d45`, based on delivery `55deb5c00639aab42607decada2fd5dae2647c11`.

- ERP CI [#46261322276](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46261322276): PASS.
- Combined WP-00–WP-16 verification [#46261322312](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46261322312): all five jobs PASS, including candidate assembly.
- Laravel/PostgreSQL: 127 tests / 1,467 assertions PASS. The new `test_scoped_merchandising_reads_require_active_brand_and_market_grants_and_dashboard_fails_closed` passes.
- Angular 22 tests/build PASS; WP-00 governance and WP-01 R3 source-integrity jobs PASS.
- Exact clean PostgreSQL 18 catalog: 138 tables, 1,994 columns, 2,677 constraints, 528 indexes, 474 foreign keys; 134 tables RLS-enabled and forced. The schema register guard passed; four relations remain unforced and three global identity/recovery tables remain review-required.

**Implemented and tested:** active BRAND/MARKET READ/MANAGE filtering for brands, seasons, collections, range plans, range lines and assortment plans/lines; SITE filtering where a site is assigned; unbound brand and unmarketed season creation denied for scoped profiles; merchandising dashboard denied to scoped members until every KPI/queue is filterable. The range-freeze regression uses an independently assigned APPROVE member, preserving maker-checker separation.

**Still open:** entity, department, warehouse, channel and other record-level scopes; all remaining WP API/query paths and non-merchandising dashboards; end-to-end target-resource authorization coverage; MFA/OIDC/SSO, retention/legal hold/export/recovery, audit integrity, expiry jobs, operator bootstrap, browser/accessibility/load/concurrency/restore proof and migration upgrade/recovery. This scoped-read slice does not close WP-03 or CAP-030. PR #39 was later merged into delivery at `56a0b93d900f1805d8826dd15896e45cc70a2119`; the candidate-head test results above are historical verification of that integrated source.


## Current corrective-action receipt — 29 November 2026

PR #39 exact candidate head `7068f5853896df384fa892e509b4cac9ca829b27` passes ERP CI [#46263877381](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46263877381) and combined WP verification [#46263877375](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/46263877375). Backend 153 tests / 1,827 assertions; Angular 40 tests / 12 files and production build pass. Ordered migrations 000033–000041 cover organization structure, operator grants, scope mutation controls, privileged identity-function isolation, agent/device grants, quality review and payroll evidence/immutability. Tested merchandising brand/market/site read filtering is a partial scoped-access implementation; the merchandising dashboard remains fail-closed for scoped members until all KPIs/queues are filterable. ENTITY/DEPARTMENT/WAREHOUSE/CHANNEL and every remaining API/query/export/worker require scope coverage. MFA/SSO, retention/legal hold/export/recovery, audit integrity, operator bootstrap/expiry and migration upgrade/restore remain open. No platform operator is seeded and no production database is migrated.

## Current integrated baseline — 30 November 2026

**Authoritative cross-WP reconciliation:** `docs/audit/wp00-wp16-integrated-baseline-reconciliation-2026-11-30.md`. This dated record supersedes older task-count, candidate-PR and branch-status statements earlier in this map without deleting historical evidence.

- Existing task inventory for this package: **8** PROD-WP task IDs; checked complete in the execution plan: **0**; remaining open there: **8**.
- Current package disposition: PR #39 was merged into delivery at 56a0b93d900f1805d8826dd15896e45cc70a2119. Its tenant/org/identity foundations are integrated; full SaaS identity, operator UI, scope, lifecycle, entitlements and package acceptance remain open.
- Canonical integration branch: `delivery/autonomous-wp-01-16`; current audited head at this snapshot: `a8342ce5b1c4fb9bf8f993de4d3da31b2a3ccc1d`.
- Application source remains in the single canonical `backend/` and `frontend/` trees. This package map owns scope/source/evidence pointers, not a duplicate application implementation.
- The fixed WP-00→WP-16 order, existing task IDs, R3/GAR identity, architecture and human-only production/legal controls are unchanged.


## 3 December 2026 — tenant/application boundary hardening increment

The dedicated WP-03 working branch `work/wp03-tenant-application-boundary-2026-12-03` adds bounded corrections to the canonical implementation:

- Tenant-scoped browser routes require an authenticated session and an explicitly active customer tenant.
- Global tenant administration is guarded for active PLATFORM_ADMIN / PLATFORM_SUPPORT sessions; operator-grant administration is guarded for PLATFORM_ADMIN only.
- Tenant changes and session clearing emit a context-invalidation event; in-flight tenant-scoped HTTP subscriptions are cancelled, and the UI returns to the workspace home to discard old component state.
- Tenant middleware requires both an active membership and an ACTIVE global user identity. A regression test exercises a deactivated identity with an otherwise active membership.

These browser controls are defense-in-depth only. Laravel membership checks, authorization policies, platform control-function isolation, PostgreSQL forced RLS and restricted database roles remain authoritative. This increment does not close GAR-ENT-001–010, full resource-scope enforcement, platform lifecycle, privacy/retention, MFA/SSO, or WP-03 as a whole.


## 6 December 2026 — customer-resource authorization extension

The cross-cutting resource-scope service now supports CUSTOMER as a distinct resource type in addition to BRAND, SITE, MARKET, ENTITY, DEPARTMENT, WAREHOUSE and CHANNEL. The scope grant security-definer API validates that a customer account is ACTIVE and belongs to the requested tenant before it writes the audited grant. The access-scope HTTP contract and read filter expose this scope without replacing or merging the 128 R3 register or 120 legacy GAR records.

Customer-order creation and its credit/confirmation/reservation/dispatch transitions assert the target customer's exact grant together with the legal entity and channel. This is a WP-12 consumer of the WP-03 scope foundation, not evidence that resource enforcement for every WP-01–WP-16 API, report, export, background job, device, integration or agent is complete. Full tenant/customer boundary qualification, privacy and retention, recovery, MFA/SSO and lifecycle work remain open under their existing WP tasks.
