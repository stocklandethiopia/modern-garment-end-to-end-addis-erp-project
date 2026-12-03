import { TestBed } from '@angular/core/testing';
import { Router, provideRouter } from '@angular/router';
import { afterEach, beforeEach, describe, expect, it } from 'vitest';
import { AuthSessionService } from './auth-session.service';
import { platformAdminGuard, platformLandingGuard, platformOperatorGuard, tenantWorkspaceGuard } from './auth.guards';

describe('application boundary route guards', () => {
  let state: { token: string | null; tenant: { id: string } | null; platformOperator: boolean; platformAdmin: boolean };
  let router: Router;
  beforeEach(() => {
    state = { token: 'access-token', tenant: { id: 'tenant-a' }, platformOperator: false, platformAdmin: false };
    TestBed.configureTestingModule({ providers: [
      provideRouter([]),
      { provide: AuthSessionService, useValue: {
        accessToken: () => state.token,
        activeTenant: () => state.tenant,
        isPlatformOperator: () => state.platformOperator,
        canManagePlatform: () => state.platformAdmin,
      } },
    ] });
    router = TestBed.inject(Router);
  });
  afterEach(() => TestBed.resetTestingModule());
  const run = (guard: typeof tenantWorkspaceGuard | typeof platformOperatorGuard | typeof platformAdminGuard | typeof platformLandingGuard) =>
    TestBed.runInInjectionContext(() => guard({} as never, {} as never));

  it('routes platform-only sessions from the application root to global administration', () => {
    state.tenant = null; state.platformOperator = true;
    expect(router.serializeUrl(run(platformLandingGuard) as never)).toBe('/platform/tenants');
  });
  it('leaves the application root available for login and customer workspace selection', () => {
    state.token = null;
    expect(run(platformLandingGuard)).toBe(true);
  });
  it('allows customer routes only with an authenticated selected tenant', () => expect(run(tenantWorkspaceGuard)).toBe(true));
  it('redirects unauthenticated callers away from customer routes', () => {
    state.token = null;
    expect(router.serializeUrl(run(tenantWorkspaceGuard) as never)).toBe('/');
  });
  it('routes platform-only operators to the global tenant register', () => {
    state.tenant = null; state.platformOperator = true;
    expect(router.serializeUrl(run(tenantWorkspaceGuard) as never)).toBe('/platform/tenants');
  });
  it('denies the global tenant register to ordinary customer users', () => {
    expect(router.serializeUrl(run(platformOperatorGuard) as never)).toBe('/');
  });
  it('allows an active platform operator into the global tenant register', () => {
    state.tenant = null; state.platformOperator = true;
    expect(run(platformOperatorGuard)).toBe(true);
  });
  it('reserves operator-grant administration for PLATFORM_ADMIN', () => {
    state.tenant = null; state.platformOperator = true;
    expect(router.serializeUrl(run(platformAdminGuard) as never)).toBe('/platform/tenants');
    state.platformAdmin = true;
    expect(run(platformAdminGuard)).toBe(true);
  });
});
