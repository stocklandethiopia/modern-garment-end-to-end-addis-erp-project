import { signal } from '@angular/core';
import { TestBed } from '@angular/core/testing';
import { afterEach, beforeEach, describe, expect, it } from 'vitest';

import { AuthSessionService, TenantMembership } from '../auth/auth-session.service';
import { EthiopiaLocaleService } from './ethiopia-locale.service';

describe('EthiopiaLocaleService', () => {
  let service: EthiopiaLocaleService;
  let activeTenant: ReturnType<typeof signal<TenantMembership | null>>;

  beforeEach(() => {
    activeTenant = signal<TenantMembership | null>({
      id: 'tenant-1',
      code: 'ET-ERP',
      name: 'Ethiopia tenant',
      locale: 'en',
      timezone: 'Africa/Addis_Ababa',
      membership_role: 'OWNER',
    });

    TestBed.configureTestingModule({
      providers: [
        { provide: AuthSessionService, useValue: { activeTenant: activeTenant.asReadonly() } },
      ],
    });
    service = TestBed.inject(EthiopiaLocaleService);
  });

  afterEach(() => TestBed.resetTestingModule());

  it('uses the authenticated tenant locale and IANA time zone with Ethiopia defaults', () => {
    expect(service.profile).toEqual({
      language: 'en',
      locale: 'en-ET',
      timeZone: 'Africa/Addis_Ababa',
      defaultCurrency: 'ETB',
    });

    activeTenant.set({
      id: 'tenant-2',
      code: 'ET-AM',
      name: 'Amharic tenant',
      locale: 'am',
      timezone: 'Africa/Addis_Ababa',
      membership_role: 'ADMIN',
    });

    expect(service.profile.language).toBe('am');
    expect(service.profile.locale).toBe('am-ET');
    expect(service.message('countryName')).toBe('ኢትዮጵያ');
  });

  it('formats Gregorian and Ethiopian dates side by side in English and Amharic', () => {
    expect(service.formatDate('2026-12-02', 'ethiopic')).toContain('Hidar');
    expect(service.formatDateBothCalendars('2026-12-02')).toContain('Hidar');

    activeTenant.update((tenant) => tenant ? { ...tenant, locale: 'am' } : tenant);
    expect(service.formatDate('2026-12-02', 'ethiopic')).toContain('ህዳር');
    expect(service.formatDateBothCalendars('2026-12-02')).toContain('·');
  });

  it('formats timestamps using the tenant IANA time zone', () => {
    const formatted = service.formatTimestamp('2026-12-01T21:30:00.000Z');
    expect(formatted).toContain('2026');
    expect(formatted).toMatch(/Dec|12/);
  });

  it('uses the tenant zone when deriving a date-input value', () => {
    expect(service.toDateInputValue(new Date('2026-12-01T21:30:00.000Z'))).toBe('2026-12-02');
  });

  it('converts datetime-local values to UTC and back using Africa/Addis_Ababa', () => {
    const utc = service.tenantLocalDateTimeToUtc('2026-12-02T00:30');
    expect(utc).toBe('2026-12-01T21:30:00.000Z');
    expect(service.utcTimestampToTenantLocalDateTime(utc)).toBe('2026-12-02T00:30');
  });

  it('rejects non-existent and ambiguous daylight-saving wall-clock times', () => {
    activeTenant.update((tenant) => tenant ? { ...tenant, timezone: 'America/New_York' } : tenant);
    expect(() => service.tenantLocalDateTimeToUtc('2026-03-08T02:30')).toThrow(/does not exist/);
    expect(() => service.tenantLocalDateTimeToUtc('2026-11-01T01:30')).toThrow(/ambiguous/);
  });

  it('formats ETB and alternate ISO currencies with explicit currency codes', () => {
    expect(service.formatCurrency(1250.5)).toContain('ETB');
    expect(service.formatCurrency(100, 'USD')).toContain('USD');
    expect(service.formatNumber(1234.567, 2)).toContain('1');
  });

  it('renders configurable Gregorian and Ethiopian document-number tokens', () => {
    expect(service.formatDocumentNumber({
      pattern: 'INV-{YYYY}-{ECYYYY}-{SEQ:5}',
      sequence: 42,
      gregorianDate: '2026-12-02',
    })).toBe('INV-2026-2019-00042');
  });

  it('formats local address fields in English and Amharic without losing Unicode', () => {
    const address = {
      houseNumber: '14',
      street: 'Bole Road',
      kebele: '03',
      woreda: '05',
      subCity: 'Bole',
      city: 'Addis Ababa',
      region: 'Addis Ababa',
    };

    expect(service.formatAddress(address)).toContain('Kebele 03');
    activeTenant.update((tenant) => tenant ? { ...tenant, locale: 'am' } : tenant);
    expect(service.formatAddress(address)).toContain('ቀበሌ 03');
    expect(service.formatAddress({ street: 'መንገድ', country: 'ኢትዮጵያ' })).toBe('መንገድ, ኢትዮጵያ');
  });

  it('rejects malformed dates, timestamps, document patterns and unsafe sequences', () => {
    expect(() => service.formatTimestamp('not-a-time')).toThrow(RangeError);
    expect(() => service.formatDate('2026-02-30', 'ethiopic')).toThrow(RangeError);
    expect(() => service.formatDate('2026-02-30', 'gregory')).toThrow(RangeError);
    expect(() => service.formatDocumentNumber({
      pattern: 'INV-{UNKNOWN}',
      sequence: 1,
      gregorianDate: '2026-12-02',
    })).toThrow(RangeError);
    expect(() => service.formatDocumentNumber({
      pattern: 'INV-{SEQ:21}',
      sequence: 1,
      gregorianDate: '2026-12-02',
    })).toThrow(RangeError);
  });

  it('fails visibly when the tenant time-zone setting is invalid', () => {
    activeTenant.update((tenant) => tenant ? { ...tenant, timezone: 'Invalid/Timezone' } : tenant);
    expect(() => service.formatTimestamp('2026-12-02T00:00:00Z')).toThrow(RangeError);
  });
});
