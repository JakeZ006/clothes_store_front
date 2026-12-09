<?php

namespace App\Analytics\Sales;

use App\Analytics\Metric;
use App\Analytics\Period;

/**
 * Products by number of items sold, most first.
 *
 * The id is the product id, or "deleted:<name>" for a product that no longer exists, so it can't be linked.
 */
class BestSellingProducts implements Metric
{
    public function data(Period $period): array
    {
        return array_values(Sales::items($period)
            ->selectRaw('order_items.product_id as id, order_items.product_name as label, sum(order_items.quantity) as value')
            ->groupBy('order_items.product_id', 'order_items.product_name')
            ->orderByDesc('value')
            ->orderBy('label')
            ->toBase()
            ->get()
            ->map(fn (object $row) => [
                'id' => $row->id ?? 'deleted:'.$row->label,
                'label' => (string) $row->label,
                'value' => (int) $row->value,
            ])
            ->all());
    }
}
