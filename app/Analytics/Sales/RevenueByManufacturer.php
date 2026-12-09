<?php

namespace App\Analytics\Sales;

use App\Analytics\Metric;
use App\Analytics\Period;

/**
 * Revenue per manufacturer, highest first.
 */
class RevenueByManufacturer implements Metric
{
    public function data(Period $period): array
    {
        return Sales::revenueBy($period, 'manufacturer');
    }
}
