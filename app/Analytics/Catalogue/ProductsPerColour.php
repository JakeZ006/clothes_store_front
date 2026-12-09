<?php

namespace App\Analytics\Catalogue;

use App\Analytics\Metric;
use App\Analytics\Period;
use App\Models\Product;

/**
 * How many products come in each colour, most first. Colours are CSS colour names, so the page can show a swatch.
 */
class ProductsPerColour implements Metric
{
    public function data(Period $period): array
    {
        return array_values(Product::query()
            ->selectRaw('colour, count(*) as value')
            ->groupBy('colour')
            ->orderByDesc('value')
            ->orderBy('colour')
            ->toBase()
            ->get()
            ->map(fn (object $row) => [
                'id' => (string) $row->colour,
                'label' => (string) $row->colour,
                'value' => (int) $row->value,
                'swatch' => (string) $row->colour,
            ])
            ->all());
    }
}
