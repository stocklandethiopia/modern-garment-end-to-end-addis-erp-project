export function toLocalDateInputValue(date: Date = new Date()): string {
  if (Number.isNaN(date.getTime())) {
    throw new RangeError('Date input value requires a valid Date.');
  }

  const year = date.getFullYear();
  const month = String(date.getMonth() + 1).padStart(2, '0');
  const day = String(date.getDate()).padStart(2, '0');

  return String(year).padStart(4, '0') + '-' + month + '-' + day;
}

/** Convert an instant to a Gregorian date in a tenant's configured IANA time zone. */
export function toTenantDateInputValue(
  date: Date = new Date(),
  timeZone = 'Africa/Addis_Ababa',
): string {
  if (Number.isNaN(date.getTime())) {
    throw new RangeError('Tenant date input value requires a valid Date.');
  }

  const parts = new Intl.DateTimeFormat('en-US-u-nu-latn', {
    day: '2-digit',
    month: '2-digit',
    timeZone,
    year: 'numeric',
  }).formatToParts(date);
  const year = parts.find((part) => part.type === 'year')?.value;
  const month = parts.find((part) => part.type === 'month')?.value;
  const day = parts.find((part) => part.type === 'day')?.value;

  if (!year || !month || !day) {
    throw new RangeError('Tenant time zone did not produce a complete Gregorian date.');
  }

  return year.padStart(4, '0') + '-' + month.padStart(2, '0') + '-' + day.padStart(2, '0');
}
