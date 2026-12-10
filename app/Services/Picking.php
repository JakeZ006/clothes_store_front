<?php

namespace App\Services;

use App\Enums\PickListCancelReason;
use App\Exceptions\PickListConflict;
use App\Models\Order;
use App\Models\PickList;
use App\Models\Stock;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\DetectsConcurrencyErrors;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Every change to picking goes through here: handing out pick lists, and picking their units.
 * Keeps shelf stock, unit statuses and order statuses in step.
 *
 * A unit joins a list with the shelf to take it from. Stock leaves that shelf when the picker
 * marks the unit picked; until then the unit counts as promised, so two lists are never sent
 * for the same last garment on a shelf. Customers don't see units that are ordered but not
 * yet picked (Product::withAvailableQuantity()); picking sees the full shelf.
 */
class Picking
{
    // causedByConcurrencyError(): deadlocks, lock wait timeouts and "database is locked".
    use DetectsConcurrencyErrors;

    /**
     * Most units one picker is handed at a time.
     */
    public const UNITS_PER_LIST = 10;

    /**
     * How many times start() tries before telling the picker to try again: each failed try lost
     * a race with another picker asking at the same moment.
     */
    public const START_ATTEMPTS = 5;

    /**
     * Order statuses whose waiting units can be picked.
     *
     * @var list<string>
     */
    private const PICKABLE_ORDER_STATUSES = [Order::STATUS_PAID, Order::STATUS_PICKING];

    /**
     * Hand a picker up to UNITS_PER_LIST waiting units, oldest paid order first, each with the
     * shelf to take it from, in walking order.
     *
     * Units whose product has no free stock on any shelf are skipped and left waiting. A picker
     * who already has an open list gets that one back instead of a second.
     *
     * @throws ValidationException When there's nothing that can be picked right now.
     */
    public function start(User $picker, int $maxUnits = self::UNITS_PER_LIST): PickList
    {
        for ($attempt = 1; ; $attempt++) {
            try {
                return $this->claimList($picker, $maxUnits);
            } catch (Throwable $exception) {
                if (! $this->lostRace($exception)) {
                    throw $exception;
                }

                if ($attempt >= self::START_ATTEMPTS) {
                    throw ValidationException::withMessages([
                        'pick_list' => 'Other pickers are taking units right now. Please try again.',
                    ]);
                }

                // Wait a little (longer each time, out of step with anyone else retrying), then
                // try again with fresh units.
                usleep(random_int(25_000, 75_000) * $attempt);
            }
        }
    }

    /**
     * One try at start(): read the waiting units, claim up to $maxUnits of them on a new list.
     *
     * Two pickers asking at once can't share a unit: MySQL and Postgres make the second wait at
     * lockForUpdate(); SQLite, with no row locks, queues whole transactions instead
     * (transaction_mode IMMEDIATE in config/database.php). The claim is guarded too: it only
     * takes units still on no list, and throws PickListConflict rather than share one.
     *
     * @throws PickListConflict When another picker took one of these units first.
     * @throws ValidationException When there's nothing that can be picked right now.
     */
    private function claimList(User $picker, int $maxUnits): PickList
    {
        return DB::transaction(function () use ($picker, $maxUnits) {
            // One list at a time: a picker who already has one carries on with it.
            $open = PickList::open()->where('user_id', $picker->id)->oldest()->first();

            if ($open !== null) {
                return $open;
            }

            $assigned = []; // unit id => [location id, order id]

            foreach ($this->walkQueue($this->waitingUnits()->lockForUpdate()) as [$unit, $locationId]) {
                if ($locationId !== null) {
                    $assigned[$unit->id] = [$locationId, $unit->order_id];
                }

                if (count($assigned) >= $maxUnits) {
                    break;
                }
            }

            if ($assigned === []) {
                throw ValidationException::withMessages([
                    'pick_list' => 'There are no units ready to pick right now.',
                ]);
            }

            $pickList = PickList::create(['user_id' => $picker->id, 'picker_name' => $picker->name]);

            // Guarded on pick_list_id: if any unit was handed out elsewhere meanwhile, take none.
            $claimed = Unit::whereKey(array_keys($assigned))
                ->whereNull('pick_list_id')
                ->update(['pick_list_id' => $pickList->id]);

            if ($claimed !== count($assigned)) {
                throw new PickListConflict('Another pick list took some of these units first.');
            }

            // Each unit's shelf: one update per shelf rather than per unit.
            foreach (collect($assigned)->groupBy(fn (array $assignment) => $assignment[0], preserveKeys: true) as $locationId => $units) {
                Unit::whereKey($units->keys())->update(['location_id' => $locationId]);
            }

            Order::whereKey(array_unique(array_column($assigned, 1)))
                ->where('status', Order::STATUS_PAID)
                ->update(['status' => Order::STATUS_PICKING]);

            return $pickList;
        });
    }

