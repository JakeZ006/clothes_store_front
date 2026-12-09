<?php

namespace App\Analytics\Catalogue;

use App\Analytics\Metric;
use App\Analytics\Period;
use App\Analytics\Tiles;
use App\Models\Manufacturer;
use App\Models\Material;
use App\Models\Product;

/**
 * Headline figures for the catalogue as it is now; the period doesn't apply.
 */
class CatalogueSummary implements Metric
{
    public function data(Period $period): array
    {
        $averagePrice = Product::avg('price');

        return [
            Tiles::current('products', 'Products', 'number', Product::count()),
            Tiles::current('manufacturers', 'Manufacturers', 'number', Manufacturer::count()),
            Tiles::current('materials', 'Materials', 'number', Material::count()),
            Tiles::current('colours', 'Colours', 'number', Product::distinct()->count('colour')),
            Tiles::current('averagePrice', 'Average price', 'money', $averagePrice === null ? null : round((float) $averagePrice, 2)),
        ];
    }
}
