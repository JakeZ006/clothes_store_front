// Shared by the analytics section components.
import productRoutes from '@/routes/products';

type Row = { id: number | string; value: number };

export const total = (rows: Row[]): number =>
    rows.reduce((sum, row) => sum + row.value, 0);

export const isAllZero = (points: { value: number }[]): boolean =>
    points.every((point) => point.value === 0);

// Links from a row to the matching products. Ids that aren't numbers (e.g. deleted products) aren't linked.
export const productLink = (item: Row): string | null =>
    typeof item.id === 'number' ? productRoutes.show.url(item.id) : null;

// Colours are filtered by name; manufacturers and materials by id.
export const filterLink =
    (filter: 'manufacturer' | 'material' | 'colour') =>
    (item: Row): string | null =>
        filter === 'colour' || typeof item.id === 'number'
            ? productRoutes.index.url({ query: { [filter]: item.id } })
            : null;

export const searchLink = (item: Row): string =>
    productRoutes.index.url({ query: { search: item.id } });
