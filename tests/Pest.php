<?php

use App\Models\Location;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Stock;
use App\Models\User;
use App\Services\Consolidation;
use App\Services\Picking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/**
 * Log in as a new customer for the rest of the test.
 */
function asCustomer(): User
{
    $user = User::factory()->create();
    test()->actingAs($user);

    return $user;
}

/**
 * Log in as a new admin for the rest of the test: every staff page. Staff pages also need an
 * allowed IP: phpunit.xml allows 127.0.0.1, where test requests come from.
 */
function asAdmin(): User
{
    $user = User::factory()->admin()->create();
    test()->actingAs($user);

    return $user;
}

/**
 * Log in as a new picker for the rest of the test: the picking pages only.
 */
function asPicker(): User
{
    $user = User::factory()->picker()->create();
    test()->actingAs($user);

    return $user;
}

/*
| Factory floor: orders, shelves and stock for the picking and consolidation tests.
*/

/**
 * A paid order for the given products and quantities, paid $minutesAgo.
 *
 * @param  array<int, array{0: Product, 1: int}>  $lines
 */
function paidOrder(array $lines, int $minutesAgo = 0): Order
{
    $order = Order::factory()->create(['paid_at' => now()->subMinutes($minutesAgo)]);

    foreach ($lines as [$product, $quantity]) {
        OrderItem::factory()->for($order)->forProduct($product, $quantity)->create();
    }

    return $order;
}

function shelfAt(string $aisle, int $bay, int $shelf): Location
{
    return Location::factory()->create(['aisle' => $aisle, 'bay' => $bay, 'shelf' => $shelf]);
}

function stockUp(Product $product, Location $location, int $quantity): Stock
{
    return Stock::factory()->create(['product_id' => $product->id, 'location_id' => $location->id, 'quantity' => $quantity]);
}

/**
 * Pick every waiting unit (up to a list's worth) through the real picking flow.
 */
function pickEverything(User $picker): void
{
    $picking = app(Picking::class);

    foreach ($picking->start($picker)->units as $unit) {
        $picking->pick($unit);
    }
}

/**
 * Pick and scan in every waiting unit (up to a list's worth), so their orders are ready to pack.
 */
function packReady(User $picker): void
{
    $picking = app(Picking::class);
    $consolidation = app(Consolidation::class);

    foreach ($picking->start($picker)->units as $unit) {
        $picking->pick($unit);
        $consolidation->scan($unit->id);
    }
}
