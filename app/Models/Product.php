<?php

namespace App\Models;

use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $manufacturer_id
 * @property int $material_id
 * @property string $name
 * @property string $colour
 * @property string $size
 * @property numeric-string $price
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'colour', 'size', 'price', 'manufacturer_id', 'material_id'])]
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
     * Get the manufacturer of this product.
     *
     * @return BelongsTo<Manufacturer, $this>
     */
    public function manufacturer(): BelongsTo
    {
        return $this->belongsTo(Manufacturer::class);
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
