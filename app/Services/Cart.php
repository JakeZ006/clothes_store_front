<?php

namespace App\Services;

use App\Models\Product;

class Cart
{
    private const KEY = 'cart';

    public const MAX_QUANTITY = 99;

    /** @return array<int, int> product_id => quantity */
    public function items(): array
    {
        return session(self::KEY, []);
    }

    public function add(Product $product, int $quantity = 1): void
    {
        $items = $this->items();
        $items[$product->id] = min(($items[$product->id] ?? 0) + $quantity, self::MAX_QUANTITY);

        session([self::KEY => $items]);
    }

    public function update(Product $product, int $quantity): void
    {
        session([self::KEY.'.'.$product->id => min($quantity, self::MAX_QUANTITY)]);
    }

    public function remove(Product $product): void
    {
        session()->forget(self::KEY.'.'.$product->id);
    }

    /**
     * Empty the cart, e.g. once an order has been placed.
     */
    public function clear(): void
    {
        session()->forget(self::KEY);
    }

    public function count(): int
    {
        return array_sum($this->items());
    }

    /**
     * Everything the pages need to show the cart, with current names and prices from the database.
     *
     * @return array{items: list<array<string, mixed>>, count: int, total: string}
     */
    public function summary(): array
    {
        $quantities = $this->items();
        $products = Product::with('manufacturer')->findMany(array_keys($quantities))->sortBy('name');

        $items = [];
        $count = 0;
        $totalPence = 0;

        foreach ($products as $product) {
            $quantity = $quantities[$product->id];
            $linePence = self::toPence($product->price) * $quantity;

            $items[] = [
                'id' => $product->id,
                'name' => $product->name,
                'manufacturer' => $product->manufacturer->name,
                'colour' => $product->colour,
                'size' => $product->size,
                'price' => $product->price,
                'quantity' => $quantity,
                'line_total' => self::fromPence($linePence),
            ];

            $count += $quantity;
            $totalPence += $linePence;
        }

        return [
            'items' => $items,
            'count' => $count,
            'total' => self::fromPence($totalPence),
        ];
    }

    /**
     * Money is added up in whole pence, so totals never pick up float rounding errors.
     */
    public static function toPence(string $price): int
    {
        return (int) round((float) $price * 100);
    }

    public static function fromPence(int $pence): string
    {
        return number_format($pence / 100, 2, '.', '');
    }
}
