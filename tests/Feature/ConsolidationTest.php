<?php

use App\Enums\StockAlert;
use App\Models\Order;
use App\Models\PickList;
use App\Models\Pigeonhole;
use App\Models\Product;
use App\Models\Unit;
use App\Models\User;
use App\Services\Consolidation;
use App\Services\Picking;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->consolidation = app(Consolidation::class);
    $this->picker = User::factory()->picker()->create();
    $this->shelf = shelfAt('A', 3, 2);
    $this->jacket = Product::factory()->create(['name' => 'Jacket']);
    stockUp($this->jacket, $this->shelf, 50);

    // Made out of order: a free pigeonhole is chosen by code, not by id.
    $this->ph02 = Pigeonhole::factory()->create(['code' => 'PH-02']);
    $this->ph01 = Pigeonhole::factory()->create(['code' => 'PH-01']);
});

describe('scanning a unit', function () {
    test('a single-unit order goes straight to packing and is consolidated', function () {
        $order = paidOrder([[$this->jacket, 1]]);
        pickEverything($this->picker);
        $unit = $order->units->sole();

        $result = $this->consolidation->scan($unit->id);

        expect($result)->toMatchArray([
            'unit_id' => $unit->id,
            'destination' => 'packing',
            'pigeonhole' => null,
            'units_in' => 1,
            'units_total' => 1,
            'complete' => true,
            'repeat' => false,
        ])
            ->and($unit->fresh()->status)->toBe('consolidated')
            ->and($unit->fresh()->pigeonhole_id)->toBeNull()
            ->and($order->fresh()->status)->toBe('consolidated')
            ->and(Pigeonhole::whereNotNull('order_id')->count())->toBe(0);
    });

    test('one line with quantity 3 is 3 garments, so it gets a pigeonhole', function () {
        $order = paidOrder([[$this->jacket, 3]]);
        pickEverything($this->picker);
        [$first, $second, $third] = $order->units->all();

        $one = $this->consolidation->scan($first->id);
        $two = $this->consolidation->scan($second->id);

        expect($one)->toMatchArray(['destination' => 'pigeonhole', 'pigeonhole' => 'PH-01', 'units_in' => 1, 'units_total' => 3, 'complete' => false])
            ->and($two)->toMatchArray(['pigeonhole' => 'PH-01', 'units_in' => 2, 'complete' => false])
            ->and($this->ph01->fresh()->order_id)->toBe($order->id)
            ->and($order->fresh()->status)->toBe('picking');

        $three = $this->consolidation->scan($third->id);

        expect($three)->toMatchArray(['pigeonhole' => 'PH-01', 'units_in' => 3, 'complete' => true])
            ->and($order->fresh()->status)->toBe('consolidated')
            ->and(Unit::where('pigeonhole_id', $this->ph01->id)->count())->toBe(3);
    });

    test('two orders get different pigeonholes', function () {
        $first = paidOrder([[$this->jacket, 2]], minutesAgo: 10);
        $second = paidOrder([[$this->jacket, 2]]);
        pickEverything($this->picker);

        $a = $this->consolidation->scan($first->units->first()->id);
        $b = $this->consolidation->scan($second->units->first()->id);

        expect($a['pigeonhole'])->toBe('PH-01')
            ->and($b['pigeonhole'])->toBe('PH-02');
    });

    test('says so when no pigeonhole is free, and changes nothing', function () {
        $this->ph01->update(['order_id' => paidOrder([])->id]);
        $this->ph02->update(['order_id' => paidOrder([])->id]);
        $order = paidOrder([[$this->jacket, 2]]);
        pickEverything($this->picker);
        $unit = $order->units->first();

        expect(fn () => $this->consolidation->scan($unit->id))
            ->toThrow(ValidationException::class, 'No pigeonhole is free');

        expect($unit->fresh()->status)->toBe('picked')
            ->and($unit->fresh()->pigeonhole_id)->toBeNull();
    });

    test('scanning the same unit again repeats the answer and changes nothing', function () {
        $order = paidOrder([[$this->jacket, 2]]);
        pickEverything($this->picker);
        $unit = $order->units->first();
        $this->consolidation->scan($unit->id);

        $again = $this->consolidation->scan($unit->id);

        expect($again)->toMatchArray(['pigeonhole' => 'PH-01', 'units_in' => 1, 'repeat' => true])
            ->and(Pigeonhole::whereNotNull('order_id')->count())->toBe(1);
    });

    test('refuses a unit that has not been picked', function () {
        $unit = paidOrder([[$this->jacket, 1]])->units->sole();

        expect(fn () => $this->consolidation->scan($unit->id))
            ->toThrow(ValidationException::class, "Unit {$unit->id} hasn't been picked yet.");

        expect($unit->fresh()->status)->toBe('waiting');
    });

    test('refuses an unknown unit', function () {
        expect(fn () => $this->consolidation->scan(999999))
            ->toThrow(ValidationException::class, 'No unit has the ID 999999.');
    });

    test('a cancelled order\'s garment is sent back to its shelf', function () {
        $order = paidOrder([[$this->jacket, 2]]);
        pickEverything($this->picker);
        $order->update(['status' => Order::STATUS_CANCELLED]);
        $unit = $order->units->first();

        expect(fn () => $this->consolidation->scan($unit->id))
            ->toThrow(ValidationException::class, 'put this garment back on A-03-2');

        expect($unit->fresh()->status)->toBe('picked')
            ->and(Pigeonhole::whereNotNull('order_id')->count())->toBe(0);
    });
});

