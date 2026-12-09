<?php

use App\Analytics\Period;
use App\Http\Controllers\AnalyticsController;
use App\Models\Manufacturer;
use App\Models\Material;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\SearchLog;
use Database\Seeders\DatabaseSeeder;
use Inertia\Testing\AssertableInertia as Assert;

// Whole-app checks on a database filled by the real seeders, as on a fresh install.
// They catch a broken seeder, or a page that falls over on realistic data; the other test files cover the details.

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);

    // Test requests come from 127.0.0.1; let it into the admin pages.
    config(['admin.allowed_ips' => ['127.0.0.1']]);
});

test('the seeders fill every table the app reads', function () {
    expect(Manufacturer::count())->toBeGreaterThan(0)
        ->and(Material::count())->toBeGreaterThan(0)
        ->and(Product::count())->toBeGreaterThan(0)
        ->and(Order::count())->toBeGreaterThan(0)
        ->and(OrderItem::count())->toBeGreaterThan(0)
        ->and(SearchLog::count())->toBeGreaterThan(0);
});

test('every page renders with seeded data', function () {
    $product = Product::firstOrFail();
    $order = Order::firstOrFail();

    $pages = [
        '/products' => 'ProductList',
        '/products?search=a&max_price=50' => 'ProductList',
        "/products/{$product->id}" => 'ProductView',
        '/checkout' => 'Checkout',
        "/orders/{$order->reference}" => 'OrderReceipt',
        '/products/create' => 'AddProducts',
        '/analytics' => 'Analytics',
    ];

    foreach ($pages as $uri => $component) {
        $this->get($uri)
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component($component));
    }
});

test('analytics loads every section for every period with seeded data', function () {
    foreach (array_keys(Period::OPTIONS) as $period) {
        foreach (AnalyticsController::SECTIONS as $section => $metrics) {
            $this->get("/analytics?period={$period}")
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->loadDeferredProps($section, function (Assert $reload) use ($metrics) {
                        foreach (array_keys($metrics) as $prop) {
                            $reload->has($prop);
                        }
                    }));
        }
    }
});

test('a shopper can find products, fill a cart, check out and see their receipt', function () {
    [$first, $second] = Product::orderBy('id')->take(2)->get()->all();

    $this->get('/products')->assertOk();

    $this->post("/cart/{$first->id}", ['quantity' => 2])->assertRedirect();
    $this->post("/cart/{$second->id}")->assertRedirect();

    $this->get('/checkout')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('cart.count', 3));

    $response = $this->post('/orders', [
        'customer_name' => 'Alex Example',
        'email' => 'alex@example.com',
        'address_line_1' => '1 Demo Street',
        'city' => 'Bristol',
        'postcode' => 'BS1 4DJ',
        'country' => 'GB',
    ]);

    $order = Order::latest('id')->firstOrFail();
    $response->assertRedirect("/orders/{$order->reference}");

    $this->get("/orders/{$order->reference}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('OrderReceipt')
            ->where('order.item_count', 3)
            ->has('order.items', 2));

    expect(session('cart'))->toBeNull();
});
