# WP-01 CAP-004 method-level trace — WP-03 enterprise, organization and identity

**Trace date:** 30 November 2026  
**Source baseline:** immutable WP-01 R3 archive SHA-256 `44f69b36d6ed389633d4e305dacfa825fbdffb99d78cc903e3f050761811a6e7`  
**Target requirements:** PLT-001–005, ORG-001–005, IAM-001–005.  
**Disposition:** substantial source and test candidates inspected; all 15 requirement acceptance states remain NOT_VERIFIED.

## 1. PLT — Tenant lifecycle, entitlements, subscription and support

| R3 ID | Candidate implementation and evidence | Missing / not yet verified |
|---|---|---|
| PLT-001 | `TenantProvisioningService::provision` (blob `3d2500818454281d7535e4fa2d383b6c59a3dd50`) creates a customer-neutral tenant and owner. `TenantController::index`, `TenantInvitationController`, `TenantMembershipController` support authenticated tenant selection, invite/accept and membership lifecycle. `TenantProvisioningServiceTest`, `TenantInvitationLifecycleTest`, `TenantMembershipLifecycleTest` exercise key controls. | Public self-service registration/organization verification and complete subscription/plan registration workflow; customer setup wizard and operational handover. |
| PLT-002 | `PlatformAdministrationService` (blob `16b078e31b594f5e8a389a860c0a338028410be8`) exposes `setTenantEntitlements`, `currentEntitlement` and tenant lifecycle changes; platform API exposes entitlement update and tenant status change. `PlatformAdministrationTest` covers limits/entitlements and suspend/reactivate/close. | No complete subscription/billing provider, trial lifecycle, invoices, payment state, usage metering or enforcement of plan limits across every UI/API/job/integration consumer was found. The entitlement primitive is not a complete subscription system. |
| PLT-003 | `TenantContextResolver` plus tenant-context middleware derive tenant from the authenticated user/membership; tenant selector returns active memberships. Tests in `TenantIsolationTest`, `PersonalAccessTokenTest` and RLS suites cover invalid membership and missing context. | Requirement-wide negative proof across every request payload/header, export, worker, integration, background job and analytics surface remains open. Existing tested endpoints are not a proof of every consumer. |
| PLT-004 | `PlatformAdministrationService::requestOperatorGrant/approveOperatorGrant/revokeOperatorGrant`, `PlatformOperatorGrantController`, migration 000034 and the migration-000036 control-function isolation implement time-bounded, reason-coded, independent privileged grant lifecycle; expiry is closed and audited when the roster is read. | Full support-session/impersonation UX and session-bound support actions, automatic expiry scheduling independent of roster reads, comprehensive actor/tenant audit and emergency-revocation/access-review evidence. Platform role grants are not by themselves a complete support-session system. |
| PLT-005 | Tenant lifecycle service supports SUSPENDED/CLOSED controls; closed is terminal and audited. Tenant-owned financial, payroll and inventory history uses restrictive relationships and append-only/reversal patterns. | Tenant-wide export, retention schedule, legal hold, attachment/object lifecycle, data-subject request workflow, controlled archive/recovery and tested restore are not yet implemented/accepted as a complete tenant close lifecycle. |

**Key source paths**
- `backend/app/Services/TenantProvisioningService.php` — tenant plus initial owner provisioning.
- `backend/app/Services/PlatformAdministrationService.php` — global tenant listing, operator roles/grants, lifecycle, entitlements.
- `backend/app/Http/Controllers/Enterprise/PlatformAdministrationController.php` and `PlatformOperatorGrantController.php`.
- `backend/app/Http/Controllers/Enterprise/TenantController.php`, `TenantInvitationController.php`, `TenantMembershipController.php`, `TenantOwnershipController.php`.
- `backend/database/migrations/2026_11_26_000032_add_platform_entitlements_and_tenant_lifecycle.php`, `2026_11_29_000034_create_platform_operator_grant_lifecycle.php`, `2026_11_29_000036_isolate_identity_control_functions.php`.
- Angular: `frontend/src/app/features/platform/platform-tenants.component.*`, `platform-tenants.service.ts`, `platform-operators.component.*`, `platform-operators.service.ts`, `frontend/src/app/features/auth/tenant-picker.component.*`.

