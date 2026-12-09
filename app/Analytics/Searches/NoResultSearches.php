<?php

namespace App\Analytics\Searches;

use App\Analytics\Metric;
use App\Analytics\Period;

/**
 * Terms that found no products, most searched first: what shoppers want that the shop doesn't have.
 */
class NoResultSearches implements Metric
{
    public function data(Period $period): array
    {
        return Searches::rankTerms(Searches::logs($period)->where('results_count', 0));
    }
}
