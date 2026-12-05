import { DatePipe } from '@angular/common';
import { HttpErrorResponse } from '@angular/common/http';
import { Component, computed, effect, inject, signal } from '@angular/core';
import { FormBuilder, ReactiveFormsModule, Validators } from '@angular/forms';

import { AuthSessionService } from '../../core/auth/auth-session.service';
import {
  CustomerAccount,
  CustomerAccountDetail,
  CustomerAccountInput,
  CustomerAccountStatus,
  CustomerAccountsService,
  CustomerAddressInput,
  CustomerContactInput,
} from './customer-accounts.service';

@Component({
  selector: 'app-customer-accounts',
  standalone: true,
  imports: [DatePipe, ReactiveFormsModule],
  templateUrl: './customer-accounts.component.html',
  styleUrl: './customer-accounts.component.css',
})
export class CustomerAccountsComponent {
  private readonly formBuilder = inject(FormBuilder);
  private readonly api = inject(CustomerAccountsService);
  readonly session = inject(AuthSessionService);

  readonly accounts = signal<CustomerAccount[]>([]);
  readonly selected = signal<CustomerAccountDetail | null>(null);
  readonly loading = signal(false);
  readonly loadingDetail = signal(false);
  readonly savingAccount = signal(false);
  readonly savingContact = signal(false);
  readonly savingAddress = signal(false);
  readonly savingTransition = signal(false);
  readonly showCreateForm = signal(false);
  readonly showContactForm = signal(false);
  readonly showAddressForm = signal(false);
  readonly showTransitionForm = signal(false);
  readonly query = signal('');
  readonly errorMessage = signal<string | null>(null);
  readonly successMessage = signal<string | null>(null);
  readonly total = signal(0);

  private listRequestSequence = 0;
  private detailRequestSequence = 0;

  readonly filteredAccounts = computed(() => {
    const term = this.query().trim().toLocaleLowerCase();
    if (!term) return this.accounts();

    return this.accounts().filter((account) =>
      [
        account.customer_code,
        account.display_name,
        account.legal_name,
        account.external_reference ?? '',
        account.tax_identifier ?? '',
      ].some((value) => value.toLocaleLowerCase().includes(term)),
    );
  });

  readonly activeTenantName = computed(() => this.session.activeTenant()?.name ?? '');

  readonly accountForm = this.formBuilder.nonNullable.group({
    customer_code: ['', [
      Validators.required,
      Validators.maxLength(80),
      Validators.pattern(/^[A-Za-z0-9][A-Za-z0-9._-]{1,79}$/),
    ]],
    account_type: ['BUSINESS', Validators.required],
    legal_name: ['', [Validators.required, Validators.maxLength(255)]],
    display_name: ['', [Validators.required, Validators.maxLength(255)]],
    external_reference: ['', Validators.maxLength(160)],
    tax_identifier: ['', Validators.maxLength(100)],
    country_code: ['ET', [Validators.required, Validators.pattern(/^[A-Z]{2}$/)]],
    default_currency: ['ETB', [Validators.maxLength(3), Validators.pattern(/^[A-Z]{3}$/)]],
    credit_limit: ['', [Validators.pattern(/^(?:0|[1-9][0-9]{0,15})(?:\.[0-9]{1,2})?$/)]],
    credit_currency: ['ETB', [Validators.maxLength(3), Validators.pattern(/^[A-Z]{3}$/)]],
    payment_terms_code: ['', Validators.maxLength(80)],
    delivery_terms_code: ['', Validators.maxLength(80)],
  });

  readonly contactForm = this.formBuilder.nonNullable.group({
    contact_code: ['', [
      Validators.required,
      Validators.maxLength(80),
      Validators.pattern(/^[A-Za-z0-9][A-Za-z0-9._-]{1,79}$/),
    ]],
    contact_type: ['GENERAL', Validators.required],
    contact_name: ['', [Validators.required, Validators.maxLength(180)]],
    job_title: ['', Validators.maxLength(120)],
    email: ['', [Validators.email, Validators.maxLength(254)]],
    phone_e164: ['', Validators.pattern(/^\+[1-9][0-9]{7,14}$/)],
    preferred_language: ['en', Validators.maxLength(12)],
    is_primary: [false],
  });

