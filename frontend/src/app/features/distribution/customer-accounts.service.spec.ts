import { provideHttpClient } from '@angular/common/http';
import { provideHttpClientTesting, HttpTestingController } from '@angular/common/http/testing';
import { TestBed } from '@angular/core/testing';
import { afterEach, beforeEach, describe, expect, it } from 'vitest';

import { CustomerAccountsService } from './customer-accounts.service';

describe('CustomerAccountsService', () => {
  let service: CustomerAccountsService;
  let http: HttpTestingController;

  beforeEach(() => {
    TestBed.configureTestingModule({
      providers: [provideHttpClient(), provideHttpClientTesting()],
    });

    service = TestBed.inject(CustomerAccountsService);
    http = TestBed.inject(HttpTestingController);
  });

  afterEach(() => http.verify());

  it('lists tenant customer accounts through the same-origin workspace API', () => {
    service.list(1).subscribe((page) => {
      expect(page.total).toBe(1);
      expect(page.data[0]?.customer_code).toBe('CUS-001');
      expect(page.data[0]?.status).toBe('DRAFT');
    });

    const request = http.expectOne((item) =>
      item.url === '/api/v1/distribution/customer-accounts' && item.params.get('page') === '1',
    );
    expect(request.request.method).toBe('GET');
    request.flush({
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
  });

  it('reads customer detail including separate contact and address records', () => {
    service.show('customer/1').subscribe((response) => {
      expect(response.data.account.id).toBe('customer/1');
      expect(response.data.contacts[0]?.contact_type).toBe('BUYER');
      expect(response.data.addresses[0]?.address_type).toBe('BILL_TO');
    });

    const request = http.expectOne('/api/v1/distribution/customer-accounts/customer%2F1');
    expect(request.request.method).toBe('GET');
    request.flush({
      data: {
        account: { id: 'customer/1', customer_code: 'CUS-001' },
        contacts: [{ id: 'contact-1', contact_type: 'BUYER' }],
        addresses: [{ id: 'address-1', address_type: 'BILL_TO' }],
      },
    });
  });

  it('creates a draft account without requesting an activation side effect', () => {
    service.create({
      customer_code: 'CUS-001',
      account_type: 'BUSINESS',
      legal_name: 'Addis Wholesale PLC',
      display_name: 'Addis Wholesale',
      external_reference: null,
      tax_identifier: null,
      country_code: 'ET',
      default_currency: 'ETB',
      credit_limit: null,
      credit_currency: null,
      payment_terms_code: null,
      delivery_terms_code: null,
    }).subscribe((response) => expect(response.data.status).toBe('DRAFT'));

    const request = http.expectOne('/api/v1/distribution/customer-accounts');
    expect(request.request.method).toBe('POST');
    expect(request.request.body.status).toBeUndefined();
    request.flush({ data: { id: 'customer-1', status: 'DRAFT' } });
  });

  it('writes customer contacts and addresses as separate tenant-owned resources', () => {
    service.addContact('customer-1', {
      contact_code: 'BUYER-01',
      contact_type: 'BUYER',
      contact_name: 'Buyer Contact',
      job_title: 'Buyer',
      email: 'buyer@example.test',
      phone_e164: null,
      preferred_language: 'en',
      is_primary: true,
    }).subscribe((response) => expect(response.data.contact_type).toBe('BUYER'));

    const contact = http.expectOne('/api/v1/distribution/customer-accounts/customer-1/contacts');
    expect(contact.request.method).toBe('POST');
    expect(contact.request.body.is_primary).toBe(true);
    contact.flush({ data: { id: 'contact-1', contact_type: 'BUYER' } });

    service.addAddress('customer-1', {
      address_code: 'BILL-01',
      address_type: 'BILL_TO',
      address_name: 'Billing Office',
      address_line1: 'Bole Road',
      address_line2: null,
      city: 'Addis Ababa',
      region: 'Addis Ababa',
      postal_code: null,
      country_code: 'ET',
      is_default: true,
    }).subscribe((response) => expect(response.data.address_type).toBe('BILL_TO'));

    const address = http.expectOne('/api/v1/distribution/customer-accounts/customer-1/addresses');
    expect(address.request.method).toBe('POST');
    expect(address.request.body.is_default).toBe(true);
    address.flush({ data: { id: 'address-1', address_type: 'BILL_TO' } });
  });

  it('posts explicit activation and status-transition commands with business reasons', () => {
    service.activate('customer-1', 'Primary contact and registered billing address verified.')
      .subscribe((response) => expect(response.data.status).toBe('ACTIVE'));

    const activate = http.expectOne('/api/v1/distribution/customer-accounts/customer-1/activate');
    expect(activate.request.method).toBe('POST');
    expect(activate.request.body.reason).toContain('verified');
    activate.flush({ data: { id: 'customer-1', status: 'ACTIVE' } });

    service.changeStatus('customer-1', 'SUSPENDED', 'Suspend pending credit and tax review.')
      .subscribe((response) => expect(response.data.status).toBe('SUSPENDED'));

    const status = http.expectOne('/api/v1/distribution/customer-accounts/customer-1/status');
    expect(status.request.method).toBe('POST');
    expect(status.request.body.status).toBe('SUSPENDED');
    expect(status.request.body.reason).toContain('credit');
    status.flush({ data: { id: 'customer-1', status: 'SUSPENDED' } });
  });
});
