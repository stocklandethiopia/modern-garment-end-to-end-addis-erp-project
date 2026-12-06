import { signal } from '@angular/core';
import { TestBed } from '@angular/core/testing';
import { afterEach, beforeEach, describe, expect, it } from 'vitest';

import { AuthSessionService, TenantMembership } from '../auth/auth-session.service';
import { TenantCurrencyPipe, TenantDatePipe, TenantNumberPipe, TenantTimestampPipe } from './tenant-format.pipes';
import { EthiopiaLocaleService } from './ethiopia-locale.service';

describe('tenant-aware localization pipes', () => {
  let activeTenant: ReturnType<typeof signal<TenantMembership | null>>;
  let date: TenantDatePipe;
  let timestamp: TenantTimestampPipe;
  let number: TenantNumberPipe;
  let currency: TenantCurrencyPipe;

  beforeEach(() => {
    activeTenant = signal<TenantMembership | null>({
      id: 'tenant-en',
      code: 'ET-EN',
      name: 'English Ethiopia tenant',
      locale: 'en',
      timezone: 'Africa/Addis_Ababa',
      membership_role: 'OWNER',
    });

    TestBed.configureTestingModule({
      providers: [
        { provide: AuthSessionService, useValue: { activeTenant: activeTenant.asReadonly() } },
        TenantDatePipe,
        TenantTimestampPipe,
        TenantNumberPipe,
        TenantCurrencyPipe,
      ],
    });

    date = TestBed.inject(TenantDatePipe);
    timestamp = TestBed.inject(TenantTimestampPipe);
    number = TestBed.inject(TenantNumberPipe);
    currency = TestBed.inject(TenantCurrencyPipe);
  });

  afterEach(() => TestBed.resetTestingModule());

  it('renders canonical date-only values in Gregorian and Ethiopian tenant calendars', () => {
    expect(date.transform('2026-12-02')).toContain('December');
    expect(date.transform('2026-12-02', 'ethiopic')).toContain('Hidar');
    expect(date.transform('2026-12-02', 'both')).toContain('Hidar');

    activeTenant.update((tenant) => tenant ? { ...tenant, locale: 'am' } : tenant);
    expect(date.transform('2026-12-02', 'ethiopic')).toContain('ህዳር');
  });

  it('renders persisted UTC instants using the active tenant IANA time zone', () => {
    expect(timestamp.transform('2026-12-01T21:30:00.000Z')).toContain('Dec');

    activeTenant.update((tenant) => tenant ? { ...tenant, timezone: 'America/New_York' } : tenant);
    const newYork = timestamp.transform('2026-12-01T21:30:00.000Z');
    expect(newYork).toContain('Dec');
    expect(newYork).not.toBe(timestamp.transform('2026-12-01T21:30:00.000Z',));
  });

  it('formats numbers and currencies using tenant language and ISO currency codes', () => {
    const englishNumber = number.transform(1234.5, 2);
    const englishCurrency = currency.transform(1234.5);
    expect(englishNumber).toContain('1');
    expect(englishCurrency).toContain('ETB');
    expect(currency.transform(100, 'USD')).toContain('USD');

    activeTenant.update((tenant) => tenant ? { ...tenant, locale: 'am' } : tenant);
    expect(number.transform(1234.5, 2)).not.toBe(englishNumber);
    expect(currency.transform(1234.5)).toContain('ETB');
  });

  it('handles absent and malformed display values without crashing workbench templates', () => {
    expect(date.transform(null)).toBe('—');
    expect(date.transform('not-a-date')).toBe('—');
    expect(timestamp.transform(undefined)).toBe('—');
    expect(timestamp.transform('not-a-timestamp')).toBe('—');
    expect(number.transform(Number.NaN)).toBe('—');
    expect(currency.transform(Number.POSITIVE_INFINITY)).toBe('—');
  });
});
