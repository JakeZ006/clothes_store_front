// Formatting shared by the picking pages.

type ShelfLocation = { aisle: string; bay: number; shelf: number };

/** A shelf's code, as on its label: A-03-2 (aisle, two-digit bay, shelf). A dash for none. */
export function shelfCode(location: ShelfLocation | null | undefined): string {
    return location
        ? `${location.aisle}-${String(location.bay).padStart(2, '0')}-${location.shelf}`
        : '—';
}

/** A shelf in words: Aisle A · Bay 3 · Shelf 2. */
export function shelfWords(location: ShelfLocation | null | undefined): string {
    return location
        ? `Aisle ${location.aisle} · Bay ${location.bay} · Shelf ${location.shelf}`
        : 'No shelf';
}

/** The end of an order reference: enough to match a garment to its order. */
export function shortReference(reference: string): string {
    return `…${reference.slice(-6)}`;
}

/** e.g. 10 Dec 2026, 14:05. */
export function dateTime(value: string): string {
    return new Date(value).toLocaleString('en-GB', {
        dateStyle: 'medium',
        timeStyle: 'short',
    });
}

/** e.g. 1 unit, 3 units. */
export function plural(count: number, word: string): string {
    return `${count} ${word}${count === 1 ? '' : 's'}`;
}
