import { Injectable, inject } from '@angular/core';

import { AuthSessionService } from '../auth/auth-session.service';
import { toTenantDateInputValue } from '../date-input';
import {
  EthiopianCalendarDate,
  ethiopianDateToGregorianIso,
  gregorianIsoToEthiopianDate,
} from './ethiopian-calendar';

export type EthiopiaDisplayCalendar = 'gregory' | 'ethiopic';
export type EthiopiaLanguage = 'en' | 'am';

export interface EthiopiaLocaleProfile {
  language: EthiopiaLanguage;
  locale: 'en-ET' | 'am-ET';
  timeZone: string;
  defaultCurrency: 'ETB';
}

export interface EthiopiaAddress {
  houseNumber?: string | null;
  street?: string | null;
  kebele?: string | null;
  woreda?: string | null;
  subCity?: string | null;
  city?: string | null;
  zone?: string | null;
  region?: string | null;
  postalCode?: string | null;
  country?: string | null;
}

interface CalendarDateTimeParts {
  year: number;
  month: number;
  day: number;
  hour: number;
  minute: number;
  second: number;
}

const MONTH_NAMES: Record<EthiopiaLanguage, readonly string[]> = {
  en: [
    'Meskerem', 'Tikimt', 'Hidar', 'Tahsas', 'Tir', 'Yekatit', 'Megabit',
    'Miyazya', 'Ginbot', 'Sene', 'Hamle', 'Nehase', 'Pagume',
  ],
  am: [
    'መስከረም', 'ጥቅምት', 'ህዳር', 'ታኅሣሥ', 'ጥር', 'የካቲት', 'መጋቢት',
    'ሚያዝያ', 'ግንቦት', 'ሰኔ', 'ሐምሌ', 'ነሐሴ', 'ጳጉሜን',
  ],
};

const MESSAGES = {
  en: {
    countryName: 'Ethiopia',
    currencyName: 'Ethiopian birr',
    gregorianCalendar: 'Gregorian calendar',
    ethiopianCalendar: 'Ethiopian calendar',
    canonicalDateHint: 'The system stores this date as canonical Gregorian YYYY-MM-DD.',
    invalidEthiopianDate: 'Enter a valid Ethiopian date as YYYY-MM-DD.',
    canonicalDateTimeHint: 'Displayed in the tenant time zone; saved as a UTC instant.',
    invalidTenantDateTime: 'Enter a valid tenant-local date and time. Non-existent or repeated clock times must be changed.',
    houseNumber: 'House',
    kebele: 'Kebele',
    woreda: 'Woreda',
    subCity: 'Sub-city',
    city: 'City',
    zone: 'Zone',
    region: 'Region',
    postalCode: 'Postal code',
  },
  am: {
    countryName: 'ኢትዮጵያ',
    currencyName: 'የኢትዮጵያ ብር',
    gregorianCalendar: 'የጎርጎርዮሳዊ ቀን አቆጣጠር',
    ethiopianCalendar: 'የኢትዮጵያ ዘመን አቆጣጠር',
    canonicalDateHint: 'ስርዓቱ ቀኑን በመደበኛው የጎርጎርዮሳዊ YYYY-MM-DD ቅርጽ ያስቀምጣል።',
    invalidEthiopianDate: 'ትክክለኛ የኢትዮጵያ ቀንን በ YYYY-MM-DD ቅርጸት ያስገቡ።',
    canonicalDateTimeHint: 'በተጠቃሚው የጊዜ ክልል ይታያል፤ እንደ UTC ጊዜ ይቀመጣል።',
    invalidTenantDateTime: 'ትክክለኛ የአካባቢ ቀንና ሰዓት ያስገቡ። የማይኖር ወይም ሁለት ጊዜ የሚደገም ሰዓት መቀየር አለበት።',
    houseNumber: 'ቤት ቁጥር',
    kebele: 'ቀበሌ',
    woreda: 'ወረዳ',
    subCity: 'ክፍለ ከተማ',
    city: 'ከተማ',
    zone: 'ዞን',
    region: 'ክልል',
    postalCode: 'የፖስታ ቁጥር',
  },
} as const;

export interface DocumentNumberOptions {
  pattern: string;
  sequence: number;
  gregorianDate: string;
}

function dateTimePartsAt(value: Date, timeZone: string): CalendarDateTimeParts {
  const parts = new Intl.DateTimeFormat('en-US-u-ca-gregory-nu-latn', {
    timeZone,
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
    second: '2-digit',
    hourCycle: 'h23',
  }).formatToParts(value);
  const part = (type: Intl.DateTimeFormatPartTypes): number => {
    const raw = parts.find((item) => item.type === type)?.value;
    if (!raw || !/^\d+$/.test(raw)) {
      throw new RangeError('The configured time zone did not produce complete date-time fields.');
    }
    return Number(raw);
  };

  return {
    year: part('year'),
    month: part('month'),
    day: part('day'),
    hour: part('hour'),
    minute: part('minute'),
    second: part('second'),
  };
}

