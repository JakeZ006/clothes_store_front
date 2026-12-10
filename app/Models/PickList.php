<?php

namespace App\Models;

use App\Enums\PickListCancelReason;
use App\Support\WalkOrder;
use Database\Factories\PickListFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * A batch of units (up to Picking::UNITS_PER_LIST) handed to one picker to collect from the shelves.
 *
 * Create lists and pick their units through App\Services\Picking, which keeps stock and order
 * statuses in step: don't change them directly.
 *
 * @property int $id
 * @property int|null $user_id
 * @property string $picker_name
 * @property Carbon|null $completed_at
 * @property Carbon|null $cancelled_at
 * @property PickListCancelReason|null $cancel_reason
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read int|null $unit_count Only when counted, as on the picking page: withCount('units as unit_count').
 * @property-read int|null $picked_count Only when counted, as on the picking page.
 * @property-read int|null $in_hand_count Picked but not yet scanned in; only when counted, as on the picking page.
 */
#[Fillable(['user_id', 'picker_name', 'completed_at', 'cancelled_at', 'cancel_reason'])]
class PickList extends Model
{
    /** @use HasFactory<PickListFactory> */
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'pick_lists';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'cancel_reason' => PickListCancelReason::class,
        ];
    }

    /**
     * Lists still being picked: neither completed nor cancelled.
     *
     * @param  Builder<PickList>  $query
     */
    #[Scope]
    protected function open(Builder $query): void
    {
        $query->whereNull('completed_at')->whereNull('cancelled_at');
    }

    /**
     * Lists whose every unit was picked.
     *
     * @param  Builder<PickList>  $query
     */
    #[Scope]
    protected function completed(Builder $query): void
    {
        $query->whereNotNull('completed_at');
    }

    /**
     * Lists given up before they were finished.
     *
     * @param  Builder<PickList>  $query
     */
    #[Scope]
    protected function cancelled(Builder $query): void
    {
        $query->whereNotNull('cancelled_at');
    }

    public function isComplete(): bool
    {
        return $this->completed_at !== null;
    }

    public function isCancelled(): bool
    {
        return $this->cancelled_at !== null;
    }

    /**
     * Neither completed nor cancelled: the same test as the open() scope.
     */
    public function isOpen(): bool
    {
        return ! $this->isComplete() && ! $this->isCancelled();
    }

    /**
     * The picker (or admin) picking this list.
     *
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the units handed out on this list, by aisle, then bay, then shelf. For the order a
     * picker actually walks, which sometimes takes an aisle from the far end, use walkOrder().
     *
     * @return HasMany<Unit, $this>
     */
    public function units(): HasMany
    {
        return $this->hasMany(Unit::class)
            ->select('units.*')
            ->leftJoin('location', 'location.id', '=', 'units.location_id')
            ->orderBy('location.aisle')
            ->orderBy('location.bay')
            ->orderBy('location.shelf')
            ->orderBy('units.id');
    }

    /**
     * The units in the order the picker walks them (see App\Support\WalkOrder), with the given
     * relations loaded. Their shelves are always loaded.
     *
     * @param  list<string>  $with
     * @return Collection<int, Unit>
     */
    public function walkOrder(array $with = []): Collection
    {
        return WalkOrder::sort($this->units()->with(['location', ...$with])->get());
    }
}
