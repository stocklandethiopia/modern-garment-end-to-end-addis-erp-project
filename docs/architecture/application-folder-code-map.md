# Application folder and code-location map

**Repository:** `stocklandethiopia/modern-garment-end-to-end-addis-erp-project`  
**Last full source map reconciliation:** delivery `1c3f55a3d565d91d3e8692ca32e6f8036a6259d8` (30 November 2026).  
**Current WP-16 guard branch:** `work/wp16-cap030-migration-static-guard-2026-11-30`; PR #43 targets canonical delivery and the code guard passed its first exact-head verification.  
**Current WP-01 workstream:** CAP-004 candidate register/method traces are integrated by PR #40 merge `044f788bb02445845038a2ee654fc1d0db29acd8`; next implementation begins with WP-02.  
**Historical WP-03 baseline:** PR #9 merged at `bd41c83e141835db3c0f03ac8d711096728a07b4`; exact-head ERP CI [#45899259026](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/45899259026) and combined WP verification [#45899259071](https://github.com/stocklandethiopia/modern-garment-end-to-end-addis-erp-project/actions/runs/45899259071) passed. The current continuation added privileged tenant-register read auditing, verified in PR #11 on exact SHA `92d99588f10a281ef41ae87e27deeb1b6a31ff70` (ERP CI #45900565705; combined WP verification #45900565706; 93 backend tests / 1,081 assertions; artifact ID `15155567006`).  
**Purpose:** authoritative path map for the Laravel API, Angular application, migrations, tests, route registration and governed project documentation.

This map records the tracked code paths that existed at the inspected delivery head. It is a location index, not a claim that every listed domain is complete. A file being present only proves that source exists; the work-package handover register and exact-SHA test evidence determine implementation/acceptance status.

## 1. Repository layout

```text
repository-root/
├── .github/workflows/           # CI and package-verification workflows
├── AGENTS.md                    # contributor/agent rules
├── README.md                    # product entry point and setup links
├── Makefile                     # developer tasks
├── docker-compose.yml           # local PostgreSQL/Redis services
├── docker/postgres/init/        # restricted DB role bootstrap
├── backend/                     # Laravel 13 / PHP 8.5 API
├── frontend/                    # Angular 22 / TypeScript web client
├── docs/                        # approved product, architecture and WP evidence
└── work-packages/               # versioned source-package evidence and checksums
```

**Delivery baseline inventory (`bd41c83`):** 286 tracked files across 385 tree entries.  
**Current WP-03 candidate inventory:** 299 tracked files across 398 tree entries, including 73 files under `backend/app/`, 34 migrations, 13 backend test files and 68 files under `frontend/src/app/`. The primary application code is under `backend/app/` and `frontend/src/app/`; no additional product/runtime application exists at the repository root.

## 2. Backend — Laravel API

### 2.1 Application source

```text
backend/app/
├── Console/Commands/
│   └── ProvisionTenantOwner.php
├── Http/
│   ├── Controllers/
│   │   ├── Controller.php
│   │   ├── Agents/AgentGovernanceController.php
│   │   ├── Auth/TokenController.php
│   │   ├── Distribution/FinishedGoodsController.php
│   │   ├── Enterprise/
│   │   │   ├── AccessScopeController.php
│   │   │   ├── BusinessSiteController.php
│   │   │   ├── InventoryLocationController.php
│   │   │   ├── LegalEntityController.php
│   │   │   ├── LicensingEvidenceController.php
│   │   │   ├── TenantController.php
│   │   │   ├── TenantDomainRoleAssignmentController.php
│   │   │   ├── TenantInvitationController.php
│   │   │   └── TenantMembershipController.php
│   │   ├── Finance/FinanceControlController.php
│   │   ├── Integration/DocumentIntegrationController.php
│   │   ├── Manufacturing/ManufacturingController.php
│   │   ├── Merchandising/
│   │   │   ├── AssortmentAccountTermsController.php
│   │   │   ├── CommercialPricingController.php
│   │   │   ├── DemandPlanningController.php
│   │   │   ├── EvidencePolicyController.php
│   │   │   ├── InitiativeController.php
│   │   │   ├── InitiativeConditionController.php   # owner evidence submission and independent condition review
│   │   │   ├── InsightSourceController.php
│   │   │   ├── MarketInsightController.php
│   │   │   ├── MerchandisingPlanningController.php
│   │   │   ├── MerchandisingReportingController.php
│   │   │   └── OtbPlanningController.php
│   │   ├── Planning/IndustrialEngineeringController.php
│   │   ├── ProductDevelopment/
│   │   │   ├── BomTechnicalPackController.php
│   │   │   ├── MeasurementPatternController.php
│   │   │   ├── ProductDevelopmentController.php
│   │   │   └── SampleFitController.php
│   │   ├── Quality/QualityController.php
│   │   └── Sourcing/SourcingController.php
│   └── Middleware/
│       ├── EnsureTokenAbility.php
│       ├── ResolveAuthenticatedIdentityContext.php
│       └── ResolveTenantContext.php
├── Models/
│   ├── LegalEntity.php
│   ├── Tenant.php
│   ├── TenantMembership.php
│   └── User.php
├── Notifications/TenantInvitationNotification.php
├── Providers/AppServiceProvider.php
├── Services/
│   ├── Agents/AgentGovernanceService.php
│   ├── Authorization/
│   │   ├── DomainCapabilityAuthorizer.php
│   │   └── TenantDomainRoleAssignmentService.php
│   ├── Distribution/FinishedGoodsService.php
│   ├── Finance/FinanceControlService.php
│   ├── Integration/
│   │   ├── DeviceScanResolutionService.php
│   │   ├── DocumentIntegrationService.php
│   │   └── IntegrationOutboxService.php
│   ├── Inventory/InventoryLedgerService.php
│   ├── Manufacturing/ManufacturingExecutionService.php
│   ├── Merchandising/
│   │   ├── AssortmentAccountTermsService.php
│   │   ├── EvidencePolicyService.php
│   │   ├── EvidenceSufficiencyService.php
│   │   │   ├── InitiativeConditionService.php          # condition evidence, independent verification and final approval
│   │   └── MerchandisingDashboardService.php
│   ├── Planning/IndustrialEngineeringService.php
│   ├── ProductDevelopment/BomTechnicalPackService.php
│   ├── Quality/QualityControlService.php
│   ├── Sourcing/SourcingService.php
│   ├── Support/DecimalQuantity.php
│   ├── Tenant/
│   │   └── TenantContextResolver.php
│   ├── ScopedAccessService.php
│   ├── TenantInvitationService.php
│   ├── TenantMembershipService.php
│   └── TenantProvisioningService.php
└── Support/TenantContext.php
```

