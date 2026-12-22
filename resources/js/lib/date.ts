/** Dihitung dalam UTC supaya timezone perangkat tidak menggeser hari. */
const DAY = 86_400_000;

const format = (date: string, options: Intl.DateTimeFormatOptions): string =>
    new Intl.DateTimeFormat('id-ID', { ...options, timeZone: 'UTC' }).format(
        toDate(date),
    );

export const toDate = (date: string): Date => new Date(`${date}T00:00:00Z`);

export const toDateString = (date: Date): string =>
    date.toISOString().slice(0, 10);

export const addDays = (date: string, days: number): string =>
    toDateString(new Date(toDate(date).getTime() + days * DAY));

export const formatFull = (date: string): string =>
    format(date, {
        weekday: 'long',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });

export const formatMedium = (date: string): string =>
    format(date, { day: 'numeric', month: 'short', year: 'numeric' });

export const formatShort = (date: string): string =>
    format(date, { day: 'numeric', month: 'short' });

export const formatMonth = (date: string): string =>
    format(date, { month: 'long', year: 'numeric' });

export const formatWeekday = (date: string): string =>
    format(date, { weekday: 'short' });

export const monthName = (
    month: number,
    style: 'long' | 'short' = 'long',
): string =>
    format(`2027-${String(month).padStart(2, '0')}-01`, { month: style });

export const formatNumber = (value: number): string =>
    value.toLocaleString('id-ID');
