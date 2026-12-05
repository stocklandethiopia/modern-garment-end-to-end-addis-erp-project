import { provideHttpClient } from '@angular/common/http';
import { provideHttpClientTesting, HttpTestingController } from '@angular/common/http/testing';
import { ComponentFixture, TestBed } from '@angular/core/testing';
import { signal } from '@angular/core';
import { afterEach, beforeEach, describe, expect, it } from 'vitest';

import { AuthSessionService } from '../../core/auth/auth-session.service';
import { CustomerAccountsComponent } from './customer-accounts.component';

describe('CustomerAccountsComponent', () => {
  let fixture: ComponentFixture<CustomerAccountsComponent>;
  let component: CustomerAccountsComponent;
  let http: HttpTestingController;
  const activeTenant = signal({ id: 'tenant-1', name: 'Tenant One' });
  const session = { activeTenant } as unknown as AuthSessionService;

  beforeEach(async () => {
    await TestBed.configureTestingModule({
      imports: [CustomerAccountsComponent],
      providers: [
        provideHttpClient(),
        provideHttpClientTesting(),
        { provide: AuthSessionService, useValue: session },
      ],
    }).compileComponents();

    http = TestBed.inject(HttpTestingController);
    fixture = TestBed.createComponent(CustomerAccountsComponent);
    component = fixture.componentInstance;
    fixture.detectChanges();
  });

  afterEach(() => http.verify());

  it('loads the tenant customer directory and displays the selected customer identity', () => {
    const list = http.expectOne((request) =>
      request.url === '/api/v1/distribution/customer-accounts' && request.params.get('page') === '1',
    );
    expect(list.request.method).toBe('GET');
    list.flush({
      current_page: 1,
      data: [{
        id: 'customer-1',
        customer_code: 'CUS-001',
        account_type: 'BUSINESS',
        legal_name: 'Addis Wholesale PLC',
        display_name: 'Addis Wholesale',
        status: 'DRAFT',
        credit_status: 'NOT_REVIEWED',
      }],
      last_page: 1,
      per_page: 50,
      total: 1,
    });

    expect(component.accounts()).toHaveLength(1);
    component.selectAccount(component.accounts()[0]!);
    const detail = http.expectOne('/api/v1/distribution/customer-accounts/customer-1');
    detail.flush({
      data: {
        account: {
          id: 'customer-1',
          customer_code: 'CUS-001',
          display_name: 'Addis Wholesale',
          legal_name: 'Addis Wholesale PLC',
          status: 'DRAFT',
        },
        contacts: [],
        addresses: [],
      },
    });

    fixture.detectChanges();
    expect(fixture.nativeElement.textContent).toContain('Addis Wholesale');
    expect(fixture.nativeElement.textContent).toContain('CUS-001');
  });

  it('clears all customer list and detail state before loading a different tenant', () => {
    const first = http.expectOne('/api/v1/distribution/customer-accounts?page=1');
    first.flush({
      current_page: 1,
      data: [{
        id: 'tenant-one-customer',
        customer_code: 'T1-CUS',
        account_type: 'BUSINESS',
        legal_name: 'Tenant One Customer PLC',
        display_name: 'Tenant One Customer',
        status: 'ACTIVE',
        credit_status: 'CLEAR',
      }],
      last_page: 1,
      per_page: 50,
      total: 1,
    });
    expect(component.accounts()[0]?.id).toBe('tenant-one-customer');

    activeTenant.set({ id: 'tenant-2', name: 'Tenant Two' });
    fixture.detectChanges();

    expect(component.accounts()).toEqual([]);
    expect(component.selected()).toBeNull();

    const second = http.expectOne('/api/v1/distribution/customer-accounts?page=1');
    second.flush({ current_page: 1, data: [], last_page: 1, per_page: 50, total: 0 });
    expect(component.accounts()).toEqual([]);
  });
});
