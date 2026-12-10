<?php

use App\Enums\PickListCancelReason;
use App\Models\PickList;
use App\Models\Pigeonhole;
use App\Models\Product;
use App\Models\Stock;
use App\Models\Unit;
use App\Models\User;
use App\Services\Consolidation;
use App\Services\Picking;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Testing\AssertableInertia as Assert;

// paidOrder(), shelfAt() and stockUp() are in tests/Pest.php, shared with ConsolidationTest.

beforeEach(function () {
    $this->picking = app(Picking::class);
    $this->picker = User::factory()->picker()->create(['name' => 'Sam']);
    $this->b2 = shelfAt('B', 2, 1);
    $this->a1 = shelfAt('A', 1, 3);
    $this->a5 = shelfAt('A', 5, 1);
    $this->jacket = Product::factory()->create(['name' => 'Jacket']);
    $this->shirt = Product::factory()->create(['name' => 'Shirt']);
});

describe('generating a pick list', function () {
    test('takes at most 10 units', function () {
        stockUp($this->jacket, $this->a1, 50);
        paidOrder([[$this->jacket, 7]], minutesAgo: 10);
        paidOrder([[$this->jacket, 7]]);

        $list = $this->picking->start($this->picker);

        expect($list->units()->count())->toBe(10)
            ->and(Unit::whereNull('pick_list_id')->count())->toBe(4);
    });

    test('takes the oldest paid order first, and marks its order picking', function () {
        stockUp($this->jacket, $this->a1, 50);
        $newer = paidOrder([[$this->jacket, 1]], minutesAgo: 5);
        $older = paidOrder([[$this->jacket, 1]], minutesAgo: 60);

        $list = $this->picking->start($this->picker, maxUnits: 1);

        expect($list->units->sole()->order_id)->toBe($older->id)
            ->and($older->fresh()->status)->toBe('picking')
            ->and($newer->fresh()->status)->toBe('paid');
    });

    test('sorts units in walking order, each with its shelf', function () {
        stockUp($this->jacket, $this->b2, 10);
        stockUp($this->shirt, $this->a5, 10);
        stockUp(Product::find($this->shirt->id), $this->a1, 0); // empty shelf: never sent there
        paidOrder([[$this->jacket, 1], [$this->shirt, 2]]);

        $list = $this->picking->start($this->picker);

        expect($list->units->map(fn (Unit $unit) => [$unit->product_id, $unit->location_id])->all())
            ->toBe([
                [$this->shirt->id, $this->a5->id],
                [$this->shirt->id, $this->a5->id],
                [$this->jacket->id, $this->b2->id],
            ]);
    });

    test('moves to the next shelf when the first runs out', function () {
        stockUp($this->jacket, $this->a1, 1);
        stockUp($this->jacket, $this->a5, 5);
        paidOrder([[$this->jacket, 3]]);

        $list = $this->picking->start($this->picker);

        expect($list->units->pluck('location_id')->all())->toBe([$this->a1->id, $this->a5->id, $this->a5->id]);
    });

    test('skips units whose product has no stock anywhere, leaving them waiting', function () {
        stockUp($this->jacket, $this->a1, 5);
        stockUp($this->shirt, $this->a5, 0);
        $order = paidOrder([[$this->shirt, 1], [$this->jacket, 1]], minutesAgo: 60);

        $list = $this->picking->start($this->picker);

        expect($list->units->pluck('product_id')->all())->toBe([$this->jacket->id])
            ->and(Unit::where('product_id', $this->shirt->id)->sole()->pick_list_id)->toBeNull()
            ->and($this->picking->queue())->toBe(['ready' => 0, 'waiting_for_stock' => 1]);
    });

    test('a unit is only ever on one open list, and shelves are not over-promised', function () {
        stockUp($this->jacket, $this->a1, 2);
        paidOrder([[$this->jacket, 3]]);

        $first = $this->picking->start($this->picker);

        expect($first->units()->count())->toBe(2)
            ->and(fn () => $this->picking->start(User::factory()->picker()->create(['name' => 'Alex'])))->toThrow(ValidationException::class);

        expect(Unit::whereNotNull('pick_list_id')->count())->toBe(2)
            ->and(PickList::count())->toBe(1);
    });

    test('a unit taken by another picker mid-way is never shared: it tries again, then says so', function () {
        stockUp($this->jacket, $this->a1, 50);
        $taken = paidOrder([[$this->jacket, 1]], minutesAgo: 30)->units->sole();
        paidOrder([[$this->jacket, 2]], minutesAgo: 10);
        $other = PickList::factory()->create();

        // Every time this picker reads the waiting units, another picker's list claims the oldest
        // one before this picker can: a request arriving at the same moment, again and again.
        // (In one test process each try's rollback undoes the other claim too, so it's redone on
        // every read; StationConcurrencyTest races real processes.)
        $reads = 0;
        DB::listen(function (QueryExecuted $query) use (&$reads, $taken, $other) {
            if (str_contains($query->sql, 'inner join "orders"')) {
                $reads++;
                Unit::whereKey($taken->id)->update(['pick_list_id' => $other->id]);
            }
        });

        expect(fn () => $this->picking->start($this->picker))
            ->toThrow(ValidationException::class, 'Other pickers are taking units right now. Please try again.');

        expect($reads)->toBe(Picking::START_ATTEMPTS) // tried again each time it lost
            ->and(PickList::where('user_id', $this->picker->id)->exists())->toBeFalse() // nothing half-made
            ->and(Unit::where('pick_list_id', '!=', $other->id)->exists())->toBeFalse(); // nothing shared
    });

    test('ignores units of cancelled orders', function () {
        stockUp($this->jacket, $this->a1, 5);
        paidOrder([[$this->jacket, 1]])->update(['status' => 'cancelled']);

        expect(fn () => $this->picking->start($this->picker))->toThrow(ValidationException::class);
    });

    test('refuses when nothing is ready to pick', function () {
        expect(fn () => $this->picking->start($this->picker))->toThrow(ValidationException::class)
            ->and(PickList::count())->toBe(0);
    });
});

