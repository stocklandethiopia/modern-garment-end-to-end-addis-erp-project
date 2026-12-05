import { HttpClient } from '@angular/common/http';
import { Injectable, inject, signal } from '@angular/core';
import { Observable, Subject, catchError, exhaustMap, filter, finalize, interval, map, of, switchMap, tap, throwError } from 'rxjs';

export interface AuthenticatedUser {
  id: string;
  name: string;
  email: string;
}

export interface TenantMembership {
  id: string;
  code: string;
  name: string;
  locale: string;
  timezone: string;
  membership_role: string;
}

interface TokenResponse {
  token_type: 'Bearer';
  access_token: string;
  user: AuthenticatedUser;
}

interface TenantListResponse {
  data: TenantMembership[];
}

interface PlatformContextResponse {
  data: {
    roles: string[];
  };
}

@Injectable({ providedIn: 'root' })
export class AuthSessionService {
  private readonly http = inject(HttpClient);

  constructor() {
    // Keep global operator capabilities current during long-lived sessions.
    // PostgreSQL still authorizes every protected API request independently.
    interval(30_000).pipe(
      filter(() => this.tokenState() !== null),
      exhaustMap(() => this.refreshPlatformContext()),
    ).subscribe();
  }

  private readonly tenantContextChangedSubject = new Subject<void>();
  readonly tenantContextChanged$ = this.tenantContextChangedSubject.asObservable();

  private readonly tokenState = signal<string | null>(null);
  readonly accessToken = this.tokenState.asReadonly();

  private readonly userState = signal<AuthenticatedUser | null>(null);
  readonly user = this.userState.asReadonly();

  private readonly membershipsState = signal<TenantMembership[]>([]);
  readonly memberships = this.membershipsState.asReadonly();

  private readonly activeTenantState = signal<TenantMembership | null>(null);
  readonly activeTenant = this.activeTenantState.asReadonly();

  private readonly platformRolesState = signal<string[]>([]);
  readonly platformRoles = this.platformRolesState.asReadonly();

  isPlatformOperator(): boolean {
    return this.platformRolesState().some((role) => role === 'PLATFORM_ADMIN' || role === 'PLATFORM_SUPPORT');
  }

  canManagePlatform(): boolean {
    return this.platformRolesState().includes('PLATFORM_ADMIN');
  }

  refreshPlatformContext(): Observable<string[]> {
    if (!this.tokenState()) {
      this.platformRolesState.set([]);
      return of([]);
    }

    return this.http.get<PlatformContextResponse>('/api/v1/platform/context').pipe(
      map((context) => context.data.roles ?? []),
      tap((roles) => this.platformRolesState.set(roles)),
      catchError(() => {
        // A context lookup failure must never leave stale privileged UI visible.
        this.platformRolesState.set([]);
        return of([] as string[]);
      }),
    );
  }

  login(email: string, password: string): Observable<TenantMembership[]> {
    return this.http.post<TokenResponse>('/api/v1/auth/tokens', {
      email: email.trim().toLowerCase(),
      password,
      device_name: 'modern-garment-web',
    }).pipe(
      tap((response) => {
        this.tokenState.set(response.access_token);
        this.userState.set(response.user);
      }),
      switchMap(() => this.http.get<TenantListResponse>('/api/v1/tenants')),
      map((response) => response.data),
      switchMap((memberships) => this.refreshPlatformContext().pipe(
        map((platformRoles) => ({ memberships, platformRoles })),
      )),
      map(({ memberships, platformRoles }) => {
        this.platformRolesState.set(platformRoles);
        this.membershipsState.set(memberships);
        this.activeTenantState.set(memberships.length === 1 ? memberships[0] ?? null : null);
        return memberships;
      }),
      catchError((error: unknown) => {
        this.clearSession();
        return throwError(() => error);
      }),
    );
  }

  selectTenant(tenantId: string): boolean {
    const membership = this.membershipsState().find((item) => item.id === tenantId);
    if (!membership) return false;
    if (this.activeTenantState()?.id !== tenantId) {
      this.tenantContextChangedSubject.next();
      this.activeTenantState.set(membership);
    }
    return true;
  }

  clearActiveTenant(): void {
    if (this.activeTenantState() !== null) {
      this.tenantContextChangedSubject.next();
      this.activeTenantState.set(null);
    }
  }

  logout(): Observable<unknown> {
    if (!this.tokenState()) {
      this.clearSession();
      return of(null);
    }

    return this.http.delete('/api/v1/auth/tokens/current').pipe(
      catchError(() => of(null)),
      finalize(() => this.clearSession()),
    );
  }

  clearSession(): void {
    this.tenantContextChangedSubject.next();
    this.tokenState.set(null);
    this.userState.set(null);
    this.membershipsState.set([]);
    this.activeTenantState.set(null);
    this.platformRolesState.set([]);
  }
}