  readonly addressForm = this.formBuilder.nonNullable.group({
    address_code: ['', [
      Validators.required,
      Validators.maxLength(80),
      Validators.pattern(/^[A-Za-z0-9][A-Za-z0-9._-]{1,79}$/),
    ]],
    address_type: ['BILL_TO', Validators.required],
    address_name: ['', Validators.maxLength(180)],
    address_line1: ['', [Validators.required, Validators.maxLength(255)]],
    address_line2: ['', Validators.maxLength(255)],
    city: ['', [Validators.required, Validators.maxLength(120)]],
    region: ['', Validators.maxLength(120)],
    postal_code: ['', Validators.maxLength(40)],
    country_code: ['ET', [Validators.required, Validators.pattern(/^[A-Z]{2}$/)]],
    is_default: [false],
  });

  readonly activationForm = this.formBuilder.nonNullable.group({
    reason: ['', [Validators.required, Validators.minLength(10), Validators.maxLength(2000)]],
  });

  readonly statusForm = this.formBuilder.nonNullable.group({
    status: ['SUSPENDED' as 'SUSPENDED' | 'CLOSED', Validators.required],
    reason: ['', [Validators.required, Validators.minLength(10), Validators.maxLength(2000)]],
  });

  private readonly tenantReloadEffect = effect(() => {
    const tenantId = this.session.activeTenant()?.id;
    this.listRequestSequence += 1;
    this.detailRequestSequence += 1;
    this.accounts.set([]);
    this.selected.set(null);
    this.total.set(0);
    this.loading.set(false);
    this.loadingDetail.set(false);
    this.savingAccount.set(false);
    this.savingContact.set(false);
    this.savingAddress.set(false);
    this.savingTransition.set(false);
    this.showCreateForm.set(false);
    this.showContactForm.set(false);
    this.showAddressForm.set(false);
    this.showTransitionForm.set(false);
    this.errorMessage.set(null);
    this.successMessage.set(null);
    this.query.set('');

    if (tenantId) this.loadAccounts(tenantId);
  });

  loadAccounts(tenantId = this.session.activeTenant()?.id ?? ''): void {
    if (!tenantId) return;

    const requestId = ++this.listRequestSequence;
    this.loading.set(true);
    this.errorMessage.set(null);

    this.api.list(1).subscribe({
      next: (response) => {
        if (requestId !== this.listRequestSequence || this.session.activeTenant()?.id !== tenantId) return;
        this.accounts.set(response.data);
        this.total.set(response.total);
        this.loading.set(false);

        const selectedId = this.selected()?.account.id;
        if (selectedId) {
          const stillVisible = response.data.find((account) => account.id === selectedId);
          if (stillVisible) this.loadAccount(stillVisible.id, tenantId);
          else this.selected.set(null);
        }
      },
      error: (error: HttpErrorResponse) => {
        if (requestId !== this.listRequestSequence || this.session.activeTenant()?.id !== tenantId) return;
        this.accounts.set([]);
        this.total.set(0);
        this.loading.set(false);
        this.errorMessage.set(this.describeError(error, 'Customer accounts could not be loaded.'));
      },
    });
  }

  refresh(): void {
    this.loadAccounts();
  }

  createAccount(): void {
    if (this.accountForm.invalid || this.savingAccount()) {
      this.accountForm.markAllAsTouched();
      return;
    }

    const tenantId = this.session.activeTenant()?.id;
    if (!tenantId) return;

    const raw = this.accountForm.getRawValue();
    const input: CustomerAccountInput = {
      customer_code: raw.customer_code.trim().toUpperCase(),
      account_type: raw.account_type as CustomerAccountInput['account_type'],
      legal_name: raw.legal_name.trim(),
      display_name: raw.display_name.trim(),
      external_reference: raw.external_reference.trim() || null,
      tax_identifier: raw.tax_identifier.trim() || null,
      country_code: raw.country_code.trim().toUpperCase(),
      default_currency: raw.default_currency.trim().toUpperCase() || null,
      credit_limit: raw.credit_limit.trim() || null,
      credit_currency: raw.credit_limit.trim() ? raw.credit_currency.trim().toUpperCase() : null,
      payment_terms_code: raw.payment_terms_code.trim() || null,
      delivery_terms_code: raw.delivery_terms_code.trim() || null,
    };

    this.savingAccount.set(true);
    this.errorMessage.set(null);
    this.successMessage.set(null);

    this.api.create(input).subscribe({
      next: ({ data }) => {
        if (this.session.activeTenant()?.id !== tenantId) return;
        this.savingAccount.set(false);
        this.showCreateForm.set(false);
        this.accountForm.reset({
          customer_code: '',
          account_type: 'BUSINESS',
          legal_name: '',
          display_name: '',
          external_reference: '',
          tax_identifier: '',
          country_code: 'ET',
          default_currency: 'ETB',
          credit_limit: '',
          credit_currency: 'ETB',
          payment_terms_code: '',
          delivery_terms_code: '',
        });
        this.successMessage.set('Customer account created as DRAFT. Add the primary contact and registered/billing address before requesting activation.');
        this.loadAccounts(tenantId);
        this.loadAccount(data.id, tenantId);
      },
      error: (error: HttpErrorResponse) => {
        if (this.session.activeTenant()?.id !== tenantId) return;
        this.savingAccount.set(false);
        this.errorMessage.set(this.describeError(error, 'The customer account could not be created.'));
      },
    });
  }