**Exact test candidates**
- `PlatformAdministrationTest`: grant rate limits; forged platform GUC context; malformed IDs; default review-required entitlement; platform-vs-tenant role separation; support read-only; entitlement changes; suspend/reactivate/close terminal lifecycle; runtime table privileges and forced RLS; independent grant approval; expiry within 365 days; no self-revoke; grant expiry/audit.
- `TenantProvisioningServiceTest`: one identity across multiple tenants; password hash; duplicate tenant code; inactive identity rejection; strong password/locale/timezone.
- `TenantInvitationLifecycleTest`: one-use digest-only owner invitation; admin cannot invite admin; new/existing invitee acceptance; expiration, resend/reason, revocation; runtime cannot directly write invitations.
- `TenantMembershipLifecycleTest`: role boundaries; membership revoke/reactivate; ownership transfer; exactly one active owner; owner exit invariants.
- `TenantIsolationTest`: membership-only tenant selection; missing/forged context; RLS and minimum privileges.

## 2. ORG — Legal entities, sites, locations, operating structure and effective dates

| R3 ID | Candidate implementation and evidence | Missing / not yet verified |
|---|---|---|
| ORG-001 | `LegalEntityController`, `BusinessSiteController`, inventory-location controller and `EnterpriseOrganizationService` implement tenant-scoped legal entity/site/node and organization-unit/position masters. Nodes distinguish stock-holding capabilities; a branch need not hold stock by default. | Cost centres, full department/work-centre/warehouse/store hierarchies and intercompany transaction relationships are not proven as one complete organization model. |
| ORG-002 | Separate tables/controllers represent legal entity, business site, operational node and inventory location; licensing/branch registration is separately stored as review-required evidence. | Full distribution node/depot/store/channel master and links to commercial/finance ownership remain partial; separate concepts exist but complete cross-domain lifecycle and UI acceptance is open. |
| ORG-003 | Tenant locale/time zone and IE work-centre/shift masters exist; PostgreSQL schema has currency and legal entity period foundations. | Tenant/site operating-calendar management, fiscal calendar periods, currency rules, unit-of-measure conversions, language/numbering configuration and Ethiopian/Gregorian date input/output are not proven in complete end-user workflows. |
| ORG-004 | `EnterpriseOrganizationService` supports effective-dated org units, positions, manager assignment and reporting relationships; it detects cycles/overlapping manager assignments and records change/audit/outbox evidence. | Effective-dated ownership transfer, site capability history, intercompany relationship approval and change propagation into every downstream transaction remain partial. |
| ORG-005 | `ScopedAccessService` and PostgreSQL functions in migrations 000035/000042 cover BRAND/SITE/MARKET/ENTITY/DEPARTMENT/WAREHOUSE/CHANNEL grant targets; controllers enforce target scope; cross-tenant and ownership invariants have security tests. | Every domain API, query, export, report, worker, integration and background job still needs target-record/site/entity scope mapping and adversarial acceptance. Complete cross-entity workflow with maker-checker is not yet proven. |

**Key source paths**
- `backend/app/Http/Controllers/Enterprise/LegalEntityController.php` — list/create.
- `backend/app/Http/Controllers/Enterprise/BusinessSiteController.php` — list/create, nodes, inventory locations and audit.
- `backend/app/Http/Controllers/Enterprise/EnterpriseOrganizationController.php` — units, positions, manager assignments and reporting relations.
- `backend/app/Services/Enterprise/EnterpriseOrganizationService.php` (blob `e9ad23f7f655235ff431d6145a4c51a2458fdebb`): `units`, `positions`, `managerAssignments`, `assignUnitManager`, `reportingRelations`, `createUnit`, `createPosition`, `createReportingRelation`; helper methods apply effective-date filters, entity/site integrity, graph locking and cycle detection.
- `backend/app/Services/Authorization/TenantDomainRoleAssignmentService.php` — create, approve, revoke role assignments and audit.
- `backend/app/Http/Controllers/Enterprise/AccessScopeController.php` and `backend/app/Services/ScopedAccessService.php`.
- Migrations: 000013/000014 tenant invitation/membership lifecycle; 000027 domain-role assignments; 000031 ownership succession/exit; 000033 organization structure; 000035/000036 scoped/control privilege; 000042 expanded resource scope.

**Exact test candidates**
- `EnterpriseOrganizationStructureTest`: tenant admin create with audit/outbox; ordinary member read but cannot configure; parent/period/site/entity validation; position is a job slot not user/employee; effective-dated manager and position scope; overlapping managers and reporting cycles; reason evidence; active position and reason constraints; search/pagination; 126-record pagination regression; migration cannot delete tenant history; runtime grants and forced RLS.
- `TenantIsolationTest`: legal entity/site/node/inventory location ownership and cross-tenant constraints; branch stock capability.
- `ScopedAccessMutationSecurityTest`: read-only runtime scope tables; atomic audited scope mode/grant/revoke; tenant-owner exclusions; entity/department/warehouse/channel target validation; cannot forge admin GUC.
- Angular: `organization-structure.component.spec.ts` tests units, positions, manager history, audit reason, tenant-scoped search/pagination and hides configuration for ordinary members. Legal entity/site component tests and service contracts are only partial workbench evidence.

