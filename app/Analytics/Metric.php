<?php

namespace App\Analytics;

/**
 * One widget's data on the analytics page.
 *
 * Metrics return one of three shapes, each drawn by its own component:
 * - ranked rows, list<array{id, label, value}>, for RankedBarList.vue
 * - tiles, list<array{key, label, value, format, previous, upIsGood}>, for StatTiles.vue (built with Tiles)
 * - a time series, list<array{key, label, value, ...}>, for ColumnChart.vue (built with TimeSeries)
 *
 * Catalogue metrics describe the shop as it is now and ignore the period.
 */
interface Metric
{
    /**
     * @return list<array<string, mixed>>
     */
    public function data(Period $period): array;
}
