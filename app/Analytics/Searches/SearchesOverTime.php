<?php

namespace App\Analytics\Searches;

use App\Analytics\Metric;
use App\Analytics\Period;
use App\Analytics\TimeSeries;
use App\Models\SearchLog;
use Illuminate\Support\Collection;

/**
 * Searches per day, week or month, with how many of them found nothing.
 */
class SearchesOverTime implements Metric
{
    public function data(Period $period): array
    {
        return TimeSeries::build(
            $period,
            Searches::logs($period)->get(['searched_at', 'results_count']),
            fn (SearchLog $log) => $log->searched_at,
            [
                'value' => fn (Collection $logs) => $logs->count(),
                'noResults' => fn (Collection $logs) => $logs->where('results_count', 0)->count(),
            ],
        );
    }
}