describe('picking a unit', function () {
    beforeEach(function () {
        $this->stock = stockUp($this->jacket, $this->a1, 5);
        $this->order = paidOrder([[$this->jacket, 2]]);
        $this->list = $this->picking->start($this->picker);
        [$this->first, $this->second] = $this->list->units->all();
    });

    test('records the shelf and takes 1 off its stock', function () {
        $this->picking->pick($this->first);

        $unit = $this->first->fresh();
        expect($unit->status)->toBe('picked')
            ->and($unit->picked_at)->not->toBeNull()
            ->and($unit->location_id)->toBe($this->a1->id)
            ->and($this->stock->fresh()->quantity)->toBe(4)
            ->and($this->list->fresh()->completed_at)->toBeNull();
    });

    test('the list completes itself when its last unit is picked', function () {
        $this->picking->pick($this->first);
        $this->picking->pick($this->second);

        expect($this->list->fresh()->completed_at)->not->toBeNull()
            ->and($this->stock->fresh()->quantity)->toBe(3)
            // Stays picking until consolidation.
            ->and($this->order->fresh()->status)->toBe('picking');
    });

    test('a unit cannot be picked twice', function () {
        $this->picking->pick($this->first);

        expect(fn () => $this->picking->pick($this->first))->toThrow(ValidationException::class)
            ->and($this->stock->fresh()->quantity)->toBe(4);
    });

    test('an empty shelf stops the pick without touching anything', function () {
        $this->stock->update(['quantity' => 0]);

        expect(fn () => $this->picking->pick($this->first))->toThrow(ValidationException::class)
            ->and($this->first->fresh()->status)->toBe('waiting');
    });

    test('undo puts the unit back on its shelf', function () {
        $this->picking->pick($this->first);
        $this->picking->unpick($this->first);

        expect($this->first->fresh()->status)->toBe('waiting')
            ->and($this->first->fresh()->picked_at)->toBeNull()
            ->and($this->stock->fresh()->quantity)->toBe(5);
    });

    test('a cancelled order loses its unpicked units from the list', function () {
        $this->picking->pick($this->first);

        $this->order->update(['status' => 'cancelled']);

        expect($this->first->fresh()->pick_list_id)->toBe($this->list->id) // picked: still in the picker's hands
            ->and($this->second->fresh()->pick_list_id)->toBeNull()
            ->and($this->list->fresh()->completed_at)->not->toBeNull(); // nothing left to pick
    });
});