**Backend responsibility rules**

| Location | Owns |
|---|---|
| `Http/Controllers/{Domain}/` | HTTP request validation, authorization invocation, response contract; no cross-domain business orchestration in controllers |
| `Http/Middleware/` | Authentication identity, tenant transaction context and token-ability enforcement |
| `Models/` | Laravel model identity/relationships; not a substitute for domain services or database controls |
| `Services/{Domain}/` | Domain use cases, transaction boundaries, business invariants and audit/outbox effects |
| `Services/Authorization/` | Tenant membership, role-to-capability and assignment controls |
| `Services/Integration/` | Device scan resolution, document ingestion and transactional outbox/retry |
| `Services/Support/` | Shared low-level helpers (for example exact decimal quantity), not business ownership |
| `Providers/AppServiceProvider.php` | Application boot and Gate/capability registration |
| `Console/Commands/` | Controlled administrative commands; owner provisioning is not an HTTP signup shortcut |

### 2.2 Laravel boot, routes and configuration

```text
backend/
├── artisan
├── bootstrap/
│   ├── app.php                  # Laravel application and route/middleware bootstrap
│   └── providers.php            # provider registration
├── config/
│   ├── app.php
│   ├── auth.php
│   ├── cache.php
│   ├── database.php
│   ├── filesystems.php
│   ├── hashing.php
│   ├── logging.php
│   ├── mail.php
│   ├── queue.php
│   ├── sanctum.php
│   └── session.php
├── routes/
│   ├── api.php                  # /api/v1 routes; includes domain-api.php
│   ├── domain-api.php           # domain API routes under auth + tenant middleware
│   └── console.php
├── public/index.php
├── composer.json
├── composer.lock
└── phpunit.xml
```

Route registration is deliberately explicit: `bootstrap/app.php` loads `routes/api.php`; `api.php` includes `routes/domain-api.php` at its end. New route files must be registered deliberately and tested with `php artisan route:list`. Do not create a second business API or duplicate routes in a different stack.

### 2.3 Database ownership and migrations

`backend/database/migrations/` contains the ordered PostgreSQL schema history. The inspected delivery tree has the initial user migration and the 27 numbered enterprise/domain migrations through:

`2026_11_26_000027_create_tenant_domain_role_assignments.php` and WP-03 lifecycle/ownership guards `2026_11_26_000028_revoke_domain_roles_on_membership_change.php`, `2026_11_26_000029_enforce_non_overlapping_domain_role_periods.php`, `2026_11_26_000030_add_locked_tenant_membership_reader.php`, `2026_11_26_000031_add_tenant_owner_succession_and_exit.php` and candidate `2026_11_26_000032_add_platform_entitlements_and_tenant_lifecycle.php`.

Migration ownership by sequence:

| Migration range | Responsibility |
|---|---|
| `0001_01_01_000000` | Global user identity |
| `2026_11_22_000001–000003` | Tenant/entity/site/location foundation, access token and licensing evidence |
| `2026_11_22_000004–000008` | Initiative/market insight, brand/range planning and evidence policies |
| `2026_11_30_000044` | Conditional initiative approval condition records, evidence events, forced RLS, narrow runtime grants and immutable event history |
| `2026_11_22_000009–000012` | Samples/fit, scoped access, member scope verification, assortment terms, BOM/tech-pack controlled releases |
| `2026_11_24_000013–000014` | Secure membership lifecycle and tenant invitations |
| `2026_11_26_000015–000021` | Sourcing/material traceability, routes/MES, quality/CAPA, distribution, IE/workforce, finance/payroll draft controls, documents/integrations/agents |
| `2026_11_26_000022–000026` | Receipt genealogy/immutability, finished-goods reservation, finance/agent uniqueness and customer-credit controls |
| `2026_11_26_000027–000031` | Tenant domain-role assignment foundation, automatic role revocation, database-enforced effective periods, locked membership lookup, single active owner invariant, ownership succession and safe voluntary tenant exit |

**Migration rules:** every tenant-owned table must have tenant-leading keys/FKs, forced PostgreSQL RLS and minimum explicit runtime grants. Use `erp_migrator` for migrations and `app_runtime NOBYPASSRLS` for application requests. Append-only ledgers and audit events must not receive broad runtime UPDATE/DELETE privileges. Do not rename/reorder migrations already recorded in any environment without an explicit migration-history compatibility plan.

### 2.4 Tests and local runtime

```text
backend/
├── tests/
│   ├── TestCase.php
│   ├── Feature/
│   │   ├── BrandRangeWorkflowTest.php
│   │   ├── DemandOtbPricingWorkflowTest.php
│   │   ├── DomainRlsSecurityTest.php
│   │   ├── HealthTest.php
│   │   ├── InitiativeWorkflowTest.php
│   │   │   ├── InitiativeConditionalApprovalTest.php # conditional approval, evidence, independent review, RLS and idempotent completion
│   │   ├── PersonalAccessTokenTest.php
│   │   ├── TenantInvitationLifecycleTest.php
│   │   ├── TenantIsolationTest.php
│   │   ├── TenantMembershipLifecycleTest.php
│   │   └── TenantProvisioningServiceTest.php
│   └── Unit/
│       └── DecimalQuantityTest.php
├── storage/                     # runtime writable paths; only .gitignore markers tracked
└── .env.example                 # documented environment variables; never real credentials
```

Run backend tests from `backend/` using the pinned Composer/PHP toolchain and PostgreSQL 18 test roles. Test fixtures must use the dedicated test-admin connection; the HTTP application must run as the restricted runtime role. Do not treat SQLite tests as equivalent to PostgreSQL RLS acceptance.

## 3. Frontend — Angular application

### 3.1 Application source

