import { HttpClient } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable } from 'rxjs';

export interface TenantMember {
  id: string;
  user_id: string;
  name: string;
  email: string;
  membership_role: 'OWNER' | 'ADMIN' | 'MEMBER';
  status: 'ACTIVE' | 'REVOKED';
  joined_at: string | null;
  revoked_at: string | null;
}

export interface TenantInvitation {
  id: string;
  email_normalized: string;
  membership_role: 'ADMIN' | 'MEMBER';
  status: 'PENDING' | 'DELIVERY_FAILED' | 'ACCEPTED' | 'REVOKED' | 'EXPIRED';
  reason: string;
  expires_at: string;
  sent_at: string | null;
  accepted_at: string | null;
  revoked_at: string | null;
  delivery_attempts: number;
  last_delivery_error_code: string | null;
}

export interface TenantMembersPage {
  data: TenantMember[];
  current_page: number;
  last_page: number;
  total: number;
}

export type TenantResourceScopeType =
  | 'BRAND' | 'SITE' | 'MARKET' | 'ENTITY'
  | 'DEPARTMENT' | 'WAREHOUSE' | 'CHANNEL' | 'CUSTOMER';

export type TenantResourcePermission = 'READ' | 'CREATE' | 'APPROVE' | 'MANAGE';

export interface TenantResourceScopeGrant {
  id: string;
  scope_type: TenantResourceScopeType;
  scope_id: string | null;
  scope_code: string | null;
  permission_code: TenantResourcePermission;
  status: 'ACTIVE' | 'REVOKED' | 'EXPIRED';
  valid_from: string;
  valid_to: string | null;
  grant_reason: string;
  created_at: string;
  revoked_at?: string | null;
}

export interface TenantMemberAccessProfile {
  user_id: string;
  scope_mode: 'TENANT_WIDE' | 'SCOPED';
  grants: TenantResourceScopeGrant[];
}

export interface TenantAccessScopeInput {
  scope_type: TenantResourceScopeType;
  scope_id?: string | null;
  scope_code?: string | null;
  permission_code: TenantResourcePermission;
  valid_from?: string | null;
  valid_to?: string | null;
  grant_reason: string;
}

export type TenantDomainRoleCode =
  | 'PROCUREMENT_MANAGER' | 'SOURCING_MANAGER' | 'SUPPLIER_QUALITY_MANAGER'
  | 'PROCUREMENT_OFFICER' | 'PROCUREMENT_APPROVER' | 'WAREHOUSE_MANAGER'
  | 'WAREHOUSE_RECEIVER' | 'INVENTORY_MANAGER' | 'MATERIAL_CONTROLLER'
  | 'INVENTORY_OPERATOR' | 'QUALITY_INSPECTOR' | 'QUALITY_MANAGER'
  | 'QUALITY_HEAD' | 'PROCESS_IMPROVEMENT_MANAGER' | 'ASSIGNED_ACTION_OWNER'
  | 'INDUSTRIAL_ENGINEER' | 'IE_MANAGER' | 'PRODUCT_ENGINEERING_MANAGER'
  | 'FACTORY_MANAGER' | 'PRODUCTION_PLANNER' | 'PRODUCTION_MANAGER'
  | 'PRODUCTION_SUPERVISOR' | 'LINE_SUPERVISOR' | 'FACTORY_OPERATOR'
  | 'MAINTENANCE_MANAGER' | 'SKILLS_ASSESSOR' | 'TRAINING_MANAGER' | 'HR_MANAGER'
  | 'SALES_MANAGER' | 'SALES_DIRECTOR' | 'WHOLESALE_MANAGER' | 'RETAIL_MANAGER'
  | 'STORE_MANAGER' | 'CREDIT_CONTROLLER' | 'CREDIT_MANAGER' | 'FINANCE_MANAGER'
  | 'FINANCE_DIRECTOR' | 'FINANCIAL_CONTROLLER' | 'CHIEF_ACCOUNTANT' | 'ACCOUNTANT'
  | 'PAYROLL_MANAGER' | 'HR_DIRECTOR' | 'LEGAL_COUNSEL' | 'DOCUMENT_CONTROLLER'
  | 'DEPARTMENT_MANAGER' | 'BUSINESS_USER' | 'DOMAIN_APPROVER' | 'DOMAIN_MANAGER'
  | 'PROCESS_OWNER' | 'ORDER_FULFILMENT_MANAGER' | 'DISTRIBUTION_MANAGER'
  | 'LOGISTICS_MANAGER' | 'STORE_OPERATOR' | 'CUSTOMER_MASTER_DATA_MANAGER'
  | 'CUSTOMER_MASTER_DATA_APPROVER' | 'ETHIOPIA_COMPLIANCE_OWNER' | 'TAX_REVIEWER'
  | 'CUSTOMS_REVIEWER' | 'HR_COMPLIANCE' | 'STATUTORY_ACTIVATOR'
  | 'COMPLIANCE_AUDITOR' | 'REGULATORY_RESEARCHER';

export interface TenantDomainRoleAssignment {
  id: string;
  user_id: string;
  role_code: TenantDomainRoleCode;
  status: 'PENDING' | 'ACTIVE' | 'REVOKED';
  valid_from: string;
  valid_to: string | null;
  grant_reason: string;
  granted_by: string;
  approved_by: string | null;
  approved_at: string | null;
  revoked_by: string | null;
  revoked_at: string | null;
  revocation_reason: string | null;
  created_at: string;
}

