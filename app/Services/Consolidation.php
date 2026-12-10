<?php

namespace App\Services;

use App\Enums\StockAlert;
use App\Models\Order;
use App\Models\Pigeonhole;
use App\Models\Unit;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Every change to consolidation goes through here: telling the operator where a picked garment
 * goes, and gathering an order's garments in one pigeonhole until they've all arrived.
 *
 * An order with a single unit has nothing to wait for, so it goes straight to packing. An order
 * with more (whether several lines or one line with quantity 3) gets a pigeonhole on its first
 * scan and keeps it until it's packed, when packing frees it.
 */
class Consolidation
{
    public function __construct(private Picking $picking) {}

    /**
     * Order statuses whose units can be consolidated.
     *
     * @var list<string>
     */
    private const LIVE_ORDER_STATUSES = [Order::STATUS_PICKING, Order::STATUS_CONSOLIDATED];

    /**
     * Scan a unit in and say where it goes.
     *
     * Scanning a unit that's already in returns the same answer again, with repeat set, and
     * changes nothing: a garment scanned twice shouldn't stop the operator.
     *
     * @return array{unit_id: int, destination: 'packing'|'pigeonhole', pigeonhole: string|null, order_reference: string, units_in: int, units_total: int, complete: bool, repeat: bool}
     *
     * @throws ValidationException When the unit can't be consolidated, or no pigeonhole is free.
     */
    public function scan(int $unitId): array
    {
        return DB::transaction(function () use ($unitId) {
            $unit = Unit::with('order')->lockForUpdate()->find($unitId);

            if ($unit === null) {
                $this->fail("No unit has the ID {$unitId}.");
            }

            $order = $unit->order;
            $progress = $order->unitProgress();

            if (in_array($unit->status, [Unit::CONSOLIDATED, Unit::PACKED], true)) {
                return $this->answer($unit, $unit->pigeonhole, $progress, repeat: true);
            }

            if (in_array($order->status, Order::RELEASING_STATUSES, true)) {
                $shelf = $unit->location?->code();

                $this->fail("Order {$order->reference} was {$order->status}: put this garment back".($shelf ? " on {$shelf}." : ' on its shelf.'));
            }

            if ($unit->status !== Unit::PICKED || ! in_array($order->status, self::LIVE_ORDER_STATUSES, true)) {
                $this->fail("Unit {$unit->id} hasn't been picked yet.");
            }

            // A single garment has nothing to wait for: straight to packing, no pigeonhole.
            $pigeonhole = $progress['total'] > 1 ? $this->pigeonholeFor($order) : null;

            $unit->update(['status' => Unit::CONSOLIDATED, 'pigeonhole_id' => $pigeonhole?->id]);
            $progress['in']++;

            if ($progress['in'] === $progress['total']) {
                $order->update(['status' => Order::STATUS_CONSOLIDATED]);
            }

            return $this->answer($unit, $pigeonhole, $progress, repeat: false);
        });
    }

    /**
     * Every pigeonhole in code order, with the order in it, how many of its units have arrived,
     * and whether any it's still waiting for are out of stock (so it may never fill).
     *
     * stock_alert: see App\Enums\StockAlert (null when nothing is out of stock).
     *
     * @return Collection<int, array{id: int, code: string, order_reference: string|null, units_in: int, units_total: int, complete: bool, out_of_stock: list<string>, stock_alert: StockAlert|null}>
     */
    public function pigeonholes(): Collection
    {
        $pigeonholes = Pigeonhole::query()->orderBy('code')->with('order.units.orderItem')->get();

        // Only these orders' garments matter, so only they are checked against stock.
        $units = $pigeonholes->pluck('order.units')->filter()->flatten(1);
        $outOfStock = array_flip($this->picking->outOfStock($units));

        return $pigeonholes->map(fn (Pigeonhole $pigeonhole) => $this->gridRow($pigeonhole, $outOfStock));
    }

    /**
     * One pigeonhole on the grid.
     *
     * @param  array<int, int>  $outOfStock  Ids of units that can't be picked, as keys.
     * @return array{id: int, code: string, order_reference: string|null, units_in: int, units_total: int, complete: bool, out_of_stock: list<string>, stock_alert: StockAlert|null}
     */
    private function gridRow(Pigeonhole $pigeonhole, array $outOfStock): array
    {
        $units = $pigeonhole->order->units ?? new Collection; // a free slot has no order
        $in = $units->where('pigeonhole_id', $pigeonhole->id)->count();

        // The order's garments that can't be picked: what this slot may wait for forever.
        $missing = array_values($units
            ->filter(fn (Unit $unit) => isset($outOfStock[$unit->id]))
            ->map(fn (Unit $unit) => "{$unit->orderItem->product_name} ({$unit->orderItem->colour}, {$unit->orderItem->size})")
            ->all());

        return [
            'id' => $pigeonhole->id,
            'code' => $pigeonhole->code,
            'order_reference' => $pigeonhole->order?->reference,
            'units_in' => $in,
            'units_total' => $units->count(),
            'complete' => $pigeonhole->order !== null && $in >= $units->count(),
            'out_of_stock' => $missing,
            'stock_alert' => StockAlert::for(count($missing), $units->count()),
        ];
    }

    /**
     * The order's pigeonhole, or the first free one (by code), now given to the order.
     *
     * @throws ValidationException When no pigeonhole is free.
     */
    private function pigeonholeFor(Order $order): Pigeonhole
    {
        $existing = Pigeonhole::where('order_id', $order->id)->first();

        if ($existing !== null) {
            return $existing;
        }

        // lockForUpdate: under a database that supports it, a second scan at the same moment waits
        // here, then sees this slot taken.
        $free = Pigeonhole::whereNull('order_id')->orderBy('code')->lockForUpdate()->first();

        if ($free === null) {
            $this->fail('No pigeonhole is free. Pack a complete order to free one up.');
        }

        // Guarded on order_id, so a slot claimed by another scan at the same moment is never shared.
        $claimed = Pigeonhole::whereKey($free->id)->whereNull('order_id')->update(['order_id' => $order->id]);

        if ($claimed === 0) {
            $this->fail('Another scan took that pigeonhole at the same moment. Please scan again.');
        }

        $free->order_id = $order->id;

        return $free;
    }

    /**
     * Where a scanned-in unit goes, and how far its order has got.
     *
     * @param  array{in: int, total: int}  $progress
     * @return array{unit_id: int, destination: 'packing'|'pigeonhole', pigeonhole: string|null, order_reference: string, units_in: int, units_total: int, complete: bool, repeat: bool}
     */
    private function answer(Unit $unit, ?Pigeonhole $pigeonhole, array $progress, bool $repeat): array
    {
        return [
            'unit_id' => $unit->id,
            'destination' => $pigeonhole ? 'pigeonhole' : 'packing',
            'pigeonhole' => $pigeonhole?->code,
            'order_reference' => $unit->order->reference,
            'units_in' => $progress['in'],
            'units_total' => $progress['total'],
            'complete' => $progress['in'] === $progress['total'],
            'repeat' => $repeat,
        ];
    }

    /**
     * @throws ValidationException
     */
    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['unit' => $message]);
    }
}
