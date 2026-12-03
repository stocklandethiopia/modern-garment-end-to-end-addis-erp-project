import { inject } from '@angular/core';
import { CanActivateFn, Router } from '@angular/router';
import { AuthSessionService } from './auth-session.service';

export const tenantWorkspaceGuard: CanActivateFn = () => {
  const session = inject(AuthSessionService);
  const router = inject(Router);
  if (!session.accessToken()) return router.parseUrl('/');
  if (session.activeTenant()) return true;
  return router.parseUrl(session.isPlatformOperator() ? '/platform/tenants' : '/');
};

export const platformOperatorGuard: CanActivateFn = () => {
  const session = inject(AuthSessionService);
  const router = inject(Router);
  return session.accessToken() && session.isPlatformOperator() ? true : router.parseUrl('/');
};

export const platformAdminGuard: CanActivateFn = () => {
  const session = inject(AuthSessionService);
  const router = inject(Router);
  if (session.accessToken() && session.canManagePlatform()) return true;
  return router.parseUrl(session.isPlatformOperator() ? '/platform/tenants' : '/');
};

export const platformLandingGuard: CanActivateFn = () => {
  const session = inject(AuthSessionService);
  const router = inject(Router);
  return session.accessToken() && !session.activeTenant() && session.isPlatformOperator()
    ? router.parseUrl('/platform/tenants')
    : true;
};