  selectAccount(account: CustomerAccount): void {
    const tenantId = this.session.activeTenant()?.id;
    if (tenantId) this.loadAccount(account.id, tenantId);
  }

  loadAccount(customerAccountId: string, tenantId = this.session.activeTenant()?.id ?? ''): void {
    if (!tenantId) return;

    const requestId = ++this.detailRequestSequence;
    this.loadingDetail.set(true);
    this.errorMessage.set(null);
    this.selected.set(null);
    this.showContactForm.set(false);
    this.showAddressForm.set(false);
    this.showTransitionForm.set(false);

    this.api.show(customerAccountId).subscribe({
      next: ({ data }) => {
        if (
          requestId !== this.detailRequestSequence ||
          this.session.activeTenant()?.id !== tenantId
        ) return;
        this.selected.set(data);
        this.loadingDetail.set(false);
      },
      error: (error: HttpErrorResponse) => {
        if (
          requestId !== this.detailRequestSequence ||
          this.session.activeTenant()?.id !== tenantId
        ) return;
        this.loadingDetail.set(false);
        this.errorMessage.set(this.describeError(error, 'Customer details could not be loaded for this tenant.'));
      },
    });
  }

  addContact(): void {
    const account = this.selected()?.account;
    const tenantId = this.session.activeTenant()?.id;
    if (!account || !tenantId || this.contactForm.invalid || this.savingContact()) {
      this.contactForm.markAllAsTouched();
      return;
    }

    const raw = this.contactForm.getRawValue();
    if (!raw.email.trim() && !raw.phone_e164.trim()) {
      this.errorMessage.set('Enter at least one contact method: email or an E.164 phone number.');
      return;
    }

    const input: CustomerContactInput = {
      contact_code: raw.contact_code.trim().toUpperCase(),
      contact_type: raw.contact_type,
      contact_name: raw.contact_name.trim(),
      job_title: raw.job_title.trim() || null,
      email: raw.email.trim().toLowerCase() || null,
      phone_e164: raw.phone_e164.trim() || null,
      preferred_language: raw.preferred_language.trim() || null,
      is_primary: raw.is_primary,
    };

    this.savingContact.set(true);
    this.errorMessage.set(null);
    this.api.addContact(account.id, input).subscribe({
      next: () => {
        if (this.session.activeTenant()?.id !== tenantId) return;
        this.savingContact.set(false);
        this.showContactForm.set(false);
        this.contactForm.reset({
          contact_code: '',
          contact_type: 'GENERAL',
          contact_name: '',
          job_title: '',
          email: '',
          phone_e164: '',
          preferred_language: 'en',
          is_primary: false,
        });
        this.successMessage.set('Customer contact recorded.');
        this.loadAccount(account.id, tenantId);
      },
      error: (error: HttpErrorResponse) => {
        if (this.session.activeTenant()?.id !== tenantId) return;
        this.savingContact.set(false);
        this.errorMessage.set(this.describeError(error, 'The customer contact could not be saved.'));
      },
    });
  }

