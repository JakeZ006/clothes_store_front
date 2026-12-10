// Formatting shared by the packing page.

const number = new Intl.NumberFormat('en-GB');

/** A weight in grams, as a parcel scale shows it: 1,240 g. */
export function grams(value: number | null | undefined): string {
    return value === null || value === undefined
        ? '—'
        : `${number.format(value)} g`;
}