```text
frontend/src/app/
├── app.component.ts
├── app.component.html
├── app.component.css
├── app.routes.ts                # route registry / lazy feature entry points
├── core/
│   ├── api/
│   │   ├── api-health.service.ts
│   │   ├── connection-state.ts
│   │   └── connection-state.spec.ts
│   └── auth/
│       ├── auth-session.service.ts
│       └── auth.interceptor.ts
├── features/
│   ├── auth/
│   │   ├── login.component.ts
│   │   ├── login.component.html
│   │   ├── login.component.css
│   │   ├── tenant-picker.component.ts
│   │   ├── tenant-picker.component.html
│   │   └── tenant-picker.component.css
│   ├── enterprise/
│   │   ├── business-site.service.ts
│   │   ├── business-sites.component.ts
│   │   ├── business-sites.component.html
│   │   ├── business-sites.component.css
│   │   ├── legal-entity.service.ts
│   │   ├── legal-entities.component.ts
│   │   ├── legal-entities.component.html
│   │   ├── legal-entities.component.css
│   │   ├── tenant-member.service.ts
│   │   ├── tenant-members.component.ts
│   │   ├── tenant-members.component.html
│   │   └── tenant-members.component.css
│   ├── merchandising/
│   │   ├── evidence-policy.service.ts
│   │   ├── evidence-policy-workbench.component.ts
│   │   ├── evidence-policy-workbench.component.html
│   │   ├── evidence-policy-workbench.component.css
│   │   ├── evidence-policy-workbench.component.spec.ts
│   │   ├── initiatives.component.ts
│   │   ├── initiatives.component.html
│   │   ├── initiatives.component.css
│   │   ├── market-insights.component.ts
│   │   ├── market-insights.component.html
│   │   ├── market-insights.component.css
│   │   ├── merchandising-dashboard.component.ts
│   │   ├── merchandising-dashboard.component.html
│   │   ├── merchandising-dashboard.component.css
│   │   ├── merchandising-dashboard.component.spec.ts
│   │   ├── merchandising.service.ts
│   │   ├── merchandising.service.spec.ts
│   │   ├── planning-workbench.component.ts
│   │   ├── planning-workbench.component.html
│   │   ├── planning-workbench.component.css
│   │   ├── planning-workbench.service.ts
│   │   ├── planning-workbench.service.spec.ts
│   │   ├── range-planning.component.ts
│   │   ├── range-planning.component.html
│   │   ├── range-planning.component.css
│   │   ├── range-planning.service.ts
│   │   └── range-planning.service.spec.ts
│   ├── product-development/
│       ├── product-development.component.ts
│       ├── product-development.component.html
│       ├── product-development.component.css
│       ├── product-development.service.ts
│       ├── product-development.service.spec.ts
│       ├── technical-product-development.component.ts
│       ├── technical-product-development.component.html
│       ├── technical-product-development.component.css
│       ├── sample-fit.component.ts
│       ├── sample-fit.component.html
│       ├── sample-fit.component.css
│   └── localization/
│       ├── regulatory-workbench.component.ts
│       ├── regulatory-workbench.component.html
│       ├── regulatory-workbench.component.css
│       ├── regulatory-workbench.component.spec.ts
│       ├── regulatory-workbench.service.ts
│       └── regulatory-workbench.service.spec.ts
└── pages/
    └── overview/
        ├── overview.component.ts
        ├── overview.component.html
        └── overview.component.css
```

### 3.2 Frontend entry/configuration files

```text
frontend/
├── angular.json                 # Angular CLI build/test targets
├── package.json                 # direct dependency and script contract
├── package-lock.json            # reproducible npm dependency graph
├── proxy.conf.json              # local development API proxy
├── tsconfig.json
├── tsconfig.app.json
├── tsconfig.spec.json
└── src/
    ├── main.ts                  # application bootstrap
    ├── index.html               # document shell
    └── styles.css               # global design tokens/reset/shell styles
```

**Frontend responsibility rules**

| Location | Owns |
|---|---|
| `core/auth/` | token/session state and HTTP authorization header behavior |
| `core/api/` | API health/connection state; do not duplicate domain data ownership |
| `features/{domain}/*.service.ts` | typed HTTP API access for that feature |
| `features/{domain}/*.component.ts` | view state, user interactions and feature orchestration |
| `*.component.html` | semantic template only; keep business rules out of templates |
| `*.component.css` | component-scoped presentation |
| `app.routes.ts` | route table; new feature pages must be registered here |
| `pages/overview/` | role-aware landing/overview experience, not a second data store |

Backend and frontend domain boundaries must match. A new Laravel controller/service is not a complete user workflow until its authorized Angular service, route, task UI, positive/negative UI tests and documented operating path are delivered.

## 4. WP-03 code locations — current identity and tenant foundation

| Concern | Backend source | Frontend source | Schema / evidence |
|---|---|---|---|
| Global authentication/tokens | `backend/app/Http/Controllers/Auth/TokenController.php`; `backend/app/Http/Middleware/EnsureTokenAbility.php` | `features/auth/login.component.*`; `core/auth/auth-session.service.ts`; `auth.interceptor.ts` | User and personal-access-token migrations; `PersonalAccessTokenTest.php` |
| Tenant listing/selection | `Enterprise/TenantController.php`; `ResolveTenantContext.php`; `TenantContext.php` | `features/auth/tenant-picker.component.*` | Tenant/membership RLS; `TenantIsolationTest.php` |
| Tenant provisioning | `Console/Commands/ProvisionTenantOwner.php`; `TenantProvisioningService.php` | Operator-driven bootstrap; no public owner-signup screen | Enterprise migration; `TenantProvisioningServiceTest.php` |
| Tenant members/roles | `Enterprise/TenantMembershipController.php`; `TenantMembershipService.php`; `TenantMembership.php` | `features/enterprise/tenant-member.service.ts`; `tenant-members.component.*` | Membership lifecycle migration; `TenantMembershipLifecycleTest.php` |
| Invitations | `Enterprise/TenantInvitationController.php`; `TenantInvitationService.php`; `Notifications/TenantInvitationNotification.php` | Invitation registration is API-backed; dedicated admin invitation UI remains open | Invitation migration; `TenantInvitationLifecycleTest.php`, `TenantMembershipLifecycleTest.php` (membership-to-domain-role revocation, role promotion and effective-period overlap cases) |
| Legal entities/sites/locations | `Enterprise/LegalEntityController.php`; `BusinessSiteController.php`; `InventoryLocationController.php` | `legal-entity.service.ts`, `legal-entities.component.*`, `business-site.service.ts`, `business-sites.component.*` | Enterprise foundation migration and related tests |
| Scoped access/domain roles | `Enterprise/AccessScopeController.php`; `TenantDomainRoleAssignmentController.php`; `ScopedAccessService.php`; `Authorization/DomainCapabilityAuthorizer.php`; `TenantDomainRoleAssignmentService.php` | Tenant-level role register API: `GET/POST /api/v1/enterprise/domain-role-assignments`, plus approve/revoke actions; admin UI remains open | Migrations 000010 and 000027–000030; domain-role periods prevent overlapping active/pending grants; membership locks are executed by a narrowly granted SECURITY DEFINER function so app_runtime does not need direct UPDATE privilege on tenant_memberships. membership revocation or promotion to tenant ADMIN automatically ends active/pending domain roles and writes audit evidence. Complete entity/site/department/warehouse/channel enforcement remains open |
| Owner succession and voluntary leave | `Enterprise/TenantOwnershipController.php`; `TenantOwnershipService.php`; `public.transfer_tenant_ownership(uuid,text)`; `public.leave_tenant(text)` | `POST /api/v1/enterprise/ownership/transfer`; `POST /api/v1/enterprise/membership/leave` | Migration 000031 enforces one active OWNER per tenant, serialized handover, deferred owner-count guard, reasoned audit, and blocks an OWNER from leaving before transfer |
| Platform administration and entitlement foundation | `Enterprise/PlatformAdministrationController.php`; `Enterprise/TenantEntitlementController.php`; `PlatformAdministrationService.php`; `ResolveAuthenticatedIdentityContext.php` | Platform admin UI is not yet implemented; APIs expose platform tenant listing, lifecycle and entitlement actions; tenant entitlement is read-only | Migration 000032 adds `platform_operator_grants`, `platform_tenant_entitlements`, `platform_audit_events`, forced RLS, fixed-search-path SECURITY DEFINER functions and restricted `app_runtime` grants; `PlatformAdministrationTest.php`; routes under `/api/v1/platform` use global identity context, not tenant membership. Follow-on candidate logs authorized global register reads as `PLATFORM_TENANT_REGISTER_VIEWED` |
| Identity request context | `ResolveAuthenticatedIdentityContext.php`; `TenantContextResolver.php` | Auth session/interceptor | Context is request/transaction-local; verify reuse/concurrency and revocation paths |