describe('cancelling a pick list', function () {
    beforeEach(function () {
        $this->stock = stockUp($this->jacket, $this->a1, 5);
        $this->order = paidOrder([[$this->jacket, 2]]);
        $this->list = $this->picking->start($this->picker);
        [$this->first, $this->second] = $this->list->units->all();
    });

    test('puts every unit back in the queue and picked ones back on their shelf', function () {
        $this->picking->pick($this->first);

        $this->picking->cancel($this->list, PickListCancelReason::ShiftEnded);

        $list = $this->list->fresh();
        expect($list->cancelled_at)->not->toBeNull()
            ->and($list->cancel_reason)->toBe(PickListCancelReason::ShiftEnded)
            ->and($list->completed_at)->toBeNull()
            ->and(PickList::open()->count())->toBe(0)
            ->and($this->stock->fresh()->quantity)->toBe(5)
            ->and(Unit::where('status', 'waiting')->whereNull('pick_list_id')->whereNull('location_id')->count())->toBe(2)
            ->and($this->order->fresh()->status)->toBe('paid')
            ->and($this->picking->queue())->toBe(['ready' => 2, 'waiting_for_stock' => 0]);
    });

    test('garments already scanned in at consolidation stay in their pigeonhole', function () {
        $product = Product::factory()->create();
        $stock = stockUp($product, $this->b2, 10);
        Pigeonhole::factory()->create(['code' => 'PH-01']);
        $order = paidOrder([[$product, 3]], minutesAgo: 60);
        $this->picking->cancel($this->list, PickListCancelReason::Other); // the jacket list from beforeEach
        $list = $this->picking->start($this->picker);
        [$scanned, $picked, $waiting] = $list->units()->where('order_id', $order->id)->get()->all();
        $this->picking->pick($scanned);
        $this->picking->pick($picked);
        app(Consolidation::class)->scan($scanned->id); // into PH-01

        $this->picking->cancel($list, PickListCancelReason::ShiftEnded);

        // The scanned garment is in PH-01, not on a shelf: it stays consolidated there.
        expect($scanned->fresh()->status)->toBe('consolidated')
            ->and($scanned->fresh()->pigeonhole_id)->not->toBeNull()
            // The one picked but not scanned goes back on its shelf and in the queue, with the unpicked one.
            ->and($picked->fresh()->status)->toBe('waiting')
            ->and($waiting->fresh()->status)->toBe('waiting')
            ->and($stock->fresh()->quantity)->toBe(9) // 10 − 2 picked + 1 put back
            // Part of the order is in consolidation, so it's still being picked, and only 2 are left to pick.
            ->and($order->fresh()->status)->toBe('picking')
            ->and(Unit::where('order_id', $order->id)->where('status', 'waiting')->whereNull('pick_list_id')->count())->toBe(2);
    });

    test('the picker can start a new list straight after', function () {
        $this->picking->cancel($this->list, PickListCancelReason::StartedByMistake);

        $next = $this->picking->start($this->picker);

        expect($next->id)->not->toBe($this->list->id)
            ->and($next->units()->count())->toBe(2);
    });

    test('an order still being picked on another list stays picking', function () {
        $other = User::factory()->picker()->create();
        $this->picking->cancel($this->list, PickListCancelReason::Other);
        $this->picking->start($other, maxUnits: 1);
        $secondList = $this->picking->start($this->picker);

        $this->picking->cancel($secondList, PickListCancelReason::Other);

        expect($this->order->fresh()->status)->toBe('picking');
    });

    test('a list cannot be cancelled twice', function () {
        $this->picking->cancel($this->list, PickListCancelReason::StartedByMistake);

        expect(fn () => $this->picking->cancel($this->list, PickListCancelReason::Other))->toThrow(ValidationException::class)
            ->and($this->list->fresh()->cancel_reason)->toBe(PickListCancelReason::StartedByMistake);
    });

    test('a completed list cannot be cancelled', function () {
        $this->picking->pick($this->first);
        $this->picking->pick($this->second);

        expect(fn () => $this->picking->cancel($this->list, PickListCancelReason::Other))->toThrow(ValidationException::class)
            ->and($this->stock->fresh()->quantity)->toBe(3)
            ->and($this->first->fresh()->status)->toBe('picked');
    });
});

