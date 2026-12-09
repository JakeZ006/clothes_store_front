<?php

namespace App\Analytics\Sales;

use App\Analytics\Period;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Database\Eloquent\Builder;

/**
 * The orders and order items that count as sales in a period, shared by every sales metric
 * so they all agree. Cancelled orders don't count.
 */
final class Sales
{
    /**
     * @return Builder<Order>
     */
    public static function orders(Period $period): Builder
    {
        return $period->scope(Order::query()->where('status', '!=', 'cancelled'), 'placed_at');
    }

    /**
     * Order items joined to their order, so they can be filtered by when the order was placed.
     *
     * @return Builder<OrderItem>
     */
    public static function items(Period $period): Builder
    {
        $query = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', '!=', 'cancelled');

        return $period->scope($query, 'orders.placed_at');
    }

    /**
     * Revenue per manufacturer or material, highest first, as ranked rows.
     *
     * Grouped by the name copied onto the order item too, so a deleted manufacturer still shows its name.
     *
     * @param  'manufacturer'|'material'  $dimension
     * @return list<array{id: int|string, label: string, value: float}>
     */
    public static function revenueBy(Period $period, string $dimension): array
    {
        [$idColumn, $nameColumn] = match ($dimension) {
            'manufacturer' => ['order_items.manufacturer_id', 'order_items.manufacturer_name'],
            'material' => ['order_items.material_id', 'order_items.material_name'],
        };

        return array_values(self::items($period)
            ->select(["{$idColumn} as id", "{$nameColumn} as label"])
            ->selectRaw('sum(order_items.line_total) as value')
            ->groupBy($idColumn, $nameColumn)
            ->orderByDesc('value')
            ->orderBy('label')
            ->toBase()
            ->get()
            ->map(fn (object $row) => [
                'id' => $row->id ?? 'deleted:'.$row->label,
                'label' => (string) $row->label,
                'value' => round((float) $row->value, 2),
            ])
            ->all());
    }
}
