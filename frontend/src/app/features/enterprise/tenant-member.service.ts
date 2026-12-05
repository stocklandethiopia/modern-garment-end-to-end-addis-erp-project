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
}
