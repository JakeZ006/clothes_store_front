<?php

namespace App\Analytics\Sales;

use App\Analytics\Metric;
use App\Analytics\Period;

/**
 * Revenue per material, highest first.
 */
class RevenueByMaterial implements Metric
{
    public function data(Period $period): array
    {
        return Sales::revenueBy($period, 'material');
    }
}