function sameDateTimeParts(left: CalendarDateTimeParts, right: CalendarDateTimeParts): boolean {
  return left.year === right.year && left.month === right.month && left.day === right.day
    && left.hour === right.hour && left.minute === right.minute && left.second === right.second;
}

function pad(value: number, width = 2): string {
  return String(value).padStart(width, '0');
}

@Injectable({ providedIn: 'root' })
export class EthiopiaLocaleService {
  private readonly session = inject(AuthSessionService);

  get profile(): EthiopiaLocaleProfile {
    const tenant = this.session.activeTenant();
    const language: EthiopiaLanguage = tenant?.locale?.toLowerCase().startsWith('am') ? 'am' : 'en';
    const timeZone = tenant?.timezone?.trim() || 'Africa/Addis_Ababa';

    // Validate tenant configuration explicitly; do not substitute a fixed UTC offset.
    new Intl.DateTimeFormat('en', { timeZone });

    return {
      language,
      locale: language === 'am' ? 'am-ET' : 'en-ET',
      timeZone,
      defaultCurrency: 'ETB',
    };
  }

  message(key: keyof typeof MESSAGES.en): string {
    return MESSAGES[this.profile.language][key];
  }

  ethiopianDate(value: string): EthiopianCalendarDate {
    return gregorianIsoToEthiopianDate(value);
  }

  gregorianDate(value: EthiopianCalendarDate): string {
    return ethiopianDateToGregorianIso(value);
  }

  formatDate(value: string, calendar: EthiopiaDisplayCalendar = 'gregory'): string {
    const profile = this.profile;
    const ethiopian = gregorianIsoToEthiopianDate(value);

    if (calendar === 'ethiopic') {
      const monthName = MONTH_NAMES[profile.language][ethiopian.month - 1];
      const day = new Intl.NumberFormat(profile.locale, { useGrouping: false }).format(ethiopian.day);
      const year = new Intl.NumberFormat(profile.locale, { useGrouping: false }).format(ethiopian.year);
      return day + ' ' + monthName + ' ' + year;
    }

    const [year, month, day] = value.split('-').map(Number);
    const date = new Date(Date.UTC(year ?? 0, (month ?? 1) - 1, day ?? 1, 12, 0, 0));

    return new Intl.DateTimeFormat(profile.locale, {
      calendar: 'gregory',
      day: 'numeric',
      month: 'long',
      timeZone: 'UTC',
      year: 'numeric',
    }).format(date);
  }

  formatDateBothCalendars(value: string): string {
    return this.formatDate(value, 'gregory') + ' · ' + this.formatDate(value, 'ethiopic');
  }

  formatTimestamp(value: string | Date | number): string {
    const date = value instanceof Date ? value : new Date(value);
    if (Number.isNaN(date.getTime())) {
      throw new RangeError('Timestamp must be a valid date, number or ISO timestamp.');
    }

    const profile = this.profile;
    return new Intl.DateTimeFormat(profile.locale, {
      dateStyle: 'medium',
      timeStyle: 'short',
      timeZone: profile.timeZone,
    }).format(date);
  }

  /** Convert an instant into the tenant's local date for HTML date controls. */
  toDateInputValue(value: Date = new Date()): string {
    return toTenantDateInputValue(value, this.profile.timeZone);
  }

  /**
   * Convert a tenant-local datetime-local value to an unambiguous UTC instant.
   * Non-existent or repeated local wall-clock times around DST transitions are rejected.
   */
  tenantLocalDateTimeToUtc(value: string): string {
    const match = /^(\d{4})-(\d{2})-(\d{2})T(\d{2}):(\d{2})$/.exec(value);
    if (!match) {
      throw new RangeError('Local date-time must use YYYY-MM-DDTHH:mm format.');
    }

    const target: CalendarDateTimeParts = {
      year: Number(match[1] ?? ''),
      month: Number(match[2] ?? ''),
      day: Number(match[3] ?? ''),
      hour: Number(match[4] ?? ''),
      minute: Number(match[5] ?? ''),
      second: 0,
    };
    const dateOnly = value.slice(0, 10);
    gregorianIsoToEthiopianDate(dateOnly);
    if (target.hour < 0 || target.hour > 23 || target.minute < 0 || target.minute > 59) {
      throw new RangeError('Local date-time contains an invalid hour or minute.');
    }

    const timeZone = this.profile.timeZone;
    const targetAsUtc = Date.UTC(target.year, target.month - 1, target.day, target.hour, target.minute, 0);
    const offsets = new Set<number>();

    // Sample either side of the intended local time so both sides of a DST boundary are considered.
    for (let hours = -48; hours <= 48; hours += 3) {
      const instant = targetAsUtc + hours * 60 * 60 * 1000;
      const zoned = dateTimePartsAt(new Date(instant), timeZone);
      const zonedAsUtc = Date.UTC(
        zoned.year, zoned.month - 1, zoned.day, zoned.hour, zoned.minute, zoned.second,
      );
      offsets.add(Math.round((zonedAsUtc - instant) / 60_000));
    }

    const candidates = [...offsets]
      .map((offset) => targetAsUtc - offset * 60_000)
      .filter((instant) => sameDateTimeParts(dateTimePartsAt(new Date(instant), timeZone), target))
      .sort((left, right) => left - right);

    if (candidates.length === 0) {
      throw new RangeError('The selected local time does not exist in the tenant time zone.');
    }
    if (candidates.length > 1) {
      throw new RangeError('The selected local time is ambiguous in the tenant time zone; choose a different time.');
    }

    return new Date(candidates[0] ?? Number.NaN).toISOString();
  }

