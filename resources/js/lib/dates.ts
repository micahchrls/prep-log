/**
 * The server sends dates as YYYY-MM-DD in the person's timezone. Everything here reads and
 * writes them as UTC, so that the browser's own timezone never moves an entry to another day.
 */
const long = new Intl.DateTimeFormat('en-GB', {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
    timeZone: 'UTC',
});

const short = new Intl.DateTimeFormat('en-GB', {
    day: 'numeric',
    month: 'short',
    timeZone: 'UTC',
});

const weekday = new Intl.DateTimeFormat('en-GB', {
    weekday: 'long',
    day: 'numeric',
    month: 'long',
    timeZone: 'UTC',
});

export function toTimestamp(date: string): number {
    return Date.parse(`${date}T00:00:00Z`);
}

/** 10 Mar 2026 */
export function formatDate(date: string): string {
    return long.format(toTimestamp(date));
}

/** Tuesday 10 March */
export function formatDay(date: string): string {
    return weekday.format(toTimestamp(date));
}

/** 10 Mar, for chart axes */
export function formatTick(timestamp: number): string {
    return short.format(timestamp);
}

/** 10 Mar 2026, from a chart's timestamp */
export function formatTimestamp(timestamp: number): string {
    return long.format(timestamp);
}
