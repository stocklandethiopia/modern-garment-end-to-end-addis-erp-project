import { HttpClient, provideHttpClient, withInterceptors } from '@angular/common/http';
import { provideHttpClientTesting, HttpTestingController } from '@angular/common/http/testing';
import { TestBed } from '@angular/core/testing';
import { Subject } from 'rxjs';
import { afterEach, beforeEach, describe, expect, it } from 'vitest';
import { AuthSessionService } from './auth-session.service';
import { authInterceptor } from './auth.interceptor';

describe('authInterceptor tenant boundary', () => {
  let http: HttpTestingController; let client: HttpClient; let contextChanged: Subject<void>; let tenantId: string | null;
  beforeEach(() => {
    contextChanged = new Subject<void>(); tenantId = 'tenant-a';
    TestBed.configureTestingModule({ providers: [
      provideHttpClient(withInterceptors([authInterceptor])), provideHttpClientTesting(),
      { provide: AuthSessionService, useValue: {
        accessToken: () => 'access-token',
        activeTenant: () => tenantId ? { id: tenantId } : null,
        tenantContextChanged$: contextChanged.asObservable(),
      } },
    ] });
    http = TestBed.inject(HttpTestingController); client = TestBed.inject(HttpClient);
  });
  afterEach(() => { http.verify({ ignoreCancelled: true }); TestBed.resetTestingModule(); });
  it('attaches the selected tenant and bearer token', () => {
    client.get('/api/v1/product/initiatives').subscribe();
    const request = http.expectOne('/api/v1/product/initiatives');
    expect(request.request.headers.get('Authorization')).toBe('Bearer access-token');
    expect(request.request.headers.get('X-Tenant-Id')).toBe('tenant-a');
    request.flush({ data: [] });
  });
  it('cancels an in-flight tenant response after a customer switch', () => {
    const subscription = client.get('/api/v1/product/initiatives').subscribe();
    const request = http.expectOne('/api/v1/product/initiatives');
    tenantId = 'tenant-b'; contextChanged.next();
    expect(subscription.closed).toBe(true);
    expect(request.cancelled).toBe(true);
  });
  it('does not attach a customer tenant to platform APIs', () => {
    tenantId = null; client.get('/api/v1/platform/context').subscribe();
    const request = http.expectOne('/api/v1/platform/context');
    expect(request.request.headers.has('X-Tenant-Id')).toBe(false);
    request.flush({ data: { roles: [] } });
  });
});
