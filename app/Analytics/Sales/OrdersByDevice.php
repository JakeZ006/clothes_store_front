<?php

namespace App\Analytics\Sales;

use App\Analytics\Metric;
use App\Analytics\Period;

/**
 * Orders per device type (desktop, mobile, tablet), most first.
 */
class OrdersByDevice implements Metric
{
    public function data(Period $period): array
    {
        return array_values(Sales::orders($period)
            ->selectRaw('device_type, count(*) as value')
            ->groupBy('device_type')
            ->orderByDesc('value')
            ->orderBy('device_type')
            ->toBase()
            ->get()
            ->map(fn (object $row) => [
                'id' => (string) $row->device_type,
                'label' => ucfirst((string) $row->device_type),
                'value' => (int) $row->value,
            ])
            ->all());
    }
}
