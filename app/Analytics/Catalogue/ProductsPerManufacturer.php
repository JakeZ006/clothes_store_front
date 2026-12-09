<?php

namespace App\Analytics\Catalogue;

use App\Analytics\Metric;
use App\Analytics\Period;
use App\Models\Manufacturer;

/**
 * How many products each manufacturer has, most first.
 *
 * Manufacturers with no products are included, with a value of 0.
 */
class ProductsPerManufacturer implements Metric
{
    public function data(Period $period): array
    {
        return array_values(Manufacturer::withCount('products')
            ->orderByDesc('products_count')
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Manufacturer $manufacturer) => [
                'id' => $manufacturer->id,
                'label' => $manufacturer->name,
                'value' => (int) $manufacturer->products_count,
            ])
            ->all());
    }
}
