<?php

use App\Models\Location;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Pigeonhole;
use App\Models\Product;
use App\Models\Stock;
use App\Models\Unit;
use App\Models\User;
use App\Services\Picking;
use Illuminate\Database\QueryException;
use Inertia\Testing\AssertableInertia as Assert;

// One unit per physical garment. Units ordered but not yet picked are held back from customers;
// picking still sees every garment on the shelf.

beforeEach(function () {
    $this->actingAs(User::factory()->create()); // checkout needs a logged-in customer
    $this->picker = User::factory()->picker()->create();

    $this->jacket = Product::factory()->create(['name' => 'Alpine Jacket']);
    $this->shelf = Location::factory()->create(['aisle' => 'A', 'bay' => 1, 'shelf' => 1]);
    $this->stock = Stock::factory()->create(['product_id' => $this->jacket->id, 'location_id' => $this->shelf->id, 'quantity' => 5]);

    // Checks out the given quantity of the jacket and returns the order.
    $this->checkout = function (int $quantity): Order {
        $this->post("/cart/{$this->jacket->id}", ['quantity' => $quantity]);
        $this->post('/orders', [
            'customer_name' => 'Alex Example',
            'email' => 'alex@example.com',
            'address_line_1' => '1 Demo Street',
            'city' => 'Bristol',
            'postcode' => 'BS1 4DJ',
            'country' => 'GB',
        ]);

        return Order::latest('id')->firstOrFail();
    };

    $this->available = fn (): int => Product::withAvailableQuantity()->findOrFail($this->jacket->id)->available_quantity;
});

describe('creating units', function () {
    test('an order item makes one waiting unit per quantity', function () {
        $order = Order::factory()->create();
        $item = OrderItem::factory()->for($order)->forProduct($this->jacket, 3)->create();

        expect($item->units)->toHaveCount(3)
            ->and($item->units->pluck('status')->unique()->all())->toBe(['waiting'])
            ->and($item->units->pluck('order_id')->unique()->all())->toBe([$order->id])
            ->and($item->units->pluck('product_id')->unique()->all())->toBe([$this->jacket->id]);
    });

    test('checkout makes the units, without touching the shelf', function () {
        $order = ($this->checkout)(2);

        expect($order->status)->toBe('paid')
            ->and($order->paid_at)->not->toBeNull()
            ->and($order->units)->toHaveCount(2)
            ->and($this->stock->fresh()->quantity)->toBe(5);
    });

    test('a pigeonhole holds at most one order', function () {
        $order = Order::factory()->create();
        Pigeonhole::factory()->create(['code' => 'PH-01', 'order_id' => $order->id]);

        expect($order->pigeonhole->code)->toBe('PH-01')
            ->and(fn () => Pigeonhole::factory()->create(['code' => 'PH-02', 'order_id' => $order->id]))
            ->toThrow(QueryException::class);
    });
});

describe('what customers see', function () {
    test('the product list and product page show stock minus waiting units', function () {
        ($this->checkout)(2);

        $this->get('/products')
            ->assertInertia(fn (Assert $page) => $page->where('products.0.available_quantity', 3));

        $this->get(route('products.show', $this->jacket))
            ->assertInertia(fn (Assert $page) => $page->where('product.available_quantity', 3));
    });

    test('a product whose whole stock is ordered drops off the product list', function () {
        ($this->checkout)(5);

        $this->get('/products')->assertInertia(fn (Assert $page) => $page->has('products', 0));
    });

    test('checkout refuses units that are on the shelf but already ordered', function () {
        ($this->checkout)(4);

        $this->post("/cart/{$this->jacket->id}", ['quantity' => 2]);
        $this->from('/checkout')->post('/orders', [
            'customer_name' => 'Sam Example',
            'email' => 'sam@example.com',
            'address_line_1' => '2 Demo Street',
            'city' => 'Bristol',
            'postcode' => 'BS1 4DJ',
            'country' => 'GB',
        ])->assertSessionHasErrors(['cart' => 'Sorry, only 1 of Alpine Jacket left in stock.']);

        expect(Order::count())->toBe(1);
    });

    test('picking a unit leaves what customers see unchanged', function () {
        ($this->checkout)(2);
        $picking = app(Picking::class);
        $unit = $picking->start($this->picker)->units->first();

        $picking->pick($unit);

        expect($this->stock->fresh()->quantity)->toBe(4)
            ->and(($this->available)())->toBe(3);
    });

    test('a fully ordered product can still be picked from its shelf', function () {
        ($this->checkout)(5);

        expect(($this->available)())->toBe(0)
            ->and(app(Picking::class)->start($this->picker)->units)->toHaveCount(5);
    });

    test('cancelled and failed orders give their stock back', function (string $status) {
        $order = ($this->checkout)(4);

        $order->update(['status' => $status]);

        expect(($this->available)())->toBe(5)
            ->and($order->units()->where('status', Unit::WAITING)->count())->toBe(4);
    })->with(['cancelled', 'failed']);
});