**WP-03 is not complete.** Tenant provisioning, membership/invitation services, domain-role lifecycle, owner succession/leave and the single-active-owner database invariant are implemented foundations. PR #9 integrated platform lifecycle and entitlement migration 000032 at delivery commit `bd41c83e141835db3c0f03ac8d711096728a07b4`; exact-head CI passed on source `f0688d04c9d9f28722a783086c7efd15500798a2` with **93 backend tests / 1,079 assertions**, **27 Angular tests / 7 files**, Postgres 18 migrations/forced RLS, and combined WP candidate assembly. `PlatformAdministrationTest.php` contains seven focused feature tests. The current continuation adds append-only `PLATFORM_TENANT_REGISTER_VIEWED` events for authorized PLATFORM_ADMIN and PLATFORM_SUPPORT register reads, with test assertions. PR #11 exact-head ERP/WP CI passed (93 backend tests / 1,081 assertions; 27 Angular tests; artifact ID `15155567006`). No platform operator is seeded, no commercial plan is activated, and no dedicated platform Angular administration UI is complete. Remaining acceptance includes export/retention/legal hold/controlled recovery; two-person operator-grant lifecycle; module-level feature-gate enforcement; effective-dated roles tied to actual organization/site/department/warehouse/channel data; downstream target-record scope checks; MFA/OIDC/SSO and session recovery/rotation; complete invitation/operator UIs; and installer/recovery/rollback/deployment handover.

## 5. Continuous change and clean repository rules

1. Work on one dedicated `work/wpNN-...` branch created from the current `delivery/autonomous-wp-01-16` head.
2. Push commits only to that work branch during implementation. Do not make working edits directly on `main` or the delivery branch.
3. Keep the delivery branch as the verified integration/release-candidate line. Open a PR from the work branch to delivery after scope, tests and exact-SHA CI are ready; the standing owner authorization removes routine acceptance waits, not technical gates.
4. Keep `main` reserved for final WP-16 production-release promotion.
5. Keep dependency lockfiles, migration history, source-package checksums and required runtime directory markers. Do not commit `.env`, credentials, tokens, `vendor/`, `node_modules/`, Angular `dist/`, coverage, local DB files, temporary archives or editor caches.
6. Remove a workflow/script only when it has no required trigger, no active consumer and no accepted evidence responsibility. Preserve forensic/audit evidence branches and source provenance until their disposition is recorded.
7. Every new endpoint requires an authorization policy, tenant/RLS tests, a documented API route, a caller/UI or an explicit reason it is system-only, and an entry in the task/traceability register.
8. When code moves folders or responsibilities change, update this map in the same PR.

## 6. Inspected repository hygiene

- `.gitignore` already excludes secrets, `.env`, Composer `vendor/`, npm `node_modules/`, Angular `dist/`, coverage, Python caches, local Docker state and IDE files. Keep it.
- Laravel `bootstrap/cache` and `storage` contain only tracked `.gitignore` markers; these are required writable runtime directory placeholders, not disposable build outputs.
- `composer.lock` and `package-lock.json` are required reproducibility inputs.
- `work-packages/wp-01-requirements-traceability/source/WP01_R3_SOURCE_2026-11-26.tar.xz.b64.part-00..17` are required source-package payload segments. They are not temporary build output; the WP-01 workflow reconstructs and verifies their archive checksum.
- The temporary `.github/workflows/workspace-snapshot.yml` was removed on this working branch because it only ran when that workflow file itself changed and added no recurring verification or delivery gate.
- Historical source-intake/audit branches are not app folders. Preserve them until the source audit's evidence disposition is explicitly closed; do not merge them into the runtime tree wholesale.
- No unneeded compiled application bundle or binary installer was found in the inspected delivery tree.

**Maintenance rule:** this document must be kept synchronized with the real tree. The directory listing above reflects the inspected baseline; later WP-specific additions must be appended in the same branch/PR that adds the code.


## WP-03 platform administration and entitlement extension

