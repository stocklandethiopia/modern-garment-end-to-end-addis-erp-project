import { describe, expect, it } from 'vitest';

import { toLocalDateInputValue, toTenantDateInputValue } from './date-input';

describe('toLocalDateInputValue', () => {
  it('uses the browser local calendar date rather than the UTC date', () => {
    const date = new Date(2026, 10, 27, 1, 30, 0);

    expect(toLocalDateInputValue(date)).toBe('2026-11-27');
  });

  it('zero-pads single-digit month and day values', () => {
    const date = new Date(2026, 0, 5, 12, 0, 0);

    expect(toLocalDateInputValue(date)).toBe('2026-01-05');
  });

  it('rejects invalid Date instances', () => {
    expect(() => toLocalDateInputValue(new Date(Number.NaN))).toThrow(RangeError);
  });
});

describe('toTenantDateInputValue', () => {
  it('uses the configured tenant time zone across UTC date boundaries', () => {
    const instant = new Date('2026-12-01T21:30:00.000Z');

    expect(toTenantDateInputValue(instant, 'Africa/Addis_Ababa')).toBe('2026-12-02');
    expect(toTenantDateInputValue(instant, 'UTC')).toBe('2026-12-01');
  });

  it('rejects invalid instants and invalid IANA time zones', () => {
    expect(() => toTenantDateInputValue(new Date(Number.NaN))).toThrow(RangeError);
    expect(() => toTenantDateInputValue(new Date('2026-12-02T00:00:00Z'), 'Invalid/Timezone')).toThrow(RangeError);
  });
});
