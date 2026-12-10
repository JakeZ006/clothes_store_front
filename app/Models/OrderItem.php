<?php

namespace App\Models;

use Database\Factories\OrderItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * One product in an order, with its details copied in at purchase time.
 *
 * @property int $id
 * @property int $order_id
 * @property int|null $product_id
 * @property string $product_name
 * @property int|null $manufacturer_id
 * @property string $manufacturer_name
 * @property int|null $material_id
 * @property string $material_name
 * @property string $colour
 * @property string $size
 * @property int|null $weight Grams per unit, as bought. Null only on old lines whose product is gone.
 * @property numeric-string $unit_price
 * @property int $quantity
 * @property numeric-string $line_total
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'product_id', 'product_name', 'manufacturer_id', 'manufacturer_name', 'material_id', 'material_name',
    'colour', 'size', 'weight', 'unit_price', 'quantity', 'line_total',
])]
class OrderItem extends Model
{
    /** @use HasFactory<OrderItemFactory> */
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'order_items';

    /**
     * Every new order item makes one unit per quantity, however it's created
     * (checkout, factories, seeders or tests).
     */
    protected static function booted(): void
    {
        static::created(function (OrderItem $item) {
            $units = array_fill(0, $item->quantity, [
                'order_id' => $item->order_id,
                'product_id' => $item->product_id,
                'status' => Unit::WAITING,
            ]);

            $item->units()->createMany($units);
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'unit_price' => 'decimal:2',
            'line_total' => 'decimal:2',
            'quantity' => 'integer',
            'weight' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * The product, or null if it has since been deleted.
     *
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * The physical garments for this line: one per unit of quantity.
     *
     * @return HasMany<Unit, $this>
     */
    public function units(): HasMany
    {
        return $this->hasMany(Unit::class);
    }

    /**
     * @return BelongsTo<Manufacturer, $this>
     */
    public function manufacturer(): BelongsTo
    {
        return $this->belongsTo(Manufacturer::class);
    }

    /**
     * @return BelongsTo<Material, $this>
     */
    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }
}