describe('picking routes', function () {
    // Picking pages are for logged-in pickers (and admins) on an allowed IP.
    beforeEach(fn () => $this->actingAs($this->picker));

    test('the picking page shows lists and the queue', function () {
        stockUp($this->jacket, $this->a1, 5);
        paidOrder([[$this->jacket, 2]]);
        paidOrder([[$this->shirt, 1]]); // no stock anywhere
        $open = PickList::factory()->create(['picker_name' => 'Alex']);
        $done = PickList::factory()->completed()->create(['picker_name' => 'Jo']);

        $this->get('/picking')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Picking')
                ->where('openLists.0.id', $open->id)
                ->where('openLists.0.picker_name', 'Alex')
                ->where('completedLists.0.id', $done->id)
                ->where('readyUnits', 2)
                ->where('waitingForStockUnits', 1)
                ->where('myOpenListId', null));
    });

    test('generating a list makes it for the logged-in picker and opens it', function () {
        stockUp($this->jacket, $this->a1, 5);
        paidOrder([[$this->jacket, 1]]);

        $response = $this->post('/picking');

        $list = PickList::sole();
        $response->assertRedirect("/picking/{$list->id}");
        expect($list->user_id)->toBe($this->picker->id)
            ->and($list->picker_name)->toBe('Sam');

        $this->get("/picking/{$list->id}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('PickList')
                ->where('pickList.picker_name', 'Sam')
                ->where('pickList.units.0.location', ['aisle' => 'A', 'bay' => 1, 'shelf' => 3])
                ->where('pickList.units.0.product_name', 'Jacket')
                ->where('pickList.units.0.status', 'waiting'));

        $this->get('/picking')->assertInertia(fn (Assert $page) => $page->where('myOpenListId', $list->id));
    });

    test('a picker with an open list is sent back to it instead of getting a second', function () {
        stockUp($this->jacket, $this->a1, 5);
        paidOrder([[$this->jacket, 1]]);
        paidOrder([[$this->jacket, 1]]);
        $first = $this->picking->start($this->picker, maxUnits: 1);

        $this->post('/picking')->assertRedirect("/picking/{$first->id}");

        expect(PickList::count())->toBe(1);
    });

    test('says so when there is nothing to pick', function () {
        $this->post('/picking')->assertSessionHasErrors('pick_list');

        expect(PickList::count())->toBe(0);
    });

    test('pick and undo go through the routes', function () {
        $stock = stockUp($this->jacket, $this->a1, 5);
        paidOrder([[$this->jacket, 1]]);
        $unit = $this->picking->start($this->picker)->units->sole();

        $this->post("/picking/units/{$unit->id}/pick")->assertRedirect();
        expect($stock->fresh()->quantity)->toBe(4);

        // Its list completed itself, so this undo is refused.
        $this->delete("/picking/units/{$unit->id}/pick")->assertSessionHasErrors('unit');
        expect($stock->fresh()->quantity)->toBe(4);
    });

    test('cancel goes through the route and returns to the picking page', function () {
        stockUp($this->jacket, $this->a1, 5);
        paidOrder([[$this->jacket, 1]]);
        $list = $this->picking->start($this->picker);

        $this->delete("/picking/{$list->id}", ['reason' => 'stock_problem'])->assertRedirect('/picking');

        expect($list->fresh()->cancel_reason)->toBe(PickListCancelReason::StockProblem);
        $this->get('/picking')->assertInertia(fn (Assert $page) => $page
            ->where('openLists', [])
            ->where('completedLists', [])
            ->where('myOpenListId', null)
            ->where('readyUnits', 1)
            ->where('cancelReasons.0', ['value' => 'started_by_mistake', 'label' => 'Started by mistake']));

        $this->get("/picking/{$list->id}")->assertInertia(fn (Assert $page) => $page
            ->where('pickList.cancel_reason', 'Stock missing or damaged')
            ->where('pickList.units', []));
    });

    test('recently cancelled lists are listed newest first with their reason', function () {
        $this->get('/picking')->assertInertia(fn (Assert $page) => $page->where('cancelledLists', []));

        stockUp($this->jacket, $this->a1, 5);
        paidOrder([[$this->jacket, 1]]);
        $older = $this->picking->start($this->picker);
        $this->picking->cancel($older, PickListCancelReason::StartedByMistake);
        $this->travel(1)->minute();
        $newer = $this->picking->start($this->picker);
        $this->picking->cancel($newer, PickListCancelReason::ShiftEnded);

        $this->get('/picking')->assertInertia(fn (Assert $page) => $page
            ->where('cancelledLists.0.id', $newer->id)
            ->where('cancelledLists.0.cancel_reason', 'Shift ended or picker had to stop')
            ->where('cancelledLists.1.id', $older->id)
            ->where('openLists', []));
    });

    test('admins can remove a cancelled pick list', function () {
        stockUp($this->jacket, $this->a1, 5);
        paidOrder([[$this->jacket, 1]]);
        $list = $this->picking->start($this->picker);
        $this->picking->cancel($list, PickListCancelReason::StartedByMistake);
        asAdmin();

        $this->delete("/picking/{$list->id}/record")->assertRedirect('/picking');

        expect(PickList::find($list->id))->toBeNull()
            ->and($this->picking->queue()['ready'])->toBe(1); // its garment is still in the queue
    });

    test('pickers cannot remove a cancelled pick list', function () {
        stockUp($this->jacket, $this->a1, 5);
        paidOrder([[$this->jacket, 1]]);
        $list = $this->picking->start($this->picker);
        $this->picking->cancel($list, PickListCancelReason::StartedByMistake);

        $this->delete("/picking/{$list->id}/record")->assertNotFound();

        expect(PickList::find($list->id))->not->toBeNull();
    });

    test('only a cancelled pick list can be removed', function () {
        $open = PickList::factory()->create();
        $done = PickList::factory()->completed()->create();
        asAdmin();

        $this->delete("/picking/{$open->id}/record")->assertSessionHasErrors('pick_list');
        $this->delete("/picking/{$done->id}/record")->assertSessionHasErrors('pick_list');

        expect(PickList::count())->toBe(2);
    });

    test('a pick list page can be cancelled from, and goes back to all pick lists', function () {
        stockUp($this->jacket, $this->a1, 5);
        paidOrder([[$this->jacket, 1]]);
        $list = $this->picking->start($this->picker);

        $this->get("/picking/{$list->id}")->assertInertia(fn (Assert $page) => $page
            ->component('PickList')
            ->where('cancelReasons.0.value', 'started_by_mistake'));

        $this->from("/picking/{$list->id}")
            ->delete("/picking/{$list->id}", ['reason' => 'shift_ended'])
            ->assertRedirect('/picking');

        expect($list->fresh()->isCancelled())->toBeTrue();
    });

    test('cancelling needs one of the listed reasons', function (array $data) {
        $list = PickList::factory()->create();

        $this->delete("/picking/{$list->id}", $data)->assertSessionHasErrors('reason');

        expect($list->fresh()->isOpen())->toBeTrue();
    })->with([
        'no reason' => [[]],
        'unknown reason' => [['reason' => 'bored']],
    ]);

    test('customers cannot cancel pick lists', function () {
        $list = PickList::factory()->create();
        $this->actingAs(User::factory()->create());

        $this->delete("/picking/{$list->id}", ['reason' => 'other'])->assertNotFound();
        expect($list->fresh()->isOpen())->toBeTrue();
    });

    test('a unit not on any list cannot be picked', function () {
        stockUp($this->jacket, $this->a1, 5);
        $unit = paidOrder([[$this->jacket, 1]])->units->sole();

        $this->post("/picking/units/{$unit->id}/pick")->assertSessionHasErrors('unit');
        expect($unit->fresh()->status)->toBe('waiting');
    });

    test('picking pages are hidden from other IPs, even for pickers', function () {
        config(['admin.allowed_ips' => ['10.0.0.5']]);

        // Hidden rather than forbidden, like the other admin pages.
        $this->get('/picking')->assertNotFound();
        $this->post('/picking')->assertNotFound();
    });

    test('customers cannot use the picking pages', function () {
        $this->actingAs(User::factory()->create());

        $this->get('/picking')->assertNotFound();
    });
});
