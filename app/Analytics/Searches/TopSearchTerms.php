<?php

namespace App\Analytics\Searches;

use App\Analytics\Metric;
use App\Analytics\Period;

/**
 * The most searched terms, most first. Different capitals and spacing count as the same term.
 */
class TopSearchTerms implements Metric
{
    public function data(Period $period): array
    {
        return Searches::rankTerms(Searches::logs($period));
    }
}
