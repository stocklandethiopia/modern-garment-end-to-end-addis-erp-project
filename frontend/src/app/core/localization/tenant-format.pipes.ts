import { Pipe, PipeTransform, inject } from '@angular/core';

import { EthiopiaDisplayCalendar, EthiopiaLocaleService } from './ethiopia-locale.service';

/**
 * Tenant-aware date-only rendering. API dates are canonical Gregorian
 * YYYY-MM-DD values; the active tenant decides how those dates are displayed.
 */
@Pipe({
  name: 'tenantDate',
  standalone: true,
  pure: false,
})
export class TenantDatePipe implements PipeTransform {
  private readonly locale = inject(EthiopiaLocaleService);

  transform(
    value: string | null | undefined,
    calendar: EthiopiaDisplayCalendar | 'both' = 'gregory',
  ): string {
    if (!value) return '—';

    try {
      return calendar === 'both'
        ? this.locale.formatDateBothCalendars(value)
        : this.locale.formatDate(value, calendar);
    } catch {
      return '—';
    }
  }
}

/** Tenant IANA-zone timestamp rendering for persisted UTC instants. */
@Pipe({
  name: 'tenantTimestamp',
  standalone: true,
  pure: false,
})
export class TenantTimestampPipe implements PipeTransform {
  private readonly locale = inject(EthiopiaLocaleService);

  transform(value: string | Date | number | null | undefined): string {
    if (value === null || value === undefined || value === '') return '—';

    try {
      return this.locale.formatTimestamp(value);
    } catch {
      return '—';
    }
  }
}

function finiteDecimal(value: string | number): number | null {
  if (typeof value === 'number') return Number.isFinite(value) ? value : null;

  const normalized = value.trim();
  if (!/^[+-]?(?:[0-9]+(?:[.][0-9]*)?|[.][0-9]+)$/.test(normalized)) return null;

  const parsed = Number(normalized);
  return Number.isFinite(parsed) ? parsed : null;
}

/** Tenant-language number formatting without changing the stored numeric value. */
@Pipe({
  name: 'tenantNumber',
  standalone: true,
  pure: false,
})
export class TenantNumberPipe implements PipeTransform {
  private readonly locale = inject(EthiopiaLocaleService);

  transform(value: string | number | null | undefined, maximumFractionDigits = 2): string {
    if (value === null || value === undefined) return '—';
    const parsed = finiteDecimal(value);
    if (parsed === null) return '—';

    try {
      return this.locale.formatNumber(parsed, maximumFractionDigits);
    } catch {
      return '—';
    }
  }
}

/** Tenant-language currency display; no exchange-rate conversion is performed. */
@Pipe({
  name: 'tenantCurrency',
  standalone: true,
  pure: false,
})
export class TenantCurrencyPipe implements PipeTransform {
  private readonly locale = inject(EthiopiaLocaleService);

  transform(value: string | number | null | undefined, currency?: string): string {
    if (value === null || value === undefined) return '—';
    const parsed = finiteDecimal(value);
    if (parsed === null) return '—';

    try {
      return currency
        ? this.locale.formatCurrency(parsed, currency)
        : this.locale.formatCurrency(parsed);
    } catch {
      return '—';
    }
  }
}
