import { provideHttpClient } from '@angular/common/http';
import { provideHttpClientTesting, HttpTestingController } from '@angular/common/http/testing';
import { TestBed } from '@angular/core/testing';
import { afterEach, beforeEach, describe, expect, it } from 'vitest';

import { TenantMemberService } from './tenant-member.service';

describe('TenantMemberService resource scopes', () => {
  let service: TenantMemberService;
  let http: HttpTestingController;

  beforeEach(() => {
    TestBed.configureTestingModule({
      providers: [provideHttpClient(), provideHttpClientTesting()],
    });
    service = TestBed.inject(TenantMemberService);
    http = TestBed.inject(HttpTestingController);
  });

  afterEach(() => http.verify());

  it('loads a member access profile and explicit customer resource grants', () => {
    service.accessProfile('user-1').subscribe((response) => {
      expect(response.data.scope_mode).toBe('SCOPED');
      expect(response.data.grants[0]?.scope_type).toBe('CUSTOMER');
      expect(response.data.grants[0]?.permission_code).toBe('READ');
    });

    const request = http.expectOne('/api/v1/enterprise/members/user-1/access-scopes');
    expect(request.request.method).toBe('GET');
    request.flush({
      data: {
        user_id: 'user-1',
        scope_mode: 'SCOPED',
        grants: [{
          id: 'grant-1',
          scope_type: 'CUSTOMER',
          scope_id: 'customer-1',
          scope_code: null,
          permission_code: 'READ',
          status: 'ACTIVE',
          valid_from: '2026-12-01',
          valid_to: null,
          grant_reason: 'Read access for approved customer account.',
          created_at: '2026-12-01T08:00:00Z',
        }],
      },
    });
  });

  it('changes member access mode with an explicit business reason', () => {
    service.setAccessMode('user-1', 'SCOPED', 'Limit member to explicitly approved customers and warehouses.')
      .subscribe((response) => expect(response.data.scope_mode).toBe('SCOPED'));

    const request = http.expectOne('/api/v1/enterprise/members/user-1/access-scope-mode');
    expect(request.request.method).toBe('PUT');
    expect(request.request.body.scope_mode).toBe('SCOPED');
    expect(request.request.body.reason).toContain('customers');
    request.flush({ data: { user_id: 'user-1', scope_mode: 'SCOPED' } });
  });

  it('grants a customer UUID target with permission and validity controls', () => {
    service.grantAccessScope('user-1', {
      scope_type: 'CUSTOMER',
      scope_id: '4f3ed4db-7de0-4b5e-a9f6-0c2d9f8e1d11',
      scope_code: null,
      permission_code: 'CREATE',
      valid_from: '2026-12-06',
      valid_to: '2027-12-06',
      grant_reason: 'Create orders for the approved wholesale account only.',
    }).subscribe((response) => expect(response.data.status).toBe('ACTIVE'));

    const request = http.expectOne('/api/v1/enterprise/members/user-1/access-scopes');
    expect(request.request.method).toBe('POST');
    expect(request.request.body.scope_type).toBe('CUSTOMER');
    expect(request.request.body.permission_code).toBe('CREATE');
    expect(request.request.body.scope_code).toBeNull();
    request.flush({ data: { id: 'grant-2', status: 'ACTIVE' } });
  });

  it('grants a market/channel code target and records explicit revocation', () => {
    service.grantAccessScope('user-1', {
      scope_type: 'CHANNEL',
      scope_id: null,
      scope_code: 'WHOLESALE',
      permission_code: 'READ',
      valid_from: null,
      valid_to: null,
      grant_reason: 'Read access to wholesale channel activity.',
    }).subscribe((response) => expect(response.data.scope_code).toBe('WHOLESALE'));

    const grant = http.expectOne('/api/v1/enterprise/members/user-1/access-scopes');
    expect(grant.request.body.scope_id).toBeNull();
    expect(grant.request.body.scope_code).toBe('WHOLESALE');
    grant.flush({ data: { id: 'grant-3', scope_code: 'WHOLESALE' } });

    service.revokeAccessScope('user-1', 'grant-3', 'Wholesale channel responsibility was reassigned.')
      .subscribe((response) => expect(response.data.status).toBe('REVOKED'));

    const revoke = http.expectOne('/api/v1/enterprise/members/user-1/access-scopes/grant-3/revoke');
    expect(revoke.request.method).toBe('POST');
    expect(revoke.request.body.reason).toContain('reassigned');
    revoke.flush({ data: { id: 'grant-3', status: 'REVOKED' } });
  });
  it('requests a customer master domain role and keeps owner approval as a distinct operation', () => {
    service.requestDomainRole({
      user_id: 'user-2',
      role_code: 'CUSTOMER_MASTER_DATA_MANAGER',
      valid_from: '2026-12-06',
      valid_to: null,
      grant_reason: 'Manage onboarding and maintenance of customer master records.',
    }).subscribe((response) => expect(response.data.status).toBe('PENDING'));

    const request = http.expectOne('/api/v1/enterprise/domain-role-assignments');
    expect(request.request.method).toBe('POST');
    expect(request.request.body.role_code).toBe('CUSTOMER_MASTER_DATA_MANAGER');
    request.flush({ data: { id: 'assignment-1', status: 'PENDING' } });

    service.approveDomainRole('assignment-1', 'Owner independently verified the requester and business responsibility.')
      .subscribe((response) => expect(response.data.status).toBe('ACTIVE'));

    const approval = http.expectOne('/api/v1/enterprise/domain-role-assignments/assignment-1/approve');
    expect(approval.request.method).toBe('POST');
    expect(approval.request.body.reason).toContain('independently');
    approval.flush({ data: { id: 'assignment-1', status: 'ACTIVE' } });
  });

  it('revokes an active tenant domain role with an audited reason', () => {
    service.revokeDomainRole('assignment-1', 'Customer master responsibility moved to another employee.')
      .subscribe((response) => expect(response.data.status).toBe('REVOKED'));

    const request = http.expectOne('/api/v1/enterprise/domain-role-assignments/assignment-1/revoke');
    expect(request.request.method).toBe('POST');
    expect(request.request.body.reason).toContain('moved');
    request.flush({ data: { id: 'assignment-1', status: 'REVOKED' } });
  });

});
