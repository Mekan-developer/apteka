/** A price from the server ("2.50") as the visitor's locale writes it: «2,50». */
export function formatPrice(price: string | number, locale: string): string {
    return Number(price).toLocaleString(locale, {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
}

/** An order sum without decimals: «10 000». */
export function formatSum(sum: string | number, locale: string): string {
    return Number(sum).toLocaleString(locale, { maximumFractionDigits: 0 });
}

export function formatDate(date: string, locale: string): string {
    return new Date(date).toLocaleDateString(locale, {
        day: 'numeric',
        month: 'long',
        year: 'numeric',
    });
}

/** A date of observation as tables show it: «16.11.2026». */
export function formatShortDate(date: string | null, locale: string): string {
    if (date === null) {
        return '—';
    }

    return new Date(date).toLocaleDateString(locale, {
        day: '2-digit',
        month: '2-digit',
        year: 'numeric',
    });
}

/** A column heading date: «16.11». */
export function formatDayMonth(date: string | null, locale: string): string {
    if (date === null) {
        return '—';
    }

    return new Date(date).toLocaleDateString(locale, {
        day: '2-digit',
        month: '2-digit',
    });
}

/** A change in percent with its sign: «+12,5%». */
export function formatPercent(value: number | null, locale: string): string {
    return value === null ? '—' : formatSigned(value, locale) + '%';
}

/** A count, share or price in a table: up to two decimals, «—» when unknown. */
export function formatNumber(value: number | null, locale: string): string {
    return value === null
        ? '—'
        : value.toLocaleString(locale, { maximumFractionDigits: 2 });
}

/** A change with its sign: «+3», «−1,5». */
export function formatSigned(value: number | null, locale: string): string {
    if (value === null) {
        return '—';
    }

    return (value > 0 ? '+' : '') + formatNumber(value, locale);
}