describe('consolidation routes', function () {
    beforeEach(fn () => $this->actingAs($this->picker));

    test('the page shows every pigeonhole and how full it is', function () {
        $order = paidOrder([[$this->jacket, 3]]);
        pickEverything($this->picker);
        $this->consolidation->scan($order->units->first()->id);
        $this->consolidation->scan($order->units->get(1)->id);

        $this->get('/consolidation')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Consolidation')
                ->where('pigeonholes.0.code', 'PH-01')
                ->where('pigeonholes.0.order_reference', $order->reference)
                ->where('pigeonholes.0.units_in', 2)
                ->where('pigeonholes.0.units_total', 3)
                ->where('pigeonholes.0.complete', false)
                ->where('pigeonholes.1.code', 'PH-02')
                ->where('pigeonholes.1.order_reference', null)
                ->where('scan', null));
    });

    test('a scan comes back to the page with where the unit goes', function () {
        $order = paidOrder([[$this->jacket, 1]]);
        pickEverything($this->picker);
        $unit = $order->units->sole();

        $this->post('/consolidation/scan', ['unit_id' => $unit->id])
            ->assertRedirect('/consolidation')
            ->assertSessionHasNoErrors();

        $this->get('/consolidation')->assertInertia(fn (Assert $page) => $page
            ->where('scan.unit_id', $unit->id)
            ->where('scan.destination', 'packing'));

        // Flashed: gone on the next visit.
        $this->get('/consolidation')->assertInertia(fn (Assert $page) => $page->where('scan', null));
    });

    test('shows the user\'s most recent picked list with each unit\'s ID and where it went', function () {
        $order = paidOrder([[$this->jacket, 2]]);
        pickEverything($this->picker);
        [$first, $second] = $order->units->all();
        $this->consolidation->scan($first->id);
        $list = $first->fresh()->pickList;

        $this->get('/consolidation')->assertInertia(fn (Assert $page) => $page
            ->where('recentList.id', $list->id)
            ->where('recentList.units.0.id', $first->id)
            ->where('recentList.units.0.status', 'consolidated')
            ->where('recentList.units.0.pigeonhole', 'PH-01')
            ->where('recentList.units.0.product_name', 'Jacket')
            ->where('recentList.units.1.id', $second->id)
            ->where('recentList.units.1.status', 'picked')
            ->where('recentList.units.1.pigeonhole', null));
    });

    test('the recent list is the user\'s own, latest, and has something picked on it', function () {
        // Someone else's list never shows.
        paidOrder([[$this->jacket, 1]]);
        pickEverything(User::factory()->picker()->create());
        $this->get('/consolidation')->assertInertia(fn (Assert $page) => $page->where('recentList', null));

        // Two lists of the user's own: the later one shows.
        paidOrder([[$this->jacket, 1]]);
        pickEverything($this->picker);
        paidOrder([[$this->jacket, 1]]);
        pickEverything($this->picker);
        $latest = PickList::where('user_id', $this->picker->id)->latest('id')->value('id');

        // A list just started, with nothing picked yet, doesn't replace it.
        paidOrder([[$this->jacket, 1]]);
        app(Picking::class)->start($this->picker);

        $this->get('/consolidation')->assertInertia(fn (Assert $page) => $page
            ->where('recentList.id', $latest)
            ->has('recentList.units', 1));
    });

    test('a refused scan reports why', function (mixed $unitId, string $field) {
        $this->post('/consolidation/scan', ['unit_id' => $unitId])->assertSessionHasErrors($field);
    })->with([
        'unknown unit' => [999999, 'unit'],
        'empty box' => ['', 'unit_id'],
        'not a number' => ['abc', 'unit_id'],
    ]);

    test('consolidation pages are hidden from other IPs, even for pickers', function () {
        config(['admin.allowed_ips' => ['10.0.0.5']]);

        $this->get('/consolidation')->assertNotFound();
        $this->post('/consolidation/scan', ['unit_id' => 1])->assertNotFound();
    });

    test('customers cannot use consolidation', function () {
        $this->actingAs(User::factory()->create());

        $this->get('/consolidation')->assertNotFound();
        $this->post('/consolidation/scan', ['unit_id' => 1])->assertNotFound();
    });
});

