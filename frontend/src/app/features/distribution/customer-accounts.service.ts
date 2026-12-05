import { HttpClient } from '@angular/common/http';
import { Injectable, inject } from '@angular/core';
import { Observable } from 'rxjs';

export type CustomerAccountType =
  | 'BUSINESS'
  | 'INDIVIDUAL'
  | 'RESELLER'
  | 'MARKETPLACE'
  | 'GOVERNMENT'
  | 'INTERNAL'
  | 'OTHER';

export type CustomerAccountStatus = 'DRAFT' | 'ACTIVE' | 'SUSPENDED' | 'CLOSED';

export interface CustomerAccount {
  id: string;
  customer_code: string;
  account_type: CustomerAccountType;
  legal_name: string;
  display_name: string;
  external_reference: string | null;
  tax_identifier: string | null;
  country_code: string | null;
  default_currency: string | null;
  status: CustomerAccountStatus;
  credit_status: 'NOT_REVIEWED' | 'CLEAR' | 'HELD' | 'BLOCKED';
  credit_limit: string | number | null;
  credit_currency: string | null;
  payment_terms_code: string | null;
  delivery_terms_code: string | null;
  data_classification: 'INTERNAL' | 'CONFIDENTIAL' | 'RESTRICTED';
  created_at: string;
  activated_at: string | null;
  closed_at: string | null;
}

export interface CustomerAccountContact {
  id: string;
  customer_account_id: string;
  contact_code: string;
  contact_type: string;
  contact_name: string;
  job_title: string | null;
  email: string | null;
  phone_e164: string | null;
  preferred_language: string | null;
  is_primary: boolean;
  status: string;
}

export interface CustomerAccountAddress {
  id: string;
  customer_account_id: string;
  address_code: string;
  address_type: string;
  address_name: string | null;
  address_line1: string;
  address_line2: string | null;
  city: string;
  region: string | null;
  postal_code: string | null;
  country_code: string;
  is_default: boolean;
  status: string;
}

export interface CustomerAccountDetail {
  account: CustomerAccount;
  contacts: CustomerAccountContact[];
  addresses: CustomerAccountAddress[];
}

export interface CustomerAccountPage {
  data: CustomerAccount[];
  current_page: number;
  last_page: number;
  total: number;
  per_page: number;
}

export interface CustomerAccountInput {
  customer_code: string;
  account_type: CustomerAccountType;
  legal_name: string;
  display_name: string;
  external_reference: string | null;
  tax_identifier: string | null;
  country_code: string;
  default_currency: string | null;
  credit_limit: string | null;
  credit_currency: string | null;
  payment_terms_code: string | null;
  delivery_terms_code: string | null;
}

export interface CustomerContactInput {
  contact_code: string;
  contact_type: string;
  contact_name: string;
  job_title: string | null;
  email: string | null;
  phone_e164: string | null;
  preferred_language: string | null;
  is_primary: boolean;
}

export interface CustomerAddressInput {
  address_code: string;
  address_type: string;
  address_name: string | null;
  address_line1: string;
  address_line2: string | null;
  city: string;
  region: string | null;
  postal_code: string | null;
  country_code: string;
  is_default: boolean;
}

interface ResourceResponse<T> {
  data: T;
}

@Injectable({ providedIn: 'root' })
export class CustomerAccountsService {
  private readonly http = inject(HttpClient);
  private readonly basePath = '/api/v1/distribution/customer-accounts';

  list(page = 1): Observable<CustomerAccountPage> {
    return this.http.get<CustomerAccountPage>(this.basePath, { params: { page } });
  }

  show(customerAccountId: string): Observable<ResourceResponse<CustomerAccountDetail>> {
    return this.http.get<ResourceResponse<CustomerAccountDetail>>(
      this.basePath + '/' + encodeURIComponent(customerAccountId),
    );
  }

  create(input: CustomerAccountInput): Observable<ResourceResponse<CustomerAccount>> {
    return this.http.post<ResourceResponse<CustomerAccount>>(this.basePath, input);
  }

  addContact(customerAccountId: string, input: CustomerContactInput): Observable<ResourceResponse<CustomerAccountContact>> {
    return this.http.post<ResourceResponse<CustomerAccountContact>>(
      this.basePath + '/' + encodeURIComponent(customerAccountId) + '/contacts',
      input,
    );
  }

  addAddress(customerAccountId: string, input: CustomerAddressInput): Observable<ResourceResponse<CustomerAccountAddress>> {
    return this.http.post<ResourceResponse<CustomerAccountAddress>>(
      this.basePath + '/' + encodeURIComponent(customerAccountId) + '/addresses',
      input,
    );
  }

  activate(customerAccountId: string, reason: string): Observable<ResourceResponse<CustomerAccount>> {
    return this.http.post<ResourceResponse<CustomerAccount>>(
      this.basePath + '/' + encodeURIComponent(customerAccountId) + '/activate',
      { reason },
    );
  }

  changeStatus(
    customerAccountId: string,
    status: 'SUSPENDED' | 'CLOSED',
    reason: string,
  ): Observable<ResourceResponse<CustomerAccount>> {
    return this.http.post<ResourceResponse<CustomerAccount>>(
      this.basePath + '/' + encodeURIComponent(customerAccountId) + '/status',
      { status, reason },
    );
  }
}