export interface TenantDomainRoleAssignmentPage {
  data: TenantDomainRoleAssignment[];
  current_page: number;
  last_page: number;
  total: number;
}

export interface TenantDomainRoleInput {
  user_id: string;
  role_code: TenantDomainRoleCode;
  valid_from?: string | null;
  valid_to?: string | null;
  grant_reason: string;
}

interface PageResponse {
  data: TenantMembersPage;
}

interface ResourceResponse<T> {
  data: T;
}

@Injectable({ providedIn: 'root' })
export class TenantMemberService {
  private readonly http = inject(HttpClient);

  listInvitations(): Observable<{ data: { data: TenantInvitation[]; current_page: number; last_page: number; total: number } }> {
    return this.http.get<{ data: { data: TenantInvitation[]; current_page: number; last_page: number; total: number } }>(
      '/api/v1/enterprise/invitations',
    );
  }

  invite(input: { email: string; membership_role: 'ADMIN' | 'MEMBER'; reason: string }): Observable<ResourceResponse<{ id: string; status: string }>> {
    return this.http.post<ResourceResponse<{ id: string; status: string }>>('/api/v1/enterprise/invitations', input);
  }

  resendInvitation(id: string, reason: string): Observable<ResourceResponse<{ id: string; status: string }>> {
    return this.http.post<ResourceResponse<{ id: string; status: string }>>(
      '/api/v1/enterprise/invitations/' + encodeURIComponent(id) + '/resend',
      { reason },
    );
  }

  revokeInvitation(id: string, reason: string): Observable<ResourceResponse<{ id: string; status: string }>> {
    return this.http.post<ResourceResponse<{ id: string; status: string }>>(
      '/api/v1/enterprise/invitations/' + encodeURIComponent(id) + '/revoke',
      { reason },
    );
  }

  list(): Observable<PageResponse> {
    return this.http.get<PageResponse>('/api/v1/enterprise/members');
  }

  add(input: { email: string; membership_role: 'ADMIN' | 'MEMBER'; reason: string }): Observable<ResourceResponse<unknown>> {
    return this.http.post<ResourceResponse<unknown>>('/api/v1/enterprise/members', input);
  }

  changeRole(userId: string, input: { membership_role: 'ADMIN' | 'MEMBER'; reason: string }): Observable<ResourceResponse<unknown>> {
    return this.http.patch<ResourceResponse<unknown>>(
      '/api/v1/enterprise/members/' + encodeURIComponent(userId) + '/role',
      input,
    );
  }

  revoke(userId: string, reason: string): Observable<ResourceResponse<unknown>> {
    return this.http.post<ResourceResponse<unknown>>(
      '/api/v1/enterprise/members/' + encodeURIComponent(userId) + '/revoke',
      { reason },
    );
  }

  accessProfile(userId: string): Observable<ResourceResponse<TenantMemberAccessProfile>> {
    return this.http.get<ResourceResponse<TenantMemberAccessProfile>>(
      '/api/v1/enterprise/members/' + encodeURIComponent(userId) + '/access-scopes',
    );
  }

  setAccessMode(
    userId: string,
    scopeMode: 'TENANT_WIDE' | 'SCOPED',
    reason: string,
  ): Observable<ResourceResponse<{ user_id: string; scope_mode: string }>> {
    return this.http.put<ResourceResponse<{ user_id: string; scope_mode: string }>>(
      '/api/v1/enterprise/members/' + encodeURIComponent(userId) + '/access-scope-mode',
      { scope_mode: scopeMode, reason },
    );
  }

  grantAccessScope(userId: string, input: TenantAccessScopeInput): Observable<ResourceResponse<TenantResourceScopeGrant>> {
    return this.http.post<ResourceResponse<TenantResourceScopeGrant>>(
      '/api/v1/enterprise/members/' + encodeURIComponent(userId) + '/access-scopes',
      input,
    );
  }

  revokeAccessScope(userId: string, grantId: string, reason: string): Observable<ResourceResponse<TenantResourceScopeGrant>> {
    return this.http.post<ResourceResponse<TenantResourceScopeGrant>>(
      '/api/v1/enterprise/members/' + encodeURIComponent(userId) + '/access-scopes/' + encodeURIComponent(grantId) + '/revoke',
      { reason },
    );
  }

  domainRoleAssignments(userId: string): Observable<ResourceResponse<TenantDomainRoleAssignmentPage>> {
    return this.http.get<ResourceResponse<TenantDomainRoleAssignmentPage>>(
      '/api/v1/enterprise/domain-role-assignments',
      { params: { user_id: userId } },
    );
  }

  requestDomainRole(input: TenantDomainRoleInput): Observable<ResourceResponse<TenantDomainRoleAssignment>> {
    return this.http.post<ResourceResponse<TenantDomainRoleAssignment>>(
      '/api/v1/enterprise/domain-role-assignments',
      input,
    );
  }

  approveDomainRole(assignmentId: string, reason: string): Observable<ResourceResponse<TenantDomainRoleAssignment>> {
    return this.http.post<ResourceResponse<TenantDomainRoleAssignment>>(
      '/api/v1/enterprise/domain-role-assignments/' + encodeURIComponent(assignmentId) + '/approve',
      { reason },
    );
  }

  revokeDomainRole(assignmentId: string, reason: string): Observable<ResourceResponse<TenantDomainRoleAssignment>> {
    return this.http.post<ResourceResponse<TenantDomainRoleAssignment>>(
      '/api/v1/enterprise/domain-role-assignments/' + encodeURIComponent(assignmentId) + '/revoke',
      { reason },
    );
  }
}