  addAddress(): void {
    const account = this.selected()?.account;
    const tenantId = this.session.activeTenant()?.id;
    if (!account || !tenantId || this.addressForm.invalid || this.savingAddress()) {
      this.addressForm.markAllAsTouched();
      return;
    }

    const raw = this.addressForm.getRawValue();
    const input: CustomerAddressInput = {
      address_code: raw.address_code.trim().toUpperCase(),
      address_type: raw.address_type,
      address_name: raw.address_name.trim() || null,
      address_line1: raw.address_line1.trim(),
      address_line2: raw.address_line2.trim() || null,
      city: raw.city.trim(),
      region: raw.region.trim() || null,
      postal_code: raw.postal_code.trim() || null,
      country_code: raw.country_code.trim().toUpperCase(),
      is_default: raw.is_default,
    };

    this.savingAddress.set(true);
    this.errorMessage.set(null);
    this.api.addAddress(account.id, input).subscribe({
      next: () => {
        if (this.session.activeTenant()?.id !== tenantId) return;
        this.savingAddress.set(false);
        this.showAddressForm.set(false);
        this.addressForm.reset({
          address_code: '',
          address_type: 'BILL_TO',
          address_name: '',
          address_line1: '',
          address_line2: '',
          city: '',
          region: '',
          postal_code: '',
          country_code: 'ET',
          is_default: false,
        });
        this.successMessage.set('Customer address recorded.');
        this.loadAccount(account.id, tenantId);
      },
      error: (error: HttpErrorResponse) => {
        if (this.session.activeTenant()?.id !== tenantId) return;
        this.savingAddress.set(false);
        this.errorMessage.set(this.describeError(error, 'The customer address could not be saved.'));
      },
    });
  }

  activateAccount(): void {
    const account = this.selected()?.account;
    const tenantId = this.session.activeTenant()?.id;
    if (!account || !tenantId || this.activationForm.invalid || this.savingTransition()) {
      this.activationForm.markAllAsTouched();
      return;
    }

    this.savingTransition.set(true);
    this.errorMessage.set(null);
    this.api.activate(account.id, this.activationForm.getRawValue().reason.trim()).subscribe({
      next: () => {
        if (this.session.activeTenant()?.id !== tenantId) return;
        this.savingTransition.set(false);
        this.activationForm.reset({ reason: '' });
        this.successMessage.set('Customer account activated. Its onboarding evidence and activation actor are retained.');
        this.loadAccount(account.id, tenantId);
        this.loadAccounts(tenantId);
      },
      error: (error: HttpErrorResponse) => {
        if (this.session.activeTenant()?.id !== tenantId) return;
        this.savingTransition.set(false);
        this.errorMessage.set(this.describeError(error, 'Customer activation could not be completed.'));
      },
    });
  }

  changeAccountStatus(): void {
    const account = this.selected()?.account;
    const tenantId = this.session.activeTenant()?.id;
    if (!account || !tenantId || this.statusForm.invalid || this.savingTransition()) {
      this.statusForm.markAllAsTouched();
      return;
    }

    const { status, reason } = this.statusForm.getRawValue();
    this.savingTransition.set(true);
    this.errorMessage.set(null);
    this.api.changeStatus(account.id, status, reason.trim()).subscribe({
      next: () => {
        if (this.session.activeTenant()?.id !== tenantId) return;
        this.savingTransition.set(false);
        this.statusForm.reset({ status: 'SUSPENDED', reason: '' });
        this.showTransitionForm.set(false);
        this.successMessage.set('Customer account status updated and audited.');
        this.loadAccount(account.id, tenantId);
        this.loadAccounts(tenantId);
      },
      error: (error: HttpErrorResponse) => {
        if (this.session.activeTenant()?.id !== tenantId) return;
        this.savingTransition.set(false);
        this.errorMessage.set(this.describeError(error, 'Customer status could not be changed.'));
      },
    });
  }

  private describeError(error: HttpErrorResponse, fallback: string): string {
    if (error.status === 401) return 'Your session is no longer active. Sign in again to continue.';
    if (error.status === 403) return 'Your tenant role or customer resource scope does not permit this action.';
    if (error.status === 404) return 'The customer account is not available in the selected tenant.';
    if (error.status === 422) {
      const errors = error.error?.errors as Record<string, string[]> | undefined;
      return Object.values(errors ?? {}).flat()[0] ?? 'Review the supplied customer details and try again.';
    }
    return fallback;
  }
}
