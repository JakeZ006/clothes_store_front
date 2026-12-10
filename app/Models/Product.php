<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $manufacturer_id
 * @property int $material_id
 * @property string $name
 * @property string $colour
 * @property string $size
 * @property int $weight
 * @property numeric-string $price
 * @property-read int|null $available_quantity Only when loaded with withAvailableQuantity().
 * @property-read int|null $stock_quantity Only when loaded with withStockQuantity().
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'colour', 'size', 'weight', 'price', 'manufacturer_id', 'material_id'])]
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'product';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            // Always two decimal places, so 12.4 is sent to the page as "12.40".
            'price' => 'decimal:2',
            'weight' => 'integer',
            // Not a column: the total across every shelf, added by withStockQuantity().
            'stock_quantity' => 'integer',
            // Not a column: what customers can still buy, added by withAvailableQuantity().
            'available_quantity' => 'integer',
        ];
    }

    /**
     * Products whose name, colour, size, manufacturer or material contains the term.
     *
     * Used by the product list's search box, and to count results for logged searches.
     *
     * @param  Builder<Product>  $query
     */
    #[Scope]
    protected function search(Builder $query, string $term): void
    {
        $like = '%'.trim($term).'%';

        $query->where(fn (Builder $query) => $query
            ->where('name', 'like', $like)
            ->orWhere('colour', 'like', $like)
            ->orWhere('size', 'like', $like)
            ->orWhereRelation('manufacturer', 'name', 'like', $like)
            ->orWhereRelation('material', 'name', 'like', $like));
    }

    /**
     * Products with at least one in stock, on any shelf.
     *
     * @param  Builder<Product>  $query
     */
    #[Scope]
    protected function inStock(Builder $query): void
    {
        $query->whereHas('stock', fn (Builder $query) => $query->where('quantity', '>', 0));
    }

    /**
     * Add stock_quantity: how many are in stock across every shelf, 0 when there's none.
     *
     * @param  Builder<Product>  $query
     */
    #[Scope]
    protected function withStockQuantity(Builder $query): void
    {
        $query->addSelect([
            'stock_quantity' => Stock::selectRaw('coalesce(sum(quantity), 0)')
                ->whereColumn('stock.product_id', 'product.id'),
        ]);
    }

    /**
     * Products a customer can buy: more on the shelves than is already ordered and waiting to be picked.
     *
     * @param  Builder<Product>  $query
     */
    #[Scope]
    protected function available(Builder $query): void
    {
        $query->whereRaw('('.self::availableSql().') > 0', self::availableBindings());
    }

    /**
     * Add available_quantity: shelf stock minus units ordered but not yet picked, never below 0.
     *
     * This is what customers see. Picking and analytics use withStockQuantity(), the full shelf count.
     *
     * @param  Builder<Product>  $query
     */
    #[Scope]
    protected function withAvailableQuantity(Builder $query): void
    {
        if ($query->getQuery()->columns === null) {
            $query->select('product.*');
        }

        $sql = self::availableSql();

        // The expression appears twice, so its bindings do too.
        $query->selectRaw(
            "case when ({$sql}) > 0 then ({$sql}) else 0 end as available_quantity",
            [...self::availableBindings(), ...self::availableBindings()],
        );
    }

    /**
     * SQL for one product's shelf stock minus its units that are ordered but not yet picked,
     * correlated on product.id. Picked units are already off the shelf, so aren't taken off again;
     * cancelled and failed orders don't hold stock.
     *
     * The statuses are bound (availableBindings()), not written into the SQL, so the SQL itself is
     * a fixed string.
     *
     * @return literal-string
     */
    private static function availableSql(): string
    {
        $released = implode(', ', array_fill(0, count(Order::RELEASING_STATUSES), '?'));

        return '(select coalesce(sum(quantity), 0) from stock where stock.product_id = product.id)'
            .' - (select count(*) from units join orders on orders.id = units.order_id'
            .' where units.product_id = product.id and units.status = ?'
            .' and orders.status not in ('.$released.'))';
    }

    /**
     * The values for availableSql()'s placeholders, in order.
     *
     * @return list<string>
     */
    private static function availableBindings(): array
    {
        return [Unit::WAITING, ...Order::RELEASING_STATUSES];
    }

    /**
     * Get the manufacturer of this product.
     *
     * @return BelongsTo<Manufacturer, $this>
     */
    public function manufacturer(): BelongsTo
    {
        return $this->belongsTo(Manufacturer::class);
    }

    /**
     * Get the stock of this product, one row per shelf it's on.
     *
     * @return HasMany<Stock, $this>
     */
    public function stock(): HasMany
    {
        return $this->hasMany(Stock::class);
    }

    /**
     * Get the material this product is made from.
     *
     * @return BelongsTo<Material, $this>
     */
    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }
}
