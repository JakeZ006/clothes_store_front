<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One physical garment. Made automatically when an order item is created, one per quantity.
 *
 * Move units through picking with App\Services\Picking, which keeps shelf stock in step.
 *
 * @property int $id
 * @property int $order_item_id
 * @property int $order_id
 * @property int|null $product_id
 * @property string $status
 * @property int|null $pick_list_id
 * @property int|null $location_id
 * @property Carbon|null $picked_at
 * @property int|null $pigeonhole_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['order_item_id', 'order_id', 'product_id', 'status', 'pick_list_id', 'location_id', 'picked_at', 'pigeonhole_id'])]
class Unit extends Model
{
    /** Ordered and still on the shelf. */
    public const WAITING = 'waiting';

    /** Taken off the shelf by a picker. */
    public const PICKED = 'picked';

    /** In its order's pigeonhole, or sent straight to packing. */
    public const CONSOLIDATED = 'consolidated';

    /** In a parcel. */
    public const PACKED = 'packed';

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'units';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'picked_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<OrderItem, $this>
     */
    public function orderItem(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class);
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * The list this unit was handed out on, if any (kept as a record once it's scanned in).
     *
     * @return BelongsTo<PickList, $this>
     */
    public function pickList(): BelongsTo
    {
        return $this->belongsTo(PickList::class);
    }

    /**
     * The shelf to pick it from, and once picked, the shelf it came from.
     *
     * @return BelongsTo<Location, $this>
     */
    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    /**
     * @return BelongsTo<Pigeonhole, $this>
     */
    public function pigeonhole(): BelongsTo
    {
        return $this->belongsTo(Pigeonhole::class);
    }
}
