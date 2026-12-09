<?php

namespace App\Analytics\Sales;

use App\Analytics\Metric;
use App\Analytics\Period;
use App\Analytics\Tiles;
use App\Models\Product;

/**
 * Headline sales figures for the period, each compared with the previous period.
 */
class SalesSummary implements Metric
{
    public function data(Period $period): array
    {
        return [
            Tiles::make($period, 'revenue', 'Revenue', 'money',
                fn (Period $p) => round((float) Sales::orders($p)->sum('total'), 2)),

            Tiles::make($period, 'orders', 'Orders', 'number',
                fn (Period $p) => Sales::orders($p)->count()),

            Tiles::make($period, 'averageOrderValue', 'Average order value', 'money',
                fn (Period $p) => ($average = Sales::orders($p)->avg('total')) === null ? null : round((float) $average, 2)),

            Tiles::make($period, 'unitsSold', 'Items sold', 'number',
                fn (Period $p) => (int) Sales::items($p)->sum('order_items.quantity')),

            Tiles::make($period, 'unsoldProducts', 'Products with no sales', 'number',
                fn (Period $p) => Product::whereNotIn('id', Sales::items($p)->whereNotNull('order_items.product_id')->select('order_items.product_id'))->count(),
                upIsGood: false),
        ];
    }
}
