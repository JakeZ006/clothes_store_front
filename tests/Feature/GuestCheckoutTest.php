<?php

use App\Models\Order;
use App\Models\Product;
use Inertia\Testing\AssertableInertia as Assert;

// Guests can browse and fill a cart, but never place an order.

beforeEach(function () {
    $this->product = Product::factory()->inStock(10)->create(['name' => 'Alpine Jacket']);
});

test('a guest can browse, search and view products', function () {
    $this->get('/products')->assertOk();
    $this->get('/products?search=Alpine')->assertOk();
    $this->get("/products/{$this->product->id}")->assertOk();
});

test('a guest can fill a cart', function () {
    $this->post("/cart/{$this->product->id}", ['quantity' => 2])->assertRedirect();
    $this->patch("/cart/{$this->product->id}", ['quantity' => 3])->assertRedirect();

    $this->get('/products')->assertInertia(fn (Assert $page) => $page->where('cart.count', 3));
});

test('a guest is sent to log in instead of the checkout page', function () {
    $this->post("/cart/{$this->product->id}");

    $this->get('/checkout')->assertRedirect('/login');
});

test('a guest can never place an order', function () {
    $this->post("/cart/{$this->product->id}");

    $this->post('/orders', [
        'customer_name' => 'Alex Example',
        'email' => 'alex@example.com',
        'address_line_1' => '1 Demo Street',
        'city' => 'Bristol',
        'postcode' => 'BS1 4DJ',
        'country' => 'GB',
    ])->assertRedirect('/login');

    expect(Order::count())->toBe(0);
    // The cart is still there for after they sign up.
    $this->get('/products')->assertInertia(fn (Assert $page) => $page->where('cart.count', 1));
});