## 3. IAM — Authentication, resource authorization, approvals and audit

| R3 ID | Candidate implementation and evidence | Missing / not yet verified |
|---|---|---|
| IAM-001 | TokenController, Sanctum bearer abilities, global identity and tenant-membership selection, invitation acceptance and password hashing are present. | MFA, OIDC/SSO, identity-provider federation, recovery controls and device/session assurance are not complete; no dedicated MFA/SSO UI or integration was found. |
| IAM-002 | Domain capability authorization combines role/capability with tenant context; scoped access covers several resource dimensions; platform and tenant roles are separated. | Complete legal entity/site/department/channel/record ownership/delegation policy for all API, search, aggregate, export, queue and integration operations remains open; a partial scope matrix is not universal authorization proof. |
| IAM-003 | Separate-role approval is implemented in journals, quality independent review, payroll professional review and platform operator grants; domain-role assignments have separate approval. | A central approval-limit/DoA/delegation registry covering material, financial, payroll, production, quality and legal commands is incomplete; no consolidated approval workbench or complete cross-domain AT set. |
| IAM-004 | Membership, invitation, platform, organization and scoped-access mutations write auditable history/outbox; application and DB checks have security tests. | Requirement requires authentication events, denied access, support/impersonation, approval and sensitive export logging end-to-end. Evidence that every denial, export and worker path is recorded with retention and protected audit integrity is missing. |
| IAM-005 | Sanctum tokens can select tenant and revoke; invitation/membership lifecycle and operator grants have revocation/expiry controls. | Complete bounded sessions, password recovery, MFA device revocation, account disablement, credential rotation and all active token/session revocation on role/membership termination need full acceptance. |

**Key source paths**
- `backend/app/Http/Controllers/Auth/TokenController.php`; `backend/app/Services/Tenant/TenantContextResolver.php`.
- `backend/app/Services/Authorization/DomainCapabilityAuthorizer.php` (blob `29416e9ae9124d7ee4eedc62d7d0a2e445c028b7`): capability resolution.
- `backend/app/Services/Authorization/TenantDomainRoleAssignmentService.php` (blob `e6f09c252d10faa84e26b9612cf8db16c85abe85`): `forTenant`, `create`, `approve`, `revoke`; uses active membership and audit reason.
- `backend/app/Services/TenantMembershipService.php`, `TenantInvitationService.php`, `TenantOwnershipService.php`.
- Frontend: login and tenant picker; tenant members; legal entity/site; organization structure; platform tenant/operator workbenches. Dedicated MFA/SSO, user recovery, permission/DoA, universal scope and audit-export workbenches were not found.

## 4. Evidence limits and required next build tasks

The candidate paths above establish where code exists, not whether each AT is accepted. PR #39 exact-head ERP CI #46325212471 and combined WP verification #46325212473 passed at tested head `3f1eef3a0a331666b4d44a02f9b32cfd3e97f8c5`; post-merge delivery CI #46325531439 passed at merge SHA `56a0b93d900f1805d8826dd15896e45cc70a2119`. These generic/component runs are supporting evidence only; they are not AT-PLT/ORG/IAM acceptance reports.

Priority build tasks for the owning WP lead:
1. PLT: subscription/trial/billing/usage meter model and server-side plan entitlement enforcement; tenant export/retention/legal hold/recovery; time-limited support sessions and expiry job.
2. ORG: cost-centre, work-centre/warehouse/DC/store/channel and operating/fiscal calendar masters; effective-dated ownership/site capability/intercompany relationship; cross-entity command authorization.
3. IAM: MFA/SSO-ready provider integration; password reset/session revocation/credential rotation; centralized approval limits/DoA/delegation; audit coverage and export evidence across APIs and workers.
4. Extend Angular role workbenches to cover the missing life-cycle and approval paths, with accessible tests.
5. For each exact R3 identifier, add explicit negative, replay/idempotency, concurrency, audit and recovery ATs before transitioning from NOT_VERIFIED.

All PLT/ORG/IAM canonical R3 implementation statuses remain `not_started` and all 15 candidate acceptance states remain `NOT_VERIFIED`.
