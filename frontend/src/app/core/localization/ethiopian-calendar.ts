export interface EthiopianCalendarDate {
  year: number;
  month: number;
  day: number;
}

export interface GregorianCalendarDate {
  year: number;
  month: number;
  day: number;
}

const ETHIOPIAN_EPOCH_JDN = 1_724_221;

function isGregorianLeapYear(year: number): boolean {
  return year % 4 === 0 && (year % 100 !== 0 || year % 400 === 0);
}

function parseGregorianIsoDate(value: string): GregorianCalendarDate {
  const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value);
  if (!match) {
    throw new RangeError('Date must use the canonical YYYY-MM-DD format.');
  }

  const year = Number(match[1] ?? '');
  const month = Number(match[2] ?? '');
  const day = Number(match[3] ?? '');
  if (!Number.isInteger(year) || year < 1 || year > 9999 || month < 1 || month > 12) {
    throw new RangeError('Gregorian date is outside the supported calendar range.');
  }

  const monthDays = [31, isGregorianLeapYear(year) ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
  const maximumDay = monthDays[month - 1] ?? 0;
  if (!Number.isInteger(day) || day < 1 || day > maximumDay) {
    throw new RangeError('Gregorian day is not valid for the selected month.');
  }

  return { year, month, day };
}

function gregorianToJulianDayNumber(date: GregorianCalendarDate): number {
  const adjustedYear = date.year + 4800 - Math.floor((14 - date.month) / 12);
  const adjustedMonth = date.month + 12 * Math.floor((14 - date.month) / 12) - 3;

  return date.day
    + Math.floor((153 * adjustedMonth + 2) / 5)
    + 365 * adjustedYear
    + Math.floor(adjustedYear / 4)
    - Math.floor(adjustedYear / 100)
    + Math.floor(adjustedYear / 400)
    - 32045;
}

function julianDayNumberToGregorian(julianDayNumber: number): GregorianCalendarDate {
  const a = julianDayNumber + 32044;
  const b = Math.floor((4 * a + 3) / 146097);
  const c = a - Math.floor((146097 * b) / 4);
  const d = Math.floor((4 * c + 3) / 1461);
  const e = c - Math.floor((1461 * d) / 4);
  const m = Math.floor((5 * e + 2) / 153);

  const day = e - Math.floor((153 * m + 2) / 5) + 1;
  const month = m + 3 - 12 * Math.floor(m / 10);
  const year = 100 * b + d - 4800 + Math.floor(m / 10);

  return { year, month, day };
}

function daysBeforeEthiopianYear(year: number): number {
  return 365 * (year - 1) + Math.floor(year / 4);
}

export function isEthiopianLeapYear(year: number): boolean {
  return Number.isSafeInteger(year) && year >= 1 && year <= 9999 && year % 4 === 3;
}

export function gregorianIsoToEthiopianDate(value: string): EthiopianCalendarDate {
  const gregorian = parseGregorianIsoDate(value);
  const elapsedDays = gregorianToJulianDayNumber(gregorian) - ETHIOPIAN_EPOCH_JDN;
  if (elapsedDays < 0) {
    throw new RangeError('Dates before the Ethiopian Amete Mihret epoch are not supported.');
  }

  const year = Math.floor((4 * elapsedDays + 1463) / 1461);
  const dayOfYear = elapsedDays - daysBeforeEthiopianYear(year);

  return {
    year,
    month: Math.floor(dayOfYear / 30) + 1,
    day: (dayOfYear % 30) + 1,
  };
}

export function ethiopianDateToGregorianIso(date: EthiopianCalendarDate): string {
  if (!Number.isSafeInteger(date.year) || date.year < 1 || date.year > 9999) {
    throw new RangeError('Ethiopian year must be an integer from 1 through 9999.');
  }
  if (!Number.isSafeInteger(date.month) || date.month < 1 || date.month > 13) {
    throw new RangeError('Ethiopian month must be an integer from 1 through 13.');
  }

  const maximumDay = date.month === 13 ? (isEthiopianLeapYear(date.year) ? 6 : 5) : 30;
  if (!Number.isSafeInteger(date.day) || date.day < 1 || date.day > maximumDay) {
    throw new RangeError('Ethiopian day is not valid for the selected month and year.');
  }

  const elapsedDays = daysBeforeEthiopianYear(date.year) + 30 * (date.month - 1) + date.day - 1;
  const gregorian = julianDayNumberToGregorian(ETHIOPIAN_EPOCH_JDN + elapsedDays);

  return String(gregorian.year).padStart(4, '0')
    + '-' + String(gregorian.month).padStart(2, '0')
    + '-' + String(gregorian.day).padStart(2, '0');
}

export function ethiopianIsoToGregorianIso(value: string): string {
  const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(value);
  if (!match) {
    throw new RangeError('Ethiopian date must use YYYY-MM-DD format.');
  }

  return ethiopianDateToGregorianIso({
    year: Number(match[1] ?? ''),
    month: Number(match[2] ?? ''),
    day: Number(match[3] ?? ''),
  });
}

export function gregorianIsoToEthiopianIso(value: string): string {
  const date = gregorianIsoToEthiopianDate(value);
  return String(date.year).padStart(4, '0')
    + '-' + String(date.month).padStart(2, '0')
    + '-' + String(date.day).padStart(2, '0');
}
