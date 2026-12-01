import { describe, expect, it } from 'vitest';

import {
  ethiopianDateToGregorianIso,
  ethiopianIsoToGregorianIso,
  gregorianIsoToEthiopianDate,
  gregorianIsoToEthiopianIso,
  isEthiopianLeapYear,
} from './ethiopian-calendar';

describe('Ethiopian calendar conversion', () => {
  it('converts known Ethiopian new-year boundaries in both directions', () => {
    expect(gregorianIsoToEthiopianDate('2023-09-11')).toEqual({ year: 2015, month: 13, day: 6 });
    expect(gregorianIsoToEthiopianDate('2023-09-12')).toEqual({ year: 2016, month: 1, day: 1 });
    expect(gregorianIsoToEthiopianDate('2026-09-11')).toEqual({ year: 2019, month: 1, day: 1 });
    expect(ethiopianDateToGregorianIso({ year: 2015, month: 13, day: 6 })).toBe('2023-09-11');
    expect(ethiopianDateToGregorianIso({ year: 2016, month: 1, day: 1 })).toBe('2023-09-12');
    expect(ethiopianDateToGregorianIso({ year: 2019, month: 1, day: 1 })).toBe('2026-09-11');
    expect(ethiopianIsoToGregorianIso('2019-03-23')).toBe('2026-12-02');
    expect(gregorianIsoToEthiopianIso('2026-12-02')).toBe('2019-03-23');
  });

  it('round-trips Gregorian dates across the year, twelve months and Pagume', () => {
    const dates = [
      '2022-01-01',
      '2023-09-11',
      '2023-09-12',
      '2024-02-29',
      '2026-12-02',
      '2027-09-11',
      '2030-09-11',
    ];

    for (const value of dates) {
      expect(ethiopianDateToGregorianIso(gregorianIsoToEthiopianDate(value))).toBe(value);
    }
  });

  it('applies the four-year leap-year rule to Pagume', () => {
    expect(isEthiopianLeapYear(2015)).toBe(true);
    expect(isEthiopianLeapYear(2016)).toBe(false);
    expect(isEthiopianLeapYear(2019)).toBe(true);
    expect(ethiopianDateToGregorianIso({ year: 2019, month: 13, day: 6 })).toBe('2027-09-11');
    expect(() => ethiopianDateToGregorianIso({ year: 2016, month: 13, day: 6 })).toThrow(RangeError);
    expect(() => ethiopianDateToGregorianIso({ year: 2019, month: 13, day: 7 })).toThrow(RangeError);
  });

  it('rejects malformed and impossible dates', () => {
    expect(() => gregorianIsoToEthiopianDate('2026-2-02')).toThrow(RangeError);
    expect(() => gregorianIsoToEthiopianDate('2025-02-29')).toThrow(RangeError);
    expect(() => gregorianIsoToEthiopianDate('0007-01-01')).toThrow(RangeError);
    expect(() => ethiopianDateToGregorianIso({ year: 2019, month: 14, day: 1 })).toThrow(RangeError);
    expect(() => ethiopianDateToGregorianIso({ year: 2019, month: 12, day: 31 })).toThrow(RangeError);
  });
});