describe('pigeonholes waiting on out-of-stock garments', function () {
    beforeEach(function () {
        $this->sold = Product::factory()->create(['name' => 'Sold Out Tee', 'colour' => 'red', 'size' => 'M']);
        $this->goneToo = Product::factory()->create(['name' => 'Gone Hoodie']);
    });

    test('one garment out of stock: a warning naming it', function () {
        $order = paidOrder([[$this->jacket, 2], [$this->sold, 1]]);
        pickEverything($this->picker); // the jackets; the tee has no stock, so it's skipped
        $this->consolidation->scan($order->units()->where('product_id', $this->jacket->id)->first()->id);

        $hole = $this->consolidation->pigeonholes()->firstWhere('code', 'PH-01');

        expect($hole['stock_alert'])->toBe(StockAlert::Warning)
            ->and($hole['out_of_stock'])->toBe(['Sold Out Tee (red, M)']);
    });

    test('two or more out of stock: danger', function () {
        $order = paidOrder([[$this->jacket, 1], [$this->sold, 1], [$this->goneToo, 1]]);
        pickEverything($this->picker);
        $this->consolidation->scan($order->units()->where('product_id', $this->jacket->id)->sole()->id);

        $hole = $this->consolidation->pigeonholes()->firstWhere('code', 'PH-01');

        expect($hole['stock_alert'])->toBe(StockAlert::Danger)
            ->and($hole['out_of_stock'])->toHaveCount(2);
    });

    test('nothing out of stock: no alert, and none on a free pigeonhole', function () {
        $order = paidOrder([[$this->jacket, 2]]);
        pickEverything($this->picker);
        $this->consolidation->scan($order->units->first()->id);

        $grid = $this->consolidation->pigeonholes();

        expect($grid->firstWhere('code', 'PH-01')['stock_alert'])->toBeNull()
            ->and($grid->firstWhere('code', 'PH-02')['stock_alert'])->toBeNull()
            ->and($grid->firstWhere('code', 'PH-02')['out_of_stock'])->toBe([]);
    });

    test('stock coming back clears the alert', function () {
        $order = paidOrder([[$this->jacket, 1], [$this->sold, 1]]);
        pickEverything($this->picker);
        $this->consolidation->scan($order->units()->where('product_id', $this->jacket->id)->sole()->id);

        stockUp($this->sold, shelfAt('B', 1, 1), 3);

        expect($this->consolidation->pigeonholes()->firstWhere('code', 'PH-01')['stock_alert'])->toBeNull();
    });

    test('the page sends the alert and what is out of stock', function () {
        $order = paidOrder([[$this->jacket, 2], [$this->sold, 1]]);
        pickEverything($this->picker);
        $this->consolidation->scan($order->units()->where('product_id', $this->jacket->id)->first()->id);
        $this->actingAs($this->picker);

        $this->get('/consolidation')->assertInertia(fn (Assert $page) => $page
            ->where('pigeonholes.0.stock_alert', 'warning')
            ->where('pigeonholes.0.out_of_stock', ['Sold Out Tee (red, M)']));
    });
});

test('the alert: one is a warning; two or more, or all of an order, is danger', function (int $outOfStock, int $total, ?StockAlert $alert) {
    expect(StockAlert::for($outOfStock, $total))->toBe($alert);
})->with([
    'none' => [0, 3, null],
    'one of three' => [1, 3, StockAlert::Warning],
    'two of three' => [2, 3, StockAlert::Danger],
    'three of three' => [3, 3, StockAlert::Danger],
    'the only garment' => [1, 1, StockAlert::Danger],
]);
