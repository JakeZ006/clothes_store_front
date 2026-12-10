<?php

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Stock;

// An order is only placed when every product in the cart has enough stock for it.

beforeEach(function () {
    // Only logged-in accounts can check out; see GuestCheckoutTest for guests.
    asCustomer();

    $this->address = [
        'customer_name' => 'Alex Example',
        'email' => 'alex@example.com',
        'address_line_1' => '1 Demo Street',
        'city' => 'Bristol',
        'postcode' => 'BS1 4DJ',
        'country' => 'GB',
    ];

    // Asserts the order was refused with the given message, nothing was saved and the cart was kept.
    $this->assertRefused = function (string $message, array $cart) {
        $this->from('/checkout')
            ->post('/orders', $this->address)
            ->assertRedirect('/checkout')
            ->assertSessionHasErrors(['cart' => $message]);

        expect(Order::count())->toBe(0)
            ->and(OrderItem::count())->toBe(0)
            ->and(session('cart'))->toBe($cart);
    };
});

test('an order for a product with 0 in stock fails', function () {
    $product = Product::factory()->outOfStock()->create(['name' => 'Alpine Jacket']);

    $this->post("/cart/{$product->id}");

    ($this->assertRefused)(
        'Sorry, Alpine Jacket is out of stock. Remove it from your cart to continue.',
        [$product->id => 1],
    );
});

test('an order for a product that was never stocked fails', function () {
    $product = Product::factory()->create(['name' => 'Alpine Jacket']);

    $this->post("/cart/{$product->id}");

    ($this->assertRefused)(
        'Sorry, Alpine Jacket is out of stock. Remove it from your cart to continue.',
        [$product->id => 1],
    );
});

test('one out-of-stock product stops the whole order, including the products in stock', function () {
    $inStock = Product::factory()->inStock(10)->create(['name' => 'Breezy Shirt']);
    $outOfStock = Product::factory()->outOfStock()->create(['name' => 'Alpine Jacket']);

    $this->post("/cart/{$inStock->id}");
    $this->post("/cart/{$outOfStock->id}");

    ($this->assertRefused)(
        'Sorry, Alpine Jacket is out of stock. Remove it from your cart to continue.',
        [$inStock->id => 1, $outOfStock->id => 1],
    );
});

test('an order for more than is in stock fails', function () {
    $product = Product::factory()->inStock(3)->create(['name' => 'Alpine Jacket']);

    $this->post("/cart/{$product->id}", ['quantity' => 4]);

    ($this->assertRefused)('Sorry, only 3 of Alpine Jacket left in stock.', [$product->id => 4]);
});

test('a product that sold out after it went in the cart fails the order', function () {
    $product = Product::factory()->inStock(5)->create(['name' => 'Alpine Jacket']);

    $this->post("/cart/{$product->id}");

    $product->stock()->update(['quantity' => 0]);

    ($this->assertRefused)(
        'Sorry, Alpine Jacket is out of stock. Remove it from your cart to continue.',
        [$product->id => 1],
    );
});

test('stock is added up across every shelf', function () {
    $product = Product::factory()->inStock(2)->create();
    Stock::factory()->for($product)->create(['quantity' => 3]);

    $this->post("/cart/{$product->id}", ['quantity' => 5]);

    $this->post('/orders', $this->address)->assertRedirect();

    expect(Order::sole()->item_count)->toBe(5);
});

test('an order for exactly what is in stock goes through', function () {
    $product = Product::factory()->inStock(4)->create();

    $this->post("/cart/{$product->id}", ['quantity' => 4]);

    $this->post('/orders', $this->address)
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    expect(Order::count())->toBe(1)
        ->and(session('cart'))->toBeNull();
});