| Concern | Exact source file | Route / database contract | Security and status |
|---|---|---|---|
| Platform tenant register/lifecycle | `backend/app/Http/Controllers/Enterprise/PlatformAdministrationController.php`; `backend/app/Services/PlatformAdministrationService.php` | `GET /api/v1/platform/tenants`; `PATCH /api/v1/platform/tenants/{tenantId}/lifecycle` | Runs with authenticated global identity context, not tenant OWNER/ADMIN authority. Database function requires a valid PLATFORM_ADMIN or PLATFORM_SUPPORT grant (read-only for support). |
| Platform entitlements | `PlatformAdministrationController.php`; `PlatformAdministrationService.php`; `TenantEntitlementController.php` | `PUT /api/v1/platform/tenants/{tenantId}/entitlements`; `GET /api/v1/tenant/entitlements` | Platform change requires PLATFORM_ADMIN; tenant user can read only the current tenant's entitlement through tenant-context RLS/function. |
| Platform bootstrap / role source | `docs/security/platform-administration-bootstrap.md` | `platform_operator_grants` | No application INSERT/UPDATE/DELETE privilege; no operator is seeded. Initial operator grants require controlled DBA provisioning, distinct grantor/approver identities and a documented approval. |
| Platform schema and lifecycle functions | `backend/database/migrations/2026_11_26_000032_add_platform_entitlements_and_tenant_lifecycle.php` | `platform_operator_grants`, `platform_tenant_entitlements`, `platform_audit_events`; `platform_list_tenants()`, `platform_change_tenant_status()`, `platform_set_tenant_entitlements()`, `platform_get_current_entitlement()` | Fixed-search-path SECURITY DEFINER functions; platform audit is append-only; app_runtime has read-only RLS-scoped entitlement and self-grant reads, and no direct writes to platform tables. Follow-on `platform_list_tenants()` read audit appends `PLATFORM_TENANT_REGISTER_VIEWED` with actor and aggregate count only. |
| Platform acceptance tests | `backend/tests/Feature/PlatformAdministrationTest.php` | Seven feature tests: default entitlement, platform/tenant role separation, support read-only, entitlement change/read, lifecycle suspend/reactivate/close/terminal behavior, runtime privileges and forced RLS. | Seven tests passed on PR #9 source SHA `f0688d04c9d9f28722a783086c7efd15500798a2` (ERP CI #45899259026). Register-read audit assertions passed on PR #11 exact-head SHA `92d99588f10a281ef41ae87e27deeb1b6a31ff70` (ERP CI #45900565705 and combined WP #45900565706). |


### Platform administration and entitlements (WP-03 candidate)

- `backend/app/Http/Controllers/Enterprise/PlatformAdministrationController.php`: global platform tenant list, lifecycle change, entitlement update.
- `backend/app/Http/Controllers/Enterprise/TenantEntitlementController.php`: read-only current tenant entitlement summary.
- `backend/app/Services/PlatformAdministrationService.php`: calls narrowly granted platform functions and maps database authorization/validation errors.
- `backend/database/migrations/2026_11_26_000032_add_platform_entitlements_and_tenant_lifecycle.php`: global operator grants, tenant entitlements, platform audit, default entitlement trigger, forced RLS, platform role functions and lifecycle state machine.
- `backend/tests/Feature/PlatformAdministrationTest.php`: platform-admin/support separation, entitlement read/write, tenant lifecycle and runtime privilege assertions.
- `docs/security/platform-administration-bootstrap.md`: controlled two-person operator-grant provisioning and lifecycle/entitlement security boundary.
- Route registration: `backend/routes/domain-api.php`; `/api/v1/platform/*` uses global identity context, while `/api/v1/tenant/entitlements` uses tenant context.
- Integrated status: platform lifecycle/entitlement API and migration 000032 are exact-head CI verified and merged in PR #9. The current continuation branch adds immutable auditing for authorized platform tenant-register reads; its exact-head CI is pending. Controlled platform operator appointment, full feature-gate enforcement, retention/legal hold/export/recovery and platform Angular UI remain open.


---

## 2026-11-28 source-intake and work-package map update

**Reconciliation branch:** `work/source-intake-and-wp-mapping-2026-11-28`  
**Canonical baseline:** `delivery/autonomous-wp-01-16` at `dbdf112272f7f1e0d1ccf933e45061a79cc5e59b`  
**Intake/map commit:** `8a48b08f9f0dffc4d375ef94d322be12d243a13c`

The source-intake folder previously collected on the `feature/agent-native-erp-foundation-2026-11-25` branch has been preserved under `source-intake/stockland-garment-erp-local-v0.3.0/` on the reconciliation branch (124 exact Git blobs). The original canonical app code was not replaced.

The current WP index and detailed source ownership maps are at `work-packages/README.md` and `work-packages/wp-00-*/SOURCE_MAP.md` through `work-packages/wp-16-*/SOURCE_MAP.md`. They distinguish canonical code already in `backend/` and `frontend/`, source-intake/reference artifacts, unmerged candidate branches, and remaining implementation/verification. These maps are evidence indexes, not a parallel runtime source tree.

See `docs/architecture/source-to-application-path-index-2026-11-28.md` for current domain-to-code ownership and `docs/audit/source-intake-to-wp-disposition-register-2026-11-28.md` for source provenance, runtime compatibility, candidate PR status, migration collisions and database/Memory boundaries.

**Architecture guard:** the collected v0.3.0 application is a Node.js/SQLite reference runtime. The approved canonical SaaS remains Angular 22 + Laravel 13/PHP 8.5 + PostgreSQL 18 + Redis 8.2. Port verified Stockland business behavior into canonical bounded contexts; do not replace the runtime or copy the SQLite schema wholesale. The six-file X POS sample remains a limited, MIT-licensed reference, not a completed POS module.


## WP-01 CAP-004 — machine-generated PostgreSQL schema catalogue (29 November 2026)

| Concern | Exact source | Runtime/verification contract |
|---|---|---|
| Schema metadata export | **backend/app/Console/Commands/ExportPostgresSchemaCatalog.php** | CLI command **php artisan erp:database-catalog --schema=public --format=json [--output=<new-file>]**; reads PostgreSQL system catalogs only and emits no business rows. File output uses exclusive creation and removes incomplete output. |
| Schema/column inventory | Same command | Records table/partitioned-table identity, owner, comment, ordered column types/nullability/defaults/identity/generated state and descriptions. |
| Relational integrity | Same command | Records PK/FK/unique/check/exclusion constraints, validation/deferral state, ordered composite-FK column pairs and update/delete actions, and index definitions. |
| Tenant security metadata | Same command | Records RLS enabled/forced flags, policy roles/commands/USING/WITH CHECK expressions and privileges visible to the catalog reader. |
| Regression coverage | **backend/tests/Feature/DatabaseSchemaCatalogCommandTest.php** | PostgreSQL integration tests prove output shape, tenant/RLS metadata, material FK relationships and rejection of unsafe schema identifiers / unsupported formats. |
| CI evidence | **.github/workflows/ci.yml**; **.github/workflows/wp01-16-completion-verification.yml** | Exports after the PostgreSQL 18 migration step and publishes a commit-bound schema-catalog artifact for 90 days. |
| Interpretation | **docs/database/postgresql-schema-catalog.md** | Observed current schema only; table presence does not prove business workflow acceptance or requirement implementation. Future schema is not invented. |

The exporter is not exposed over HTTP. Its schema parameter is validated and bound as data. In CI it runs against the isolated migrated database using the controlled migration-role connection; normal ERP runtime remains on app_runtime. The generated artifact contains schema metadata rather than application records or credentials.


