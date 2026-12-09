<?php

use App\Models\Manufacturer;
use App\Models\Material;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;

// The ways placing an order could cost money or lose data: trusting prices from the browser,
// charging a different price from the one shown, half-saved orders and duplicate orders.

beforeEach(function () {
    $manufacturer = Manufacturer::factory()->create();
    $material = Material::factory()->create();

    $this->tenner = Product::factory()->for($manufacturer)->for($material)->create(['price' => 10.00]);
    $this->fiver = Product::factory()->for($manufacturer)->for($material)->create(['price' => 5.00]);

    $this->address = [
        'customer_name' => 'Alex Example',
        'email' => 'alex@example.com',
        'address_line_1' => '1 Demo Street',
        'city' => 'Bristol',
        'postcode' => 'BS1 4DJ',
        'country' => 'GB',
    ];
});

test('prices, totals and status sent from the browser are ignored', function () {
    $this->post("/cart/{$this->tenner->id}", ['quantity' => 2, 'price' => 0.01]);

    $this->post('/orders', [
        ...$this->address,
        'subtotal' => '0.01',
        'total' => '0.01',
        'discount' => '20.00',
        'shipping' => '-5.00',
        'status' => 'paid',
        'reference' => 'ORD-CHOSEN',
        'items' => [['product_id' => $this->tenner->id, 'unit_price' => '0.01', 'quantity' => 2]],
    ])->assertRedirect();

    $order = Order::sole();

    expect($order->subtotal)->toBe('20.00')
        ->and($order->total)->toBe('20.00')
        ->and($order->discount)->toBe('0.00')
        ->and($order->shipping)->toBe('0.00')
        ->and($order->status)->toBe('placed')
        ->and($order->reference)->not->toBe('ORD-CHOSEN')
        ->and($order->items()->sole()->unit_price)->toBe('10.00');
});

test('the order charges the current price, the same one the cart shows', function () {
    $this->post("/cart/{$this->tenner->id}", ['quantity' => 2]);

    $this->tenner->update(['price' => 12.50]);

    $this->get('/checkout')->assertInertia(fn ($page) => $page->where('cart.total', '25.00'));

    $this->post('/orders', $this->address);

    expect(Order::sole()->total)->toBe('25.00');
});

test('a product deleted after it went in the cart is not charged for', function () {
    $this->post("/cart/{$this->tenner->id}");
    $this->post("/cart/{$this->fiver->id}");

    $this->tenner->delete();

    $this->post('/orders', $this->address)->assertRedirect();

    $order = Order::sole();
    expect($order->total)->toBe('5.00')
        ->and($order->items()->sole()->product_id)->toBe($this->fiver->id);
});

test('a failure while saving the items leaves no order behind and keeps the cart', function () {
    $this->post("/cart/{$this->tenner->id}");
    $this->post("/cart/{$this->fiver->id}");

    // Fail on the second item, after the order and the first item are written.
    $saved = 0;
    OrderItem::creating(function () use (&$saved) {
        if (++$saved === 2) {
            throw new RuntimeException('Database went away');
        }
    });

    $this->withoutExceptionHandling();

    expect(fn () => $this->post('/orders', $this->address))->toThrow(RuntimeException::class);

    expect(Order::count())->toBe(0)
        ->and(OrderItem::count())->toBe(0)
        ->and(session('cart'))->toBe([$this->tenner->id => 1, $this->fiver->id => 1]);
});

test('submitting the order twice places it once', function () {
    $this->post("/cart/{$this->tenner->id}");

    $this->post('/orders', $this->address)->assertRedirect();
    $this->post('/orders', $this->address)->assertSessionHasErrors('cart');

    expect(Order::count())->toBe(1);
});
