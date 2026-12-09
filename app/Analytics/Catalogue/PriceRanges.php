<?php

namespace App\Analytics\Catalogue;

use App\Analytics\Metric;
use App\Analytics\Period;
use App\Models\Product;

/**
 * How many products fall in each price band, cheapest band first, for a histogram.
 */
class PriceRanges implements Metric
{
    /**
     * Lower bound of each band in pounds; the last band has no upper bound.
     */
    private const BANDS = [0, 25, 50, 75, 100];

    public function data(Period $period): array
    {
        $prices = Product::pluck('price')->map(fn ($price) => (float) $price);

        $ranges = [];

        foreach (self::BANDS as $i => $from) {
            $to = self::BANDS[$i + 1] ?? null;
            $label = $to === null ? "£{$from}+" : "£{$from}–{$to}";

            $ranges[] = [
                'key' => (string) $from,
                'label' => $label,
                'short' => $label,
                'value' => $prices->filter(fn (float $price) => $price >= $from && ($to === null || $price < $to))->count(),
            ];
        }

        return $ranges;
    }
}