  /** Convert a UTC timestamp into the tenant-local value used by datetime-local controls. */
  utcTimestampToTenantLocalDateTime(value: string | Date | number): string {
    const instant = value instanceof Date ? value : new Date(value);
    if (Number.isNaN(instant.getTime())) {
      throw new RangeError('Timestamp must be a valid date, number or ISO timestamp.');
    }

    const parts = dateTimePartsAt(instant, this.profile.timeZone);
    return pad(parts.year, 4) + '-' + pad(parts.month) + '-' + pad(parts.day)
      + 'T' + pad(parts.hour) + ':' + pad(parts.minute);
  }

  formatNumber(value: number, maximumFractionDigits = 2): string {
    if (!Number.isFinite(value) || !Number.isInteger(maximumFractionDigits)
      || maximumFractionDigits < 0 || maximumFractionDigits > 20) {
      throw new RangeError('Number or fraction-digit configuration is outside the supported range.');
    }

    return new Intl.NumberFormat(this.profile.locale, {
      maximumFractionDigits,
    }).format(value);
  }

  formatCurrency(value: number, currency: string = this.profile.defaultCurrency): string {
    if (!Number.isFinite(value)) {
      throw new RangeError('Currency value must be finite.');
    }

    return new Intl.NumberFormat(this.profile.locale, {
      style: 'currency',
      currency,
      currencyDisplay: 'code',
    }).format(value);
  }

  formatDocumentNumber(options: DocumentNumberOptions): string {
    if (!options.pattern.trim() || !Number.isSafeInteger(options.sequence) || options.sequence < 1) {
      throw new RangeError('Document numbering requires a pattern and a positive integer sequence.');
    }

    const gregorianMatch = /^(\d{4})-(\d{2})-(\d{2})$/.exec(options.gregorianDate);
    if (!gregorianMatch) {
      throw new RangeError('Document date must use canonical Gregorian YYYY-MM-DD format.');
    }

    const gregorian = gregorianIsoToEthiopianDate(options.gregorianDate);
    const gregorianYear = Number(gregorianMatch[1] ?? '');
    const gregorianMonth = Number(gregorianMatch[2] ?? '');
    const gregorianDay = Number(gregorianMatch[3] ?? '');
    const tokens: Record<string, string> = {
      YYYY: pad(gregorianYear, 4),
      YY: pad(gregorianYear % 100),
      MM: pad(gregorianMonth),
      DD: pad(gregorianDay),
      ECYYYY: pad(gregorian.year, 4),
      ECMM: pad(gregorian.month),
      ECDD: pad(gregorian.day),
    };

    const formatted = options.pattern.replace(/\{(SEQ(?::(\d{1,2}))?|ECYYYY|ECMM|ECDD|YYYY|YY|MM|DD)\}/g,
      (_token, name: string, width: string | undefined) => {
        if (name.startsWith('SEQ')) {
          const sequenceWidth = width ? Number(width) : 1;
          if (sequenceWidth < 1 || sequenceWidth > 20) {
            throw new RangeError('Document sequence width must be between 1 and 20 digits.');
          }
          return String(options.sequence).padStart(sequenceWidth, '0');
        }
        return tokens[name] ?? '';
      });

    if (/\{[^}]+\}/.test(formatted)) {
      throw new RangeError('Document numbering pattern contains an unsupported token.');
    }

    return formatted;
  }

  formatAddress(address: EthiopiaAddress): string {
    const language = this.profile.language;
    const segments = [
      address.houseNumber ? MESSAGES[language].houseNumber + ' ' + address.houseNumber : '',
      address.street ?? '',
      address.kebele ? MESSAGES[language].kebele + ' ' + address.kebele : '',
      address.woreda ? MESSAGES[language].woreda + ' ' + address.woreda : '',
      address.subCity ? MESSAGES[language].subCity + ' ' + address.subCity : '',
      address.city ? MESSAGES[language].city + ' ' + address.city : '',
      address.zone ? MESSAGES[language].zone + ' ' + address.zone : '',
      address.region ? MESSAGES[language].region + ' ' + address.region : '',
      address.postalCode ? MESSAGES[language].postalCode + ' ' + address.postalCode : '',
      address.country ?? MESSAGES[language].countryName,
    ];

    return segments.map((segment) => segment.trim()).filter(Boolean).join(', ');
  }
}
