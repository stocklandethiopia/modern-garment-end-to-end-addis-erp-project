import { HttpInterceptorFn } from '@angular/common/http';
import { takeUntil } from 'rxjs';
import { inject } from '@angular/core';

import { AuthSessionService } from './auth-session.service';

export const authInterceptor: HttpInterceptorFn = (request, next) => {
  if (!request.url.startsWith('/api/')) {
    return next(request);
  }

  const session = inject(AuthSessionService);
  const token = session.accessToken();
  const tenant = session.activeTenant();

  const headers: Record<string, string> = {};

  if (token) {
    headers['Authorization'] = 'Bearer ' + token;
  }

  if (tenant) {
    headers['X-Tenant-Id'] = tenant.id;
  }

  const outgoing = Object.keys(headers).length > 0 ? request.clone({ setHeaders: headers }) : request;
  const response = next(outgoing);
  return tenant ? response.pipe(takeUntil(session.tenantContextChanged$)) : response;
};