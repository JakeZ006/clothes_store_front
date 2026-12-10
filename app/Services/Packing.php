<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Packaging;
use App\Models\Pigeonhole;
use App\Models\Unit;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Packing: which orders are ready, and what a packer needs to pack one: its garments, what they
 * should weigh and the packaging to use.
 *
 * An order is ready once consolidation has every one of its units in (status consolidated).
 * Weights are the garments' own, copied onto each order line when bought. Weight only decides
 * which packaging can carry the clothing (packaging has no weight of its own), and at packing it
 * catches a missing or extra garment.
 */
class Packing
{
    /** Weighed garments may be this far (percent) from the expected weight… */
    public const TOLERANCE_PERCENT = 10;

    /** …and never less than this many grams. */
    public const MIN_TOLERANCE = 50;

    public function __construct(private ShippingLabel $labels) {}

    /**
     * The smallest packaging that holds this many units of this total weight (grams), or null if
     * nothing is big enough.
     */
    public function recommend(int $units, int $grams): ?Packaging
    {
        return Packaging::smallestFirst()->get()->first(fn (Packaging $packaging) => $packaging->fits($units, $grams));
    }

    /**
     * Orders ready to pack, oldest paid first, with where to collect each from.
     *
     * @return Collection<int, array{id: int, reference: string, customer_name: string, units: int, pigeonhole: string|null}>
     */
    public function ready(): Collection
    {
        return Order::query()
            ->where('status', Order::STATUS_CONSOLIDATED)
            ->with('pigeonhole')
            ->withCount('units')
            ->orderBy('paid_at')
            ->orderBy('id')
            ->get()
            ->map(fn (Order $order) => [
                'id' => $order->id,
                'reference' => $order->reference,
                'customer_name' => $order->customer_name,
                'units' => (int) $order->units_count,
                'pigeonhole' => $order->pigeonhole?->code,
            ]);
    }

    /**
     * Everything a packer needs for one order: its garments, expected weight and packaging.
     *
     * @return array<string, mixed>
     *
     * @throws ValidationException When there's no such order, or it isn't ready to pack.
     */
    public function prepare(int $orderId): array
    {
        $order = Order::with(['items', 'pigeonhole'])->find($orderId) ?? $this->fail("No order has the ID {$orderId}.");

        $this->ensureReady($order);

        $units = $order->units()->with('orderItem')->orderBy('id')->get();
        [$expected, $unknown] = $this->expectedWeight($order);
        $range = self::acceptedWeight($expected, $unknown);
        $options = Packaging::smallestFirst()->get();

        return [
            'id' => $order->id,
            'reference' => $order->reference,
            'customer_name' => $order->customer_name,
            'address_lines' => $order->addressLines(),
            'pigeonhole' => $order->pigeonhole?->code,
            'units' => $units->map(fn (Unit $unit) => [
                'id' => $unit->id,
                'product_name' => $unit->orderItem->product_name,
                'colour' => $unit->orderItem->colour,
                'size' => $unit->orderItem->size,
                'weight' => $unit->orderItem->weight,
            ]),
            'unit_count' => $units->count(),
            'expected_weight' => $expected,
            // Garments with no weight on record (old lines whose product has gone).
            'unknown_weight_units' => $unknown,
            // What Pack accepts: the page warns outside it before the server refuses.
            'weight_tolerance' => self::tolerance($expected),
            'min_weight' => $range['min'],
            'max_weight' => $range['max'],
            'packaging' => $options->first(fn (Packaging $packaging) => $packaging->fits($units->count(), $expected))
                ?->only(['id', 'name', 'max_units', 'max_weight']),
            // Fit is worked out on the page, against the weight as it's typed.
            'packaging_options' => $options->map(fn (Packaging $packaging) => $packaging->only(['id', 'name', 'max_units', 'max_weight'])),
        ];
    }