| Security exception register | **docs/security/postgresql-rls-exception-register.md** | Classifies each observed non-forced-RLS table and specifies remaining WP-03 identity-boundary checks. |
| RLS drift regression | `ExportPostgresSchemaCatalog.php` and `DatabaseSchemaCatalogCommandTest.php` | JSON summary emits names/counts for tables without RLS and without forced RLS; the exact current four-table list is asserted on PostgreSQL 18. |


## Current WP-03 consolidation map — 29 November 2026

**Candidate branch:** `work/wp03-enterprise-org-migration-train-2026-11-29`  
**Base:** `delivery/autonomous-wp-01-16` at `55deb5c00639aab42607decada2fd5dae2647c11`.

| Layer | Current candidate path | Purpose |
|---|---|---|
| Tenant organization API | `backend/app/Http/Controllers/Enterprise/EnterpriseOrganizationController.php` | Organization unit, job-position, manager assignment and reporting endpoints. |
| Organization graph service | `backend/app/Services/Enterprise/EnterpriseOrganizationService.php` | Tenant checks, advisory-lock graph mutation, effective dating, parent/reporting cycle controls and audit/outbox. |
| Org schema | `backend/database/migrations/2026_11_29_000033_create_organization_structure_masters.php` | Four RLS-protected tenant masters with tenant-leading keys and constrained references. |
| Platform operator grant API | `PlatformOperatorGrantController.php`; `PlatformAdministrationController.php` | Request, independent approve, revoke, platform context, lifecycle/entitlements. |
| Platform services | `PlatformAdministrationService.php`; `ScopedAccessService.php` | Calls fixed-search-path functions through dedicated control connection. |
| Privilege migration train | `2026_11_29_000034`, `000035`, `000036` | Operator grant, scope mutation and isolated app_control execution. |
| DB bootstrap | `docker/postgres/init/010-create-roles.sql` | Actually creates app_control with no elevated role/RLS flags; schema USAGE only. |
| Config | `backend/config/database.php`; `backend/.env.example`; `backend/phpunit.xml` | Separate pgsql_control credential and host-neutral deployment template; test-only loopback values remain confined to PHPUnit/CI. |
| APIs | `backend/routes/domain-api.php` | Eight organization and four scoped-access routes under authenticated tenant context; separate platform routes under identity context. |
| Angular organization | `frontend/src/app/features/enterprise/organization-structure.*`; `enterprise-organization.service.ts` | Create/list workbench for units, positions, manager assignment and reporting relations. |
| Angular platform | `frontend/src/app/features/platform/platform-{operators,tenants}.*` | Platform register, entitlement and operator-grant workbench. |
| Regression tests | `EnterpriseOrganizationStructureTest.php`, `ScopedAccessMutationSecurityTest.php`, `PlatformAdministrationTest.php`, frontend service/component specs | Tenant boundary, two-person grant, privilege isolation, search/pagination, large-volume pagination. |

The candidate intentionally retains the pre-existing integrated `2026_11_26_000032` migration unchanged. Current source presence does not prove operational acceptance; the final consolidated branch's exact-SHA checks govern.

## 30 November 2026 — WP-01 CAP-004 evidence and validator locations

- Candidate requirement register: docs/requirements/wp01-r3-cap004-candidate-register-2026-11-30.csv (128 R3 requirement IDs and acceptance IDs; all canonical source implementation statuses remain not_started; acceptance is explicitly NOT_VERIFIED).
- Candidate evidence assessment: docs/audit/wp01-cap004-r3-runtime-evidence-assessment-2026-11-30.md.
- Validator: scripts/verify-wp01-r3-cap004-register.mjs (compares candidate IDs, work packages, bounded contexts, AT identifiers and source implementation status with the reassembled immutable WP-01 R3 package).
- Test: tests/wp01-r3-cap004-register.test.mjs; also invoked from tests/wp01-r3-gar-semantic-review.test.mjs so the existing WP-01 source verification step executes it.
- The register currently identifies 123 groups with candidate paths and 5 MNT records without a dedicated runtime source path. It does not claim method-level trace, API/UI acceptance or test acceptance. No application-runtime directory was changed by this evidence-index addition.


## 30 November 2026 — migration integrity and promotion guard

| Control | Canonical source path | Responsibility |
|---|---|---|
| Migration static checker | `scripts/check-migrations.py` | Validates Laravel migration filename shape/calendar dates, unique sequence numbers and unique migration slugs; applies the immutable historical exception baseline; scans SQL heredoc/nowdoc bodies for malformed PostgreSQL dollar quoting. |
| Historical exceptions | `scripts/migration-sequence-baseline.json` | Records the exact two already-existing sequence 000009 files. The checker requires this exact set on a complete migration history and fails on deletion or addition. |
| Checker regression tests | `scripts/tests/test_check_migrations.py` | Exercises filename/sequence/date validation, historical baseline integrity, quoted SQL, comments/literals and malformed delimiters. |
| GitHub gate | `.github/workflows/migration-static-checks.yml` | Runs on push and PR events for `main` and `delivery/autonomous-wp-01-16`; PR validation scans the merge-preview tree. |
| Database execution gate | `.github/workflows/ci.yml`; `scripts/verify-postgresql-upgrade.sh` | Continues to own actual PostgreSQL 18 migration execution, restricted migration-role checks, schema export, forced-RLS checks and backend integration tests. Static validation is an additional early gate, not a replacement. |

The migration guard was introduced on `work/wp16-cap030-migration-static-guard-2026-11-30`, based on delivery `1c3f55a3d565d91d3e8692ca32e6f8036a6259d8`. The observed delivery tree had 45 PHP migration files, including the exact historical 000009 pair and migration 000043. The current main tree separately contains a malformed 000038 migration that is absent from delivery; PR #1's merge preview must detect this conflict before final promotion. The static guard does not authorize renaming or rewriting already-integrated migration files.

## 30 November 2026 — current branch and gate reconciliation

- Canonical delivery is `1c3f55a3d565d91d3e8692ca32e6f8036a6259d8`; the latest exact ERP CI on that base passed as run #46335924693.
- PR #43 introduces the static migration guard on `work/wp16-cap030-migration-static-guard-2026-11-30`. Its exact tested head `0611af9fa205cc62e3703f55e68233433efec848` passed migration static run #46336923904, ERP CI #46336923888 and combined WP verification #46336923913.
- The static gate is additive to PostgreSQL 18 execution, restricted-role, forced-RLS, schema-export and backend test gates; it does not replace them.
- PR #1 remains dirty because the `QualityInspectionReviewStateTest.php` path differs across the branches and main adds a separate malformed 000038 migration. The migration's applied state in any target database is unverified; investigate before branch-history reconciliation.
- CAP-004 PR #40 is merged at `044f788bb02445845038a2ee654fc1d0db29acd8`. Its 128-row candidate register is NOT_VERIFIED discovery evidence. The next implementation wave starts in WP-02, then follows the fixed WP sequence.


