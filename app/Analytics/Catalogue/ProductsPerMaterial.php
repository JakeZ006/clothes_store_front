<?php

namespace App\Analytics\Catalogue;

use App\Analytics\Metric;
use App\Analytics\Period;
use App\Models\Material;

/**
 * How many products are made from each material, most first.
 */
class ProductsPerMaterial implements Metric
{
    public function data(Period $period): array
    {
        return array_values(Material::withCount('products')
            ->orderByDesc('products_count')
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn (Material $material) => [
                'id' => $material->id,
                'label' => $material->name,
                'value' => (int) $material->products_count,
            ])
            ->all());
    }
}