    /**
     * Pack an order at its weighed weight, in the packaging the packer chose (if it can take it)
     * or else the smallest that can. Its units and the order become packed, its pigeonhole is
     * freed, and its shipping label is made and stored. All or nothing: no label, no pack.
     *
     * @throws ValidationException When the order isn't ready, the weight is too far from what's
     *                             expected, or no packaging can carry it.
     */
    public function pack(int $orderId, int $grams, ?int $packagingId = null): Order
    {
        return DB::transaction(function () use ($orderId, $grams, $packagingId) {
            $order = Order::with('items')->lockForUpdate()->find($orderId) ?? $this->fail("No order has the ID {$orderId}.");

            $this->ensureReady($order);
            $this->checkWeight($order, $grams);

            $units = $order->units()->count();
            $packaging = $packagingId === null
                ? $this->recommend($units, $grams)
                : $this->chosen($packagingId, $units, $grams);

            if ($packaging === null) {
                $this->fail('Too heavy for any packaging ('.number_format($grams).' g): split the parcel.', 'weight');
            }

            // Off the pigeonhole too, so the grid counts only the next order's units in that slot.
            $order->units()->update(['status' => Unit::PACKED, 'pigeonhole_id' => null]);
            Pigeonhole::where('order_id', $order->id)->update(['order_id' => null]);

            $order->fill([
                'status' => Order::STATUS_PACKED,
                'packed_at' => now(),
                'packed_weight' => $grams,
                'packaging_id' => $packaging->id,
            ])->setRelation('packaging', $packaging);

            // The label shows the packed details, so it's made once they're set; then one save.
            $order->label_path = $this->labels->store($order);
            $order->save();

            return $order;
        });
    }

    /**
     * How far the weighed garments may be from the expected weight: 10%, but never under 50 g,
     * so a light single garment isn't refused over a scale's wobble.
     */
    public static function tolerance(int $expected): int
    {
        return max(self::MIN_TOLERANCE, (int) ceil($expected * self::TOLERANCE_PERCENT / 100));
    }

    /**
     * The weights Pack accepts. With some garments' weights unknown the expected weight is short
     * by theirs, so there's no upper limit then, only a lower one.
     *
     * @return array{min: int, max: int|null}
     */
    public static function acceptedWeight(int $expected, int $unknownUnits): array
    {
        $tolerance = self::tolerance($expected);

        return [
            'min' => $expected - $tolerance,
            'max' => $unknownUnits === 0 ? $expected + $tolerance : null,
        ];
    }

    /**
     * The packaging the packer picked instead of the recommendation, as long as it can take this
     * many garments at this weight: bigger than needed is fine, too small is refused.
     *
     * @throws ValidationException
     */
    private function chosen(int $packagingId, int $units, int $grams): Packaging
    {
        $packaging = Packaging::find($packagingId) ?? $this->fail('Choose packaging from the list.', 'packaging');

        if (! $packaging->fits($units, $grams)) {
            $this->fail(sprintf(
                "A %s can't take this: it holds %d %s up to %s g, and this is %d at %s g.",
                $packaging->name,
                $packaging->max_units,
                $packaging->max_units === 1 ? 'garment' : 'garments',
                number_format($packaging->max_weight),
                $units,
                number_format($grams),
            ), 'packaging');
        }

        return $packaging;
    }

    /**
     * The order's garments' total weight as bought (grams), and how many have no weight on record.
     *
     * @return array{0: int, 1: int}
     */
    private function expectedWeight(Order $order): array
    {
        return [
            (int) $order->items->sum(fn (OrderItem $item) => ($item->weight ?? 0) * $item->quantity),
            (int) $order->items->whereNull('weight')->sum('quantity'),
        ];
    }

    /**
     * Refuse a weight outside acceptedWeight(): a garment is probably missing or extra.
     *
     * @throws ValidationException
     */
    private function checkWeight(Order $order, int $grams): void
    {
        [$expected, $unknown] = $this->expectedWeight($order);
        $range = self::acceptedWeight($expected, $unknown);
        $about = 'Weighs '.number_format($grams).' g, expected about '.number_format($expected).' g';

        if ($grams < $range['min']) {
            $this->fail("{$about}: check for a missing garment.", 'weight');
        }

        if ($range['max'] !== null && $grams > $range['max']) {
            $this->fail("{$about}: check for an extra garment.", 'weight');
        }
    }

    /**
     * @throws ValidationException When the order isn't consolidated.
     */
    private function ensureReady(Order $order): void
    {
        match (true) {
            $order->status === Order::STATUS_CONSOLIDATED => null,
            in_array($order->status, [Order::STATUS_PACKED, Order::STATUS_DISPATCHED], true) => $this->fail("Order {$order->id} has already been packed."),
            in_array($order->status, Order::RELEASING_STATUSES, true) => $this->fail("Order {$order->id} was {$order->status}: don't pack it."),
            default => $this->fail(vsprintf("Order {$order->id} isn't ready to pack: %d of %d garments are in.", $order->unitProgress())),
        };
    }

    /**
     * @throws ValidationException
     */
    private function fail(string $message, string $key = 'order'): never
    {
        throw ValidationException::withMessages([$key => $message]);
    }
}