    /**
     * Whether start() lost a race with another picker, so trying again may work.
     *
     * Not a SQLite "database is locked": that comes only after busy_timeout has already been
     * waited out, so trying again would just make the picker wait several times as long.
     */
    private function lostRace(Throwable $exception): bool
    {
        if ($exception instanceof PickListConflict) {
            return true;
        }

        return $this->causedByConcurrencyError($exception) && DB::getDriverName() !== 'sqlite';
    }

    /**
     * Mark a unit picked: it's off its shelf, which loses 1 from its stock.
     *
     * The list completes itself when its last unit is picked.
     *
     * @throws ValidationException When the unit isn't on an open list, is already picked, or its shelf is empty.
     */
    public function pick(Unit $unit): void
    {
        DB::transaction(function () use ($unit) {
            $unit = Unit::with('pickList')->lockForUpdate()->findOrFail($unit->id);

            $this->ensureOnOpenList($unit);

            if ($unit->status !== Unit::WAITING) {
                throw ValidationException::withMessages(['unit' => 'That unit has already been picked.']);
            }

            $stock = Stock::where('product_id', $unit->product_id)
                ->where('location_id', $unit->location_id)
                ->lockForUpdate()
                ->first();

            if ($stock === null || $stock->quantity < 1) {
                throw ValidationException::withMessages([
                    'unit' => 'The shelf shows none left. Ask a supervisor to check the stock.',
                ]);
            }

            $stock->decrement('quantity');
            $unit->update(['status' => Unit::PICKED, 'picked_at' => now()]);

            $unitsLeft = Unit::where('pick_list_id', $unit->pick_list_id)
                ->where('status', Unit::WAITING)
                ->exists();

            if (! $unitsLeft) {
                $unit->pickList->update(['completed_at' => now()]);
            }
        });
    }

    /**
     * Undo a pick made by mistake: the unit goes back on its shelf and is waiting again.
     *
     * @throws ValidationException When the list is complete or the unit isn't picked.
     */
    public function unpick(Unit $unit): void
    {
        DB::transaction(function () use ($unit) {
            $unit = Unit::with('pickList')->lockForUpdate()->findOrFail($unit->id);

            $this->ensureOnOpenList($unit);

            if ($unit->status !== Unit::PICKED) {
                throw ValidationException::withMessages(['unit' => "That unit hasn't been picked yet."]);
            }

            Stock::where('product_id', $unit->product_id)
                ->where('location_id', $unit->location_id)
                ->increment('quantity');

            $unit->update(['status' => Unit::WAITING, 'picked_at' => null]);
        });
    }

