// Number formatting for the analytics page, in UK English and pounds.

export type ValueFormat = 'money' | 'number' | 'percent';

const money = new Intl.NumberFormat('en-GB', {
    style: 'currency',
    currency: 'GBP',
});
const wholeMoney = new Intl.NumberFormat('en-GB', {
    style: 'currency',
    currency: 'GBP',
    maximumFractionDigits: 0,
});
const number = new Intl.NumberFormat('en-GB');
const compact = new Intl.NumberFormat('en-GB', {
    notation: 'compact',
    maximumFractionDigits: 1,
});
const compactMoney = new Intl.NumberFormat('en-GB', {
    style: 'currency',
    currency: 'GBP',
    notation: 'compact',
    maximumFractionDigits: 1,
});

/** A value in full: £1,234.50, 1,234 or 12.5%. A missing value is an en dash. */
export function formatValue(
    value: number | null | undefined,
    format: ValueFormat = 'number',
): string {
    if (value === null || value === undefined) {
        return '–';
    }

    switch (format) {
        case 'money':
            return money.format(value);
        case 'percent':
            return `${number.format(value)}%`;
        default:
            return number.format(value);
    }
}

/** A headline value: whole pounds from £1,000 up, and compact from 100,000 (12.9K, £1.2M). */
export function formatHeadline(
    value: number | null | undefined,
    format: ValueFormat = 'number',
): string {
    if (value === null || value === undefined) {
        return '–';
    }

    if (Math.abs(value) >= 100_000 && format !== 'percent') {
        return format === 'money'
            ? compactMoney.format(value)
            : compact.format(value);
    }

    if (format === 'money' && Math.abs(value) >= 1_000) {
        return wholeMoney.format(value);
    }

    return formatValue(value, format);
}

/**
 * An axis tick. One style per axis: in full when the axis tops out under 10,000 (0, 2,500, 5,000),
 * compact when it reaches it (0, 10k, 20k), so a tick never mixes styles with its neighbours.
 */
export function formatTick(
    value: number,
    format: ValueFormat = 'number',
    axisMax: number = value,
): string {
    const useCompact = axisMax >= 10_000;

    if (format === 'money') {
        return useCompact
            ? compactMoney.format(value)
            : wholeMoney.format(value);
    }

    return useCompact ? compact.format(value) : number.format(value);
}

/**
 * "Clean" axis ticks from 0 up to just above max: steps of 1, 2, 2.5 or 5 × a power of ten.
 * Returns about `count` ticks, always including 0.
 */
export function niceTicks(max: number, count = 4): number[] {
    if (max <= 0) {
        return [0, 1];
    }

    const rough = max / count;
    const power = 10 ** Math.floor(Math.log10(rough));
    // Never less than 1: counts are whole, and pounds don't need pennies on an axis.
    const step = Math.max(
        1,
        [1, 2, 2.5, 5, 10].map((m) => m * power).find((s) => s >= rough) ??
            10 * power,
    );
    const ticks = [];

    for (let tick = 0; tick < max + step; tick += step) {
        ticks.push(Math.round(tick * 100) / 100);
    }

    return ticks;
}
