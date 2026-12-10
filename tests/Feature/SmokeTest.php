<?php

use App\Analytics\Period;
use App\Http\Controllers\AnalyticsController;
use App\Models\Location;
use App\Models\Manufacturer;
use App\Models\Material;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Packaging;
use App\Models\Product;
use App\Models\SearchLog;
use App\Models\Stock;
use Database\Seeders\DatabaseSeeder;
use Inertia\Testing\AssertableInertia as Assert;

// Whole-app checks on a database filled by the real seeders, as on a fresh install.
// They catch a broken seeder, or a page that falls over on realistic data; the other test files cover the details.

beforeEach(function () {
    $this->seed(DatabaseSeeder::class);

    // Test requests come from 127.0.0.1; let it into the admin pages.
    config(['admin.allowed_ips' => ['127.0.0.1']]);

    // An admin can open every page, admin ones and any receipt included. The shopper test logs in as a customer.
    asAdmin();
});

test('the seeders fill every table the app reads', function () {
    expect(Manufacturer::count())->toBeGreaterThan(0)
        ->and(Material::count())->toBeGreaterThan(0)
        ->and(Product::count())->toBeGreaterThan(0)
        ->and(Order::count())->toBeGreaterThan(0)
        ->and(OrderItem::count())->toBeGreaterThan(0)
        ->and(SearchLog::count())->toBeGreaterThan(0)
        ->and(Location::count())->toBeGreaterThan(0)
        ->and(Stock::count())->toBeGreaterThan(0)
        ->and(Packaging::count())->toBe(3)
        // Every product must have a weight; a missing one means the seeding is broken.
        ->and(Product::whereNull('weight')->orWhere('weight', '<=', 0)->exists())->toBeFalse();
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

test('some products are seeded out of stock, and only sold-out ones are hidden from the list', function () {
    $outOfStock = Product::whereDoesntHave('stock', fn ($query) => $query->where('quantity', '>', 0))->pluck('id');

    expect($outOfStock)->not->toBeEmpty()
        // Out of stock by design: they still have a shelf, with 0 on it.
        ->and(Stock::whereIn('product_id', $outOfStock)->where('quantity', '>', 0)->exists())->toBeFalse()
        ->and(Stock::whereIn('product_id', $outOfStock)->count())->toBe($outOfStock->count());

    // Hidden: nothing on the shelves, or everything there already ordered by seeded orders.
    $soldOut = Product::withAvailableQuantity()->get()->where('available_quantity', 0)->pluck('id');

    expect($soldOut)->toContain(...$outOfStock);

    $this->get('/products')
        ->assertInertia(fn (Assert $page) => $page
            ->has('products', Product::count() - $soldOut->count())
            ->where('products', fn ($products) => collect($products)->pluck('id')->intersect($soldOut)->isEmpty()));
});

test('a shopper can find products, fill a cart, check out and see their receipt', function () {
    asCustomer();

    // Two products with enough stock for the quantities ordered below.
    [$first, $second] = Product::withAvailableQuantity()->orderBy('id')->get()
        ->where('available_quantity', '>=', 2)->take(2)->values()->all();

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