    /**
     * Abandon an open pick list: the units still to pick go back in the queue, and the list is
     * marked cancelled with the reason given. It keeps its row, so there's a record of when and why.
     *
     * Units picked but not yet scanned in go back on their shelf, as with unpick(), so the picker
     * must return them there. Units already scanned in at consolidation stay where they are (in
     * their pigeonhole, or on the packing bench) and stay on this list as a record: they're out of
     * the picker's hands, and putting them back in the queue would pick them a second time.
     *
     * Orders this list started picking go back to paid if nothing of theirs is on another list,
     * picked or further along.
     *
     * @throws ValidationException When the list is already complete or cancelled.
     */
    public function cancel(PickList $pickList, PickListCancelReason $reason): void
    {
        DB::transaction(function () use ($pickList, $reason) {
            $pickList = PickList::lockForUpdate()->findOrFail($pickList->id);

            if (! $pickList->isOpen()) {
                throw ValidationException::withMessages([
                    'pick_list' => $pickList->isCancelled()
                        ? 'That pick list has already been cancelled.'
                        : 'That pick list is already complete.',
                ]);
            }

            // Only what's still with the picker: waiting on the shelf, or picked and in their hands.
            $units = Unit::where('pick_list_id', $pickList->id)
                ->whereIn('status', [Unit::WAITING, Unit::PICKED])
                ->lockForUpdate()
                ->get();

            // Picked garments go back on their shelves: one update per shelf.
            $picked = $units->where('status', Unit::PICKED)->groupBy(fn (Unit $unit) => "{$unit->product_id}:{$unit->location_id}");

            foreach ($picked as $shelfUnits) {
                Stock::where('product_id', $shelfUnits->first()->product_id)
                    ->where('location_id', $shelfUnits->first()->location_id)
                    ->increment('quantity', $shelfUnits->count());
            }

            Unit::whereKey($units->modelKeys())->update([
                'status' => Unit::WAITING,
                'pick_list_id' => null,
                'location_id' => null,
                'picked_at' => null,
            ]);

            Order::whereKey($units->pluck('order_id')->unique()->values())
                ->where('status', Order::STATUS_PICKING)
                ->whereDoesntHave('units', fn (Builder $query) => $query
                    ->whereNotNull('pick_list_id')
                    ->orWhere('status', '!=', Unit::WAITING))
                ->update(['status' => Order::STATUS_PAID]);

            $pickList->update(['cancelled_at' => now(), 'cancel_reason' => $reason]);
        });
    }

    /**
     * Delete a cancelled pick list's record, e.g. one started by mistake. Its units already went
     * back to the queue when it was cancelled, so nothing else changes.
     *
     * @throws ValidationException When the list isn't cancelled: open and completed lists stay.
     */
    public function removeCancelled(PickList $pickList): void
    {
        DB::transaction(function () use ($pickList) {
            $pickList = PickList::lockForUpdate()->findOrFail($pickList->id);

            if (! $pickList->isCancelled()) {
                throw ValidationException::withMessages([
                    'pick_list' => 'Only a cancelled pick list can be removed.',
                ]);
            }

            // Cancelling took every unit off it; this is a guard, not a step that's expected to do anything.
            Unit::where('pick_list_id', $pickList->id)->update(['pick_list_id' => null]);

            $pickList->delete();
        });
    }