## WP-02 — statutory source governance candidate (CAP-036, 1 December 2026)

| Concern | Canonical candidate path | Responsibility / evidence boundary |
|---|---|---|
| Regulatory schema and guards | `backend/database/migrations/2026_12_01_000045_create_regulatory_source_governance.php` | Fourteen tenant-scoped authority, instrument/version, verification, clause, applicability, proposal/impact/review/activation, obligation and transaction-snapshot tables; composite tenant FKs, forced RLS, scoped runtime grants and immutable/transition triggers. Migration 000044 remains the previously merged WP-04 conditional-approval migration. |
| Regulatory domain service | `backend/app/Services/Localization/RegulatorySourceGovernanceService.php` | Registers authorities/instruments/versions; verifies stored source checksum/official-domain metadata; records clauses/relationships/applicability; manages proposals, review, approval, activation and obligations. |
| Regulatory API | `backend/app/Http/Controllers/Localization/RegulatorySourceGovernanceController.php`; `backend/routes/domain-api.php` | Validated commands and tenant-scoped read endpoints guarded by dedicated regulatory abilities. |
| Role/capability controls | `backend/app/Services/Authorization/DomainCapabilityAuthorizer.php`; `backend/app/Providers/AppServiceProvider.php`; `backend/app/Http/Controllers/Enterprise/TenantDomainRoleAssignmentController.php` | Compliance role/capability allowlist and action-specific authority checks. |
| Payroll rule consumer | `backend/app/Services/Finance/FinanceControlService.php` | Uses only source-verified, applicable, approved/activated rule versions; binds activation/source/applicability provenance to a payroll draft line and stores an immutable transaction rule snapshot. |
| Verification | `backend/tests/Feature/RegulatorySourceGovernanceWorkflowTest.php`; `DomainRlsSecurityTest.php`; `PayrollRunLineIntegrityTest.php` | PostgreSQL source-verification ordering, eight-actor separation, tenant RLS/grants, and same-entity/period payroll provenance checks. |
| Upgrade / inventory | `scripts/verify-postgresql-upgrade.sh`; `scripts/verify-postgresql-table-inventory.php`; `docs/database/wp01-wp16-database-table-inventory-2026-12-01.csv` | Rehearses 13 migrations from canonical 000032 through 000045 and verifies 154 expected tenant-aware tables; rollback/reapply of 000045 is included. Observed catalog values await exact-head CI. |

This is a WP-02 engineering candidate, not accepted legal content. No statutory instrument is inserted or activated; qualified local review and the complete WP-02 task handovers remain outstanding.


