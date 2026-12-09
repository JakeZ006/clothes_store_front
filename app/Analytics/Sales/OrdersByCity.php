<?php

namespace App\Analytics\Sales;

use App\Analytics\Metric;
use App\Analytics\Period;

/**
 * Orders per delivery town or city, most first.
 */
class OrdersByCity implements Metric
{
    public function data(Period $period): array
    {
        return array_values(Sales::orders($period)
            ->selectRaw('city, count(*) as value')
            ->groupBy('city')
            ->orderByDesc('value')
            ->orderBy('city')
            ->toBase()
            ->get()
            ->map(fn (object $row) => [
                'id' => (string) $row->city,
                'label' => (string) $row->city,
                'value' => (int) $row->value,
            ])
            ->all());
    }
}