    /**
     * Take a cancelled or failed order's unpicked units off open pick lists, so nobody walks to them.
     *
     * Units already picked stay on the list, so it shows what's in the picker's hands for that order.
     */
    public function dropOrder(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $openListIds = PickList::open()->pluck('id');

            Unit::where('order_id', $order->id)
                ->where('status', Unit::WAITING)
                ->whereIn('pick_list_id', $openListIds)
                ->update(['pick_list_id' => null, 'location_id' => null]);

            // A list left with nothing to pick is done.
            PickList::whereKey($openListIds)
                ->whereNotIn('id', Unit::where('status', Unit::WAITING)->whereNotNull('pick_list_id')->select('pick_list_id'))
                ->update(['completed_at' => now()]);
        });
    }

    /**
     * How many units are waiting to be picked and not on a list, split into those a new list can
     * take now and those whose product has no free stock on any shelf.
     *
     * @return array{ready: int, waiting_for_stock: int}
     */
    public function queue(): array
    {
        $ready = 0;
        $waitingForStock = 0;

        foreach ($this->walkQueue($this->waitingUnits()) as [, $locationId]) {
            $locationId === null ? $waitingForStock++ : $ready++;
        }

        return ['ready' => $ready, 'waiting_for_stock' => $waitingForStock];
    }

    /**
     * Which of these waiting units can't be picked now: no shelf has a free garment of their
     * product (after what open lists and older orders take), or their product no longer exists.
     * The same test start() uses, so these are exactly the units a new list would skip.
     *
     * @param  Collection<int, Unit>  $units
     * @return list<int> Unit ids.
     */
    public function outOfStock(Collection $units): array
    {
        $waiting = $units->filter(fn (Unit $unit) => $unit->status === Unit::WAITING && $unit->pick_list_id === null);

        // A unit with no product can never be picked; the rest depend on where they are in the queue.
        $ids = fn (Collection $units) => array_values($units->map(fn (Unit $unit) => $unit->id)->all());
        $outOfStock = $ids($waiting->whereNull('product_id'));
        $pending = array_flip($ids($waiting->whereNotNull('product_id')));

        if ($pending === []) {
            return $outOfStock;
        }

        // Walk the queue only as far as the last of these units: those after can't affect them.
        foreach ($this->walkQueue($this->waitingUnits()) as [$unit, $locationId]) {
            if (isset($pending[$unit->id])) {
                unset($pending[$unit->id]);

                if ($locationId === null) {
                    $outOfStock[] = $unit->id;
                }

                if ($pending === []) {
                    break;
                }
            }
        }

        return $outOfStock;
    }

    /**
     * Walk waiting units in order, sharing out free stock as a new list would: each unit gets the
     * first shelf (in walking order) with a garment left over, or null when none has.
     *
     * @param  Builder<Unit>  $units  Ordered oldest paid first.
     * @return \Generator<int, array{0: Unit, 1: int|null}>
     */
    private function walkQueue(Builder $units): \Generator
    {
        $shelves = $this->shelvesByProduct();
        $promised = $this->promisedStock(); // "product:location" => units already sent there

        foreach ($units->lazy() as $unit) {
            $locationId = null;

            foreach ($shelves->get($unit->product_id, []) as $shelf) {
                $key = "{$unit->product_id}:{$shelf['location_id']}";

                if ($shelf['quantity'] > $promised->get($key, 0)) {
                    $locationId = $shelf['location_id'];
                    $promised->put($key, $promised->get($key, 0) + 1);

                    break;
                }
            }

            yield [$unit, $locationId];
        }
    }

    /**
     * Units waiting to be picked and not on any list, from live orders, oldest paid first.
     *
     * @return Builder<Unit>
     */
    private function waitingUnits(): Builder
    {
        return Unit::query()
            ->select('units.*')
            ->join('orders', 'orders.id', '=', 'units.order_id')
            ->where('units.status', Unit::WAITING)
            ->whereNull('units.pick_list_id')
            ->whereNotNull('units.product_id')
            ->whereIn('orders.status', self::PICKABLE_ORDER_STATUSES)
            ->orderBy('orders.paid_at')
            ->orderBy('orders.id')
            ->orderBy('units.id');
    }

    /**
     * Every shelf with stock, per product, in walking order: aisle, then bay, then shelf. One
     * query for the whole walk rather than one per product.
     *
     * @return Collection<int, Collection<int, array{location_id: int, quantity: int}>>
     */
    private function shelvesByProduct(): Collection
    {
        // Plain rows, cast to whole numbers: some databases return numbers as strings.
        return DB::table('stock')
            ->join('location', 'location.id', '=', 'stock.location_id')
            ->where('stock.quantity', '>', 0)
            ->orderBy('location.aisle')
            ->orderBy('location.bay')
            ->orderBy('location.shelf')
            ->get(['stock.product_id', 'stock.location_id', 'stock.quantity'])
            ->groupBy(fn (object $row) => (int) $row->product_id)
            ->map(fn (Collection $rows) => $rows->map(fn (object $row) => [
                'location_id' => (int) $row->location_id,
                'quantity' => (int) $row->quantity,
            ])->values());
    }

    /**
     * Units on open lists that haven't been picked yet, per "product:location".
     *
     * @return Collection<string, int>
     */
    private function promisedStock(): Collection
    {
        // toBase(): plain rows of counts, not Unit models.
        return Unit::query()
            ->where('status', Unit::WAITING)
            ->whereNotNull('location_id')
            ->whereIn('pick_list_id', PickList::open()->select('id'))
            ->groupBy('product_id', 'location_id')
            ->selectRaw('product_id, location_id, count(*) as promised')
            ->toBase()
            ->get()
            ->mapWithKeys(fn (object $row) => ["{$row->product_id}:{$row->location_id}" => (int) $row->promised]);
    }

    /**
     * @throws ValidationException
     */
    private function ensureOnOpenList(Unit $unit): void
    {
        if ($unit->pickList === null || ! $unit->pickList->isOpen()) {
            throw ValidationException::withMessages(['unit' => 'That unit is not on an open pick list.']);
        }
    }
}
