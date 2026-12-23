/** The IANA timezone this device is set to, like "America/Toronto". */
export const deviceTimezone = (): string =>
    Intl.DateTimeFormat().resolvedOptions().timeZone;

/** "America/St Johns" for "America/St_Johns", for showing to people. */
export const timezoneLabel = (timezone: string): string =>
    timezone.replaceAll('_', ' ');