**CAP-036 exact-head verification (PR #59, `b12ba51a522df26a08b09ab452b8b2ed685d416b`):** ERP CI #46527545939, combined WP verification #46527546081 and migration static integrity #46527545895 PASS. Backend suite 176/2,146; PostgreSQL 18 upgrade 000032→000045 (13 migrations) and 000045 rollback/reapply PASS; observed schema inventory 154/2,252/3,083/594/553 with 150 forced-RLS tables. Combined artifact 15430163394; schema catalog artifact 15430925914. This remains a partial implementation candidate; no legal instrument is activated and no WP-02 task is marked accepted.


## WP-02 Ethiopia locale and calendar runtime — PROD-WP02-004

| Concern | Canonical source | Contract / implementation |
|---|---|---|
| Ethiopian calendar conversion | `frontend/src/app/core/localization/ethiopian-calendar.ts` | Strict Gregorian/Ethiopian ISO date conversion, 12 × 30-day months, Pagume and six-day leap Pagume. Canonical API form remains Gregorian `YYYY-MM-DD`. |
| Tenant localization profile | `frontend/src/app/core/localization/ethiopia-locale.service.ts` | Reads the authenticated active tenant's locale and IANA time zone; defaults Ethiopia profile to `en-ET`, `Africa/Addis_Ababa` and ETB. |
| Local date input | `frontend/src/app/core/date-input.ts`; `ethiopian-date-input.component.*` | Tenant form control accepts Gregorian or Ethiopian calendar entry and emits canonical Gregorian `YYYY-MM-DD`; validates required/optional values without shifting date-only values by a browser time zone. |
| Date-time boundaries | `EthiopiaLocaleService.tenantLocalDateTimeToUtc()`; `utcTimestampToTenantLocalDateTime()` | Tenant wall-clock input converts to UTC; DST gaps and overlaps are rejected. Persisted timestamps remain UTC. |
| Currency, number and local format presentation | `EthiopiaLocaleService` | ETB default; other ISO currency codes; English/Amharic month/address labels; Unicode-safe address formatting; configurable document-number rendering without client-side sequence allocation. |
| WP-02 integration | `frontend/src/app/features/localization/regulatory-workbench.component.*`; `frontend/src/app/features/enterprise/organization-structure.component.*` | The regulatory source workbench uses Ethiopian date-only controls plus tenant-zone source-observation timestamps; organization unit/position/manager/reporting effective windows use the same required/optional date CVA. |
| Regression coverage | `frontend/src/app/core/localization/*.spec.ts`; `frontend/src/app/core/date-input.spec.ts`; regulatory workbench component spec | Calendar round-trip/new-year/Pagume tests, Gregorian/Ethiopian CVA required/null validation, tenant-local datetime UTC round-trip and DST gap/overlap tests, locale/time-zone/currency/numbering tests and active-tenant workbench display tests. |
| Tenant-aware display pipes | `frontend/src/app/core/localization/tenant-format.pipes.ts`; `tenant-format.pipes.spec.ts` | Tenant calendar/date, IANA-zone timestamp, locale-aware number and ISO-currency formatting; used by tenant membership, manufacturing, merchandising, product development, sample-fit and overview workbenches. Platform-wide operator/tenant administration date views remain intentionally UTC. |
| Tenant-local datetime input | `frontend/src/app/core/localization/tenant-datetime-input.component.*`; `tenant-datetime-input.component.spec.ts` | Converts tenant-local `datetime-local` wall time using the active IANA zone into an explicit UTC ISO instant; round-trips UTC display and rejects nonexistent/ambiguous DST wall times. |

This map records canonical source ownership, not complete WP-02 acceptance. Module-wide adoption and complete country-pack/domain coverage remain assigned to the existing PROD-WP tasks.


## WP-02 legal source byte capture — PROD-WP02-001 / PROD-WP02-002

| Concern | Canonical source | Boundary |
|---|---|---|
| Registry-protected source upload | `backend/app/Http/Controllers/Localization/RegulatorySourceGovernanceController.php`; `backend/routes/domain-api.php` | `POST /api/v1/regulatory/source-documents/upload`, `regulatory.register-instrument`, rate-limited, max 100 MiB. |
| Private object and hash | `backend/app/Services/Integration/DocumentIntegrationService.php` | Existing configured private document disk, tenant-namespaced random object key, MIME-derived object suffix, SHA-256 computed from bytes, metadata transaction and compensation on failure. |
| Registry upload UI/API | `frontend/src/app/features/localization/regulatory-workbench.service.ts`; `regulatory-workbench.component.*` | Multipart upload, return server-created document UUID and SHA-256 to read-only instrument/version fields. No object path or public URL. |
| Source provenance control | `RegulatorySourceGovernanceService`; `RegulatorySourceGovernanceWorkflowTest.php` | Byte upload is distinct from official-source verification, clause capture, applicability, independent professional review, compliance approval and activation. |

The source-capture increment maps to existing PROD-WP02-001/-002 and CAP-006/CAP-007. It does not create a new task/CAP record, activate statutory values, or complete the full WP-02 package.


## WP-02 Ethiopia source catalogue and tenant import layer — existing CAP-006 / CAP-007

| Layer | Code path | Responsibility / boundary |
|---|---|---|
| Source resource | `backend/resources/regulatory/ethiopia-authority-catalogue.v1.json` | Versioned 1.0.0, 11 named authority records, 14 sector mappings, pinned to the two approved Ethiopia localization source files. Discovery-only; no statutory instruments or executable rule values. |
| Read/import API | `backend/routes/domain-api.php`; `backend/app/Http/Controllers/Localization/RegulatorySourceGovernanceController.php` | Tenant API endpoints `GET /api/v1/regulatory/authority-catalogue` (`regulatory.view-registry`) and `POST /api/v1/regulatory/authority-catalogue/import` (`regulatory.manage-authorities`, rate-limited). |
| Catalogue/import service | `backend/app/Services/Localization/RegulatorySourceGovernanceService.php` | Validates catalogue version and selection; loads source resource; derives active-tenant import state; serializes tenant/catalogue/code imports; uses existing unique outbox event key for idempotency; rejects conflicting pre-existing authority records. |
| Tenant persistence / evidence | Existing `regulatory_authorities`, `audit_events`, `integration_outbox_events` tables | No new registry table is introduced. Authority records remain tenant-scoped under existing forced RLS; each first catalogue import writes source-pin/hash-bearing audit and outbox evidence, with `rule_seeded=false` and `statutory_activation=false`. |
| Angular client | `frontend/src/app/features/localization/regulatory-workbench.service.ts` | Typed tenant catalogue read and selected import client. |
| Angular UI | `frontend/src/app/features/localization/regulatory-workbench.component.ts`; `.html`; `.css` | Displays catalogue/source pins, official links, sector coverage and unresolved scope; requires explicit checkboxes plus an import reason; ignores delayed responses after tenant change. |
| Source integrity | `scripts/verify-ethiopia-authority-catalogue.mjs`; `.github/workflows/ci.yml` | Computes Git blob SHA-1 from both pinned source files and checks the 11/14 catalogue structure and no-auto-seed/no-activation constraints on CI. |
| Backend regression | `backend/tests/Feature/RegulatorySourceGovernanceWorkflowTest.php`; `backend/tests/Feature/RegulatoryAuthorityCatalogueApiTest.php` | Source pin/scope checks, stale version and unknown-code rejection, one-time selected import, replay receipt, audit/outbox cardinality, tenant HTTP access and domain-role authorization. |
| Upload stream integrity | `backend/app/Services/Integration/DocumentIntegrationService.php`; `backend/tests/Feature/DocumentIntegrationStorageTest.php` | Hashes a newly opened private storage stream without requiring seeking; regression includes a forward-only pipe stream. |
| Frontend regression | `frontend/src/app/features/localization/regulatory-workbench.component.spec.ts` | Delayed upload/instrument-change, tenant-change, catalogue selection/import, and stale tenant-import response behavior. |

Authority discovery does not assert that any named authority's current legal instrument is verified or applicable to a particular tenant. Local/regional establishment authorities and the unnamed personal-data-designated authority remain non-importable until source evidence exists. This implementation increment does not complete PROD-WP02-001/-002/-008 or the full WP-02 package; qualified legal review, source completeness, applicability and activation gates remain separate.



The regulatory role-code CHECK constraint is already extended by the existing WP-02 migration `backend/database/migrations/2026_12_01_000045_create_regulatory_source_governance.php`; the new API regression test verifies the seven regulatory role codes are present. No additional schema migration is introduced by this increment.


The PostgreSQL upgrade/recovery verifier at `scripts/verify-postgresql-upgrade.sh` is part of this layer: it executes the new migration and checks source-date columns and pair constraints through independent rollback and reapply, while proving the original app_runtime table-level SELECT/INSERT privileges and tenant RLS remain unchanged.

## WP-02 — source-date provenance for legal discovery item ET-LEGAL-034 (6 December 2026)

| Layer | Canonical path | Executable responsibility |
|---|---|---|
| Legal source record | `docs/localization/ethiopia-legal-regulatory-register.md` | Captures the Gazette publication/effective date separately from the MoJ index listing date, with the official Gazette PDF and authority-index links. |
| Catalogue | `backend/resources/regulatory/ethiopia-legal-source-catalogue.v1.json` | Version 1.1.0 retains the 33 prior discovery entries and adds ET-LEGAL-034 with publication/listing date and publication-reference metadata. |
| Database | `backend/database/migrations/2026_12_06_000049_add_legal_source_date_provenance.php` | Adds nullable publication/listing date, listing URL and publication-reference columns to the tenant legal-source discovery table; adds pair constraints; the existing app_runtime table-level SELECT/INSERT privileges are retained unchanged under forced tenant RLS. |
| Domain service | `backend/app/Services/Localization/RegulatorySourceGovernanceService.php` | Validates dates and HTTPS listing provenance; writes source-date facts into the tenant discovery record and immutable audit/outbox attributes. |
| Regression | `backend/tests/Feature/RegulatorySourceGovernanceWorkflowTest.php` | Verifies 27 October 2026 Gazette date and 3 December 2026 MoJ listing date survive import and outbox, without creating a legal instrument/rule or activating a statutory workflow. |
| Source verifier | `scripts/verify-ethiopia-legal-source-catalogue.mjs` | Verifies catalogue version/count, source-register blob pin, official URLs/host and ET-LEGAL-034 date provenance; all entries remain discovery-only and non-active. |

