<?php

namespace App\Analytics\Sales;

use App\Analytics\Metric;
use App\Analytics\Period;
use App\Analytics\TimeSeries;
use App\Models\Order;
use Illuminate\Support\Collection;

/**
 * Revenue per day, week or month, with the number of orders behind it.
 */
class RevenueOverTime implements Metric
{
    public function data(Period $period): array
    {
        return TimeSeries::build(
            $period,
            Sales::orders($period)->get(['placed_at', 'total']),
            fn (Order $order) => $order->placed_at,
            [
                'value' => fn (Collection $orders) => round((float) $orders->sum('total'), 2),
                'orders' => fn (Collection $orders) => $orders->count(),
            ],
        );
    }
}
