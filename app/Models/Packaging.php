<?php

namespace App\Models;

use Database\Factories\PackagingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A type of packaging an order can be sent in.
 *
 * @property int $id
 * @property string $name
 * @property int $max_units The most items it can hold.
 * @property int $max_weight The most it can hold, in grams.
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'max_units', 'max_weight'])]
class Packaging extends Model
{
    /** @use HasFactory<PackagingFactory> */
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'packaging';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'max_units' => 'integer',
            'max_weight' => 'integer',
        ];
    }

    /**
     * Whether it can take this many garments weighing this much (grams). The one rule for
     * "fits": recommending, choosing and listing packaging all use it.
     */
    public function fits(int $units, int $grams): bool
    {
        return $this->max_units >= $units && $this->max_weight >= $grams;
    }

    /**
     * Smallest first: fewest garments, then lightest limit. The first that fits is the recommendation.
     *
     * @param  Builder<Packaging>  $query
     */
    #[Scope]
    protected function smallestFirst(Builder $query): void
    {
        $query->orderBy('max_units')->orderBy('max_weight')->orderBy('id');
    }

    /**
     * The orders packed in this packaging.
     *
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
