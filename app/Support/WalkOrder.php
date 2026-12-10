<?php

namespace App\Support;

use App\Models\Location;
use App\Models\Unit;
use Illuminate\Support\Collection;

/**
 * The order a picker walks a pick list's units in.
 *
 * Aisles are visited in order (A, B, C…), and each aisle is normally walked from bay 1 upwards.
 * But if the picker leaves one aisle past its halfway point, and the next aisle has a stop past
 * halfway too, walking back to the start of that aisle means walking its whole length twice. So
 * the picker crosses at the far end and walks that aisle from the far end back down instead:
 *
 *     A-05-1, B-04-1, B-05-1          becomes  A-05-1, B-05-1, B-04-1
 *     A-05-1, B-01-4, B-03-3, B-05-1  becomes  A-05-1, B-05-1, B-03-3, B-01-4
 *
 * If all of the next aisle's stops are in its near half, it's walked from the start as normal.
 *
 * "Past halfway" means the middle bay or beyond: bays 3, 4 and 5 of 5. From the middle bay it's no
 * further to carry on to the far end than to walk back, so it counts too. Shelves within a bay stay
 * in order either way: they're above each other, not further along.
 */
class WalkOrder
{
    /**
     * Sort units into walking order. Units with no shelf go last.
     *
     * @param  Collection<int, Unit>  $units  With their location loaded.
     * @return Collection<int, Unit>
     */
    public static function sort(Collection $units): Collection
    {
        $baysPerAisle = Location::query()
            ->whereIn('aisle', $units->pluck('location.aisle')->filter()->unique())
            ->groupBy('aisle')
            ->selectRaw('aisle, max(bay) as bays')
            ->pluck('bays', 'aisle');

        [$shelved, $unshelved] = $units->partition(fn (Unit $unit) => $unit->location !== null);

        $walk = collect();
        $previous = null; // the last unit picked, and its aisle's bay count

        foreach ($shelved->groupBy('location.aisle')->sortKeys() as $aisle => $aisleUnits) {
            $bays = (int) $baysPerAisle[$aisle];
            $forwards = self::byBay($aisleUnits, descending: false);

            // Left the last aisle at its far end, and this aisle has something at its far end too.
            $reverse = $previous !== null
                && self::pastHalfway($previous['unit']->location->bay, $previous['bays'])
                && self::pastHalfway($forwards->last()->location->bay, $bays);

            $aisleWalk = $reverse ? self::byBay($aisleUnits, descending: true) : $forwards;

            $walk->push(...$aisleWalk);
            $previous = ['unit' => $aisleWalk->last(), 'bays' => $bays];
        }

        return $walk->concat($unshelved->sortBy('id'))->values();
    }

    /**
     * Whether a bay is at or beyond the middle of an aisle with this many bays.
     */
    public static function pastHalfway(int $bay, int $bays): bool
    {
        return $bay >= ($bays + 1) / 2;
    }

    /**
     * One aisle's units by bay, near end first or far end first. Shelves, then unit id, always ascending.
     *
     * @param  Collection<int, Unit>  $units
     * @return Collection<int, Unit>
     */
    private static function byBay(Collection $units, bool $descending): Collection
    {
        return $units->sortBy([
            fn (Unit $a, Unit $b) => $descending
                ? $b->location->bay <=> $a->location->bay
                : $a->location->bay <=> $b->location->bay,
            fn (Unit $a, Unit $b) => $a->location->shelf <=> $b->location->shelf,
            fn (Unit $a, Unit $b) => $a->id <=> $b->id,
        ])->values();
    }
}
