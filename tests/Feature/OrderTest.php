<?php

use App\Models\Manufacturer;
use App\Models\Material;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\QueryException;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    // Only logged-in accounts can check out; see GuestCheckoutTest for guests.
    $this->customer = asCustomer();

    // One shared material for both products.
    $this->material = Material::factory()->create(['name' => 'Wool']);
    $this->acme = Manufacturer::factory()->create(['name' => 'Acme']);

    $this->jacket = Product::factory()->for($this->acme)->for($this->material)->inStock(50)
        ->create(['name' => 'Alpine Jacket', 'colour' => 'navy', 'size' => 'L', 'price' => 12.40]);
    $this->shirt = Product::factory()->for($this->acme)->for($this->material)->inStock(50)
        ->create(['name' => 'Breezy Shirt', 'colour' => 'white', 'size' => 'M', 'price' => 0.10]);

    $this->address = [
        'customer_name' => 'Alex Example',
        'email' => 'alex@example.com',
        'phone' => '07700 900123',
        'address_line_1' => '1 Demo Street',
        'address_line_2' => 'Flat 2',
        'city' => 'Bristol',
        'county' => 'Avon',
        'postcode' => 'BS1 4DJ',
        'country' => 'GB',
    ];
});

describe('route registration', function () {
    test('order routes resolve to the expected urls', function () {
        expect(route('orders.store', absolute: false))->toBe('/orders')
            ->and(route('orders.show', 'ORD-ABC', absolute: false))->toBe('/orders/ORD-ABC');
    });
});

describe('POST /orders', function () {
    test('places an order for the cart, clears it and redirects to the receipt', function () {
        $this->post("/cart/{$this->jacket->id}", ['quantity' => 2]);
        $this->post("/cart/{$this->shirt->id}", ['quantity' => 3]);

        $response = $this->post('/orders', $this->address);

        $order = Order::sole();
        $response->assertRedirect("/orders/{$order->reference}");

        expect($order->reference)->toStartWith('ORD-')
            ->and($order->only(array_keys($this->address)))->toBe($this->address)
            ->and($order->status)->toBe('paid')
            ->and($order->paid_at)->not->toBeNull()
            ->and($order->subtotal)->toBe('25.10') // 2 × 12.40 + 3 × 0.10, added up in pence
            ->and($order->total)->toBe('25.10')
            ->and($order->currency)->toBe('GBP')
            ->and($order->item_count)->toBe(5)
            ->and($order->line_count)->toBe(2)
            ->and($order->session_id)->not->toBeEmpty()
            ->and($order->placed_at)->not->toBeNull()
            ->and(session('cart'))->toBeNull();

        expect($order->items()->orderBy('product_name')->get()->map->only([
            'product_id', 'product_name', 'manufacturer_id', 'manufacturer_name', 'material_id', 'material_name',
            'colour', 'size', 'unit_price', 'quantity', 'line_total',
        ])->all())->toBe([
            [
                'product_id' => $this->jacket->id, 'product_name' => 'Alpine Jacket',
                'manufacturer_id' => $this->acme->id, 'manufacturer_name' => 'Acme',
                'material_id' => $this->material->id, 'material_name' => 'Wool',
                'colour' => 'navy', 'size' => 'L', 'unit_price' => '12.40', 'quantity' => 2, 'line_total' => '24.80',
            ],
            [
                'product_id' => $this->shirt->id, 'product_name' => 'Breezy Shirt',
                'manufacturer_id' => $this->acme->id, 'manufacturer_name' => 'Acme',
                'material_id' => $this->material->id, 'material_name' => 'Wool',
                'colour' => 'white', 'size' => 'M', 'unit_price' => '0.10', 'quantity' => 3, 'line_total' => '0.30',
            ],
        ]);
    });

    test('an empty cart is rejected and no order is made', function () {
        $this->from('/checkout')
            ->post('/orders', $this->address)
            ->assertRedirect('/checkout')
            ->assertSessionHasErrors('cart');

        expect(Order::count())->toBe(0);
    });

    test('required fields must be filled in', function (string $field) {
        $this->post("/cart/{$this->jacket->id}");

        $this->post('/orders', [...$this->address, $field => ''])
            ->assertSessionHasErrors($field);

        expect(Order::count())->toBe(0)
            ->and(session('cart'))->toBe([$this->jacket->id => 1]);
    })->with(['customer_name', 'email', 'address_line_1', 'city', 'postcode', 'country']);

    test('optional fields can be left empty', function () {
        $this->post("/cart/{$this->jacket->id}");

        $this->post('/orders', [...$this->address, 'phone' => '', 'address_line_2' => '', 'county' => ''])
            ->assertSessionHasNoErrors();

        expect(Order::sole())
            ->phone->toBeNull()
            ->address_line_2->toBeNull()
            ->county->toBeNull();
    });

    test('invalid values are rejected', function (string $field, string $value) {
        $this->post("/cart/{$this->jacket->id}");

        $this->post('/orders', [...$this->address, $field => $value])
            ->assertSessionHasErrors($field);
    })->with([
        'email without @' => ['email', 'not-an-email'],
        'three-letter country' => ['country', 'GBR'],
        'numeric country' => ['country', '12'],
        'postcode too long' => ['postcode', 'BS1 4DJ BS1 4DJ'],
    ]);

    test('the country code is stored in capitals', function () {
        $this->post("/cart/{$this->jacket->id}");
        $this->post('/orders', [...$this->address, 'country' => 'ie']);

        expect(Order::sole()->country)->toBe('IE');
    });

    test('the device type comes from the user agent', function (string $userAgent, string $device) {
        $this->post("/cart/{$this->jacket->id}");
        $this->withHeader('User-Agent', $userAgent)->post('/orders', $this->address);

        expect(Order::sole())
            ->device_type->toBe($device)
            ->user_agent->toBe($userAgent);
    })->with([
        'desktop' => ['Mozilla/5.0 (Windows NT 10.0; Win64; x64) Chrome/120.0', 'desktop'],
        'phone' => ['Mozilla/5.0 (iPhone; CPU iPhone OS 17_0) Mobile/15E148', 'mobile'],
        'android phone' => ['Mozilla/5.0 (Linux; Android 14; Pixel 8)', 'mobile'],
        'tablet' => ['Mozilla/5.0 (iPad; CPU OS 17_0) Mobile/15E148', 'tablet'],
    ]);

    test('order items keep their details after the product changes or is deleted', function () {
        $this->post("/cart/{$this->jacket->id}");
        $this->post('/orders', $this->address);

        $weight = $this->jacket->weight;

        $this->jacket->update(['name' => 'Renamed Jacket', 'price' => 99, 'weight' => $weight + 500]);
        expect(OrderItem::sole())->product_name->toBe('Alpine Jacket')->unit_price->toBe('12.40')
            ->weight->toBe($weight); // packing weighs the garment as bought

        $this->jacket->delete();
        expect(OrderItem::sole())
            ->product_id->toBeNull()
            ->product_name->toBe('Alpine Jacket')
            ->line_total->toBe('12.40')
            ->weight->toBe($weight);
    });
});

