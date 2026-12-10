<?php

namespace App\Models;

use Database\Factories\LocationFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A shelf in the warehouse.
 *
 * @property int $id
 * @property string $aisle
 * @property int $bay
 * @property int $shelf
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['aisle', 'bay', 'shelf'])]
class Location extends Model
{
    /** @use HasFactory<LocationFactory> */
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'location';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'bay' => 'integer',
            'shelf' => 'integer',
        ];
    }

    /**
     * The shelf's code, as on its label: A-03-2 (aisle, two-digit bay, shelf). Matches shelfCode()
     * in resources/js/lib/picking.ts.
     */
    public function code(): string
    {
        return sprintf('%s-%02d-%d', $this->aisle, $this->bay, $this->shelf);
    }

    /**
     * Get the stock kept on this shelf.
     *
     * @return HasMany<Stock, $this>
     */
    public function stock(): HasMany
    {
        return $this->hasMany(Stock::class);
    }
}
