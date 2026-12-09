<?php

namespace App\Analytics\Searches;

use App\Analytics\Metric;
use App\Analytics\Period;
use App\Analytics\Sales\Sales;
use App\Analytics\Tiles;

/**
 * Headline search figures for the period, each compared with the previous period.
 */
class SearchSummary implements Metric
{
    public function data(Period $period): array
    {
        return [
            Tiles::make($period, 'searches', 'Searches', 'number',
                fn (Period $p) => Searches::logs($p)->count()),

            Tiles::make($period, 'uniqueTerms', 'Different terms', 'number',
                fn (Period $p) => Searches::logs($p)->distinct()->count('normalised_term')),

            Tiles::make($period, 'noResultRate', 'Searches with no results', 'percent',
                fn (Period $p) => Tiles::percent(Searches::logs($p)->where('results_count', 0)->count(), Searches::logs($p)->count()),
                upIsGood: false),

            // Of the browsers that searched, how many also placed an order in the same period.
            Tiles::make($period, 'searchToOrderRate', 'Searchers who ordered', 'percent',
                fn (Period $p) => Tiles::percent(
                    Sales::orders($p)->whereIn('session_id', Searches::logs($p)->select('session_id'))->distinct()->count('session_id'),
                    Searches::logs($p)->distinct()->count('session_id'),
                )),
        ];
    }
}