describe('GET /orders/{reference}', function () {
    test('renders the receipt with its items', function () {
        $this->post("/cart/{$this->jacket->id}", ['quantity' => 2]);
        $this->post('/orders', $this->address);
        $order = Order::sole();

        $this->get("/orders/{$order->reference}")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('OrderReceipt')
                ->where('order.reference', $order->reference)
                ->where('order.customer_name', 'Alex Example')
                ->where('order.total', '24.80')
                ->missing('order.session_id')
                ->missing('order.user_agent')
                ->has('order.items', 1, fn (Assert $item) => $item
                    ->where('product_name', 'Alpine Jacket')
                    ->where('quantity', 2)
                    ->etc()));
    });

    test('belongs to the account that placed it', function () {
        $this->post("/cart/{$this->jacket->id}");
        $this->post('/orders', $this->address);

        expect(Order::sole()->user->is($this->customer))->toBeTrue();
    });

    test('is hidden from other customers', function () {
        $order = Order::factory()->create();

        // 404, not 403: a reference doesn't confirm that someone else's order exists.
        $this->get("/orders/{$order->reference}")->assertNotFound();
    });

    test('admins can see any receipt', function () {
        $order = Order::factory()->create();
        asAdmin();

        $this->get("/orders/{$order->reference}")->assertOk();
    });

    test('guests are sent to log in', function () {
        $order = Order::factory()->create();
        auth()->logout();

        $this->get("/orders/{$order->reference}")->assertRedirect('/login');
    });

    test('orders are found by reference, not by id', function () {
        $order = Order::factory()->create();

        $this->get("/orders/{$order->id}")->assertNotFound();
        $this->get('/orders/ORD-UNKNOWN')->assertNotFound();
    });
});

describe('order history', function () {
    test('an account with orders cannot be deleted', function () {
        $order = Order::factory()->create();

        expect(fn () => $order->user->delete())->toThrow(QueryException::class);
        expect($order->fresh())->not->toBeNull();
    });

    test('an account without orders can be deleted', function () {
        $user = User::factory()->create();

        $user->delete();

        expect(User::find($user->id))->toBeNull();
    });
});

describe('factories', function () {
    test('an order made with items has matching totals', function () {
        $order = Order::factory()->withItems(2)->create();

        expect($order->line_count)->toBe(2)
            ->and($order->item_count)->toBe($order->items->sum('quantity'))
            ->and($order->total)->toBe(number_format($order->items->sum(fn ($item) => (float) $item->line_total), 2, '.', ''));
    });
});
