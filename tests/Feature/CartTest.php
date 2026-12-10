<?php

use App\Models\Product;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    // Only logged-in accounts can check out; see GuestCheckoutTest for guests.
    asCustomer();

    $this->product = Product::factory()->create(['name' => 'Alpine Jacket', 'price' => 12.40]);
});

test('the checkout page renders with an empty cart', function () {
    $this->get('/checkout')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Checkout')
            ->where('cart', ['items' => [], 'count' => 0, 'total' => '0.00']));
});

test('adding a product puts it in the session and redirects back', function () {
    $this->from('/products')
        ->post("/cart/{$this->product->id}")
        ->assertRedirect('/products');

    expect(session('cart'))->toBe([$this->product->id => 1]);
});

test('adding the same product again increases its quantity', function () {
    $this->post("/cart/{$this->product->id}");
    $this->post("/cart/{$this->product->id}", ['quantity' => 2]);

    expect(session('cart'))->toBe([$this->product->id => 3]);
});

test('quantity is capped at 99', function () {
    $this->post("/cart/{$this->product->id}", ['quantity' => 99]);
    $this->post("/cart/{$this->product->id}");

    expect(session('cart'))->toBe([$this->product->id => 99]);
});

test('updating sets the quantity', function () {
    $this->post("/cart/{$this->product->id}");
    $this->patch("/cart/{$this->product->id}", ['quantity' => 5]);

    expect(session('cart'))->toBe([$this->product->id => 5]);
});

test('removing a product takes it out of the cart', function () {
    $other = Product::factory()->create();
    $this->post("/cart/{$this->product->id}");
    $this->post("/cart/{$other->id}");

    $this->delete("/cart/{$this->product->id}");

    expect(session('cart'))->toBe([$other->id => 1]);
});

test('invalid quantities are rejected', function (string $method, mixed $quantity) {
    $this->from('/checkout')
        ->call($method, "/cart/{$this->product->id}", ['quantity' => $quantity])
        ->assertSessionHasErrors('quantity');

    expect(session('cart'))->toBeNull();
})->with([
    'add zero' => ['POST', 0],
    'add too many' => ['POST', 100],
    'add text' => ['POST', 'abc'],
    'update zero' => ['PATCH', 0],
    'update missing' => ['PATCH', null],
]);

test('unknown products return 404', function (string $method) {
    $this->call($method, '/cart/999')->assertNotFound();
})->with(['POST', 'PATCH', 'DELETE']);

test('GET on a cart item url is not allowed', function () {
    $this->get("/cart/{$this->product->id}")->assertMethodNotAllowed();
});

test('every page shares the cart summary with current prices and totals', function () {
    $other = Product::factory()->create(['name' => 'Breezy Shirt', 'price' => 0.10]);
    $this->post("/cart/{$other->id}", ['quantity' => 3]);
    $this->post("/cart/{$this->product->id}", ['quantity' => 2]);

    $this->get('/products')
        ->assertInertia(fn (Assert $page) => $page
            ->where('cart.count', 5)
            ->where('cart.total', '25.10')
            ->where('cart.items.0.name', 'Alpine Jacket')
            ->where('cart.items.0.quantity', 2)
            ->where('cart.items.0.line_total', '24.80')
            ->where('cart.items.0.manufacturer', $this->product->manufacturer->name)
            ->where('cart.items.1.name', 'Breezy Shirt')
            ->where('cart.items.1.line_total', '0.30'));
});

test('products deleted from the database drop out of the cart', function () {
    $this->post("/cart/{$this->product->id}");
    $this->product->delete();

    $this->get('/checkout')
        ->assertInertia(fn (Assert $page) => $page
            ->where('cart.count', 0)
            ->has('cart.items', 0));
});
