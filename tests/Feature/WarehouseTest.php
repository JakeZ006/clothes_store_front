<?php

use App\Models\Location;
use App\Models\Packaging;
use App\Models\Product;
use App\Models\Stock;
use Database\Seeders\PackagingSeeder;
use Illuminate\Database\QueryException;
use Inertia\Testing\AssertableInertia as Assert;

describe('locations', function () {
    test('a location is an aisle, bay and shelf', function () {
        $location = Location::factory()->create(['aisle' => 'B', 'bay' => 3, 'shelf' => 2]);

        expect($location->fresh())
            ->aisle->toBe('B')
            ->bay->toBe(3)
            ->shelf->toBe(2);
    });

    test('the factory never repeats a shelf', function () {
        $locations = Location::factory()->count(50)->create();

        expect($locations->map(fn (Location $l) => "{$l->aisle}-{$l->bay}-{$l->shelf}")->unique())->toHaveCount(50);
    });

    test('the same shelf cannot be added twice', function () {
        Location::factory()->create(['aisle' => 'A', 'bay' => 1, 'shelf' => 1]);
        Location::factory()->create(['aisle' => 'A', 'bay' => 1, 'shelf' => 1]);
    })->throws(QueryException::class);

    test('a shelf that still holds stock cannot be deleted', function () {
        $stock = Stock::factory()->create();

        $stock->location->delete();
    })->throws(QueryException::class);
});

describe('stock', function () {
    test('stock links a product to a shelf with a quantity', function () {
        $stock = Stock::factory()->create(['quantity' => 12]);

        expect($stock->product)->toBeInstanceOf(Product::class)
            ->and($stock->location)->toBeInstanceOf(Location::class)
            ->and($stock->fresh()->quantity)->toBe(12)
            ->and($stock->product->stock->sole()->is($stock))->toBeTrue()
            ->and($stock->location->stock->sole()->is($stock))->toBeTrue();
    });

    test('a product has one row per shelf', function () {
        $stock = Stock::factory()->create();

        Stock::factory()->for($stock->product)->for($stock->location)->create();
    })->throws(QueryException::class);

    test('deleting a product deletes its stock', function () {
        $stock = Stock::factory()->create();

        $stock->product->delete();

        expect(Stock::count())->toBe(0)
            ->and(Location::count())->toBe(1);
    });
});

describe('stock on the product pages', function () {
    beforeEach(function () {
        $this->product = Product::factory()->create(['name' => 'Alpine Jacket']);

        // 7 on one shelf and 5 on another.
        Stock::factory()->for($this->product)->create(['quantity' => 7]);
        Stock::factory()->for($this->product)->create(['quantity' => 5]);
    });

    test('the product list shows the total across every shelf', function () {
        $this->get('/products')
            ->assertInertia(fn (Assert $page) => $page
                ->has('products', 1)
                ->where('products.0.name', 'Alpine Jacket')
                ->where('products.0.available_quantity', 12));
    });

    test('products with 0 in stock are left off the product list', function () {
        Product::factory()->outOfStock()->create(['name' => 'Breezy Shirt']); // a shelf with 0 on it
        Product::factory()->create(['name' => 'Cosy Jumper']); // never stocked at all

        $this->get('/products')
            ->assertInertia(fn (Assert $page) => $page
                ->where('products', fn ($products) => collect($products)->pluck('name')->all() === ['Alpine Jacket']));
    });

    test('filter options only come from products in stock', function () {
        $this->product->update(['colour' => 'navy', 'price' => 20]);
        Product::factory()->outOfStock()->create(['colour' => 'maroon', 'price' => 99]);

        $this->get('/products')
            ->assertInertia(fn (Assert $page) => $page
                ->where('colours', ['navy'])
                ->where('maxPrice', 20));
    });

    test('an out-of-stock product still has its own page', function () {
        $product = Product::factory()->outOfStock()->create();

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('product.available_quantity', 0));
    });

    test('the product page shows the total across every shelf', function () {
        $this->get(route('products.show', $this->product))
            ->assertInertia(fn (Assert $page) => $page->where('product.available_quantity', 12));
    });

    test('a product with no stock shows 0 on its page', function () {
        $product = Product::factory()->create();

        $this->get(route('products.show', $product))
            ->assertInertia(fn (Assert $page) => $page->where('product.available_quantity', 0));
    });

    test('stock does not stop the filters working', function () {
        $this->get(route('products.index', ['search' => 'jacket', 'max_price' => 1000]))
            ->assertInertia(fn (Assert $page) => $page
                ->has('products', 1)
                ->where('products.0.available_quantity', 12));
    });
});

describe('packaging', function () {
    test('the seeder adds the three types of packaging', function () {
        $this->seed(PackagingSeeder::class);

        expect(Packaging::orderBy('max_units')->get(['name', 'max_units', 'max_weight'])->toArray())
            ->toBe(PackagingSeeder::TYPES);
    });

    test('limits are stored as whole numbers', function () {
        $packaging = Packaging::factory()->create(['max_units' => '4', 'max_weight' => '2500']);

        expect($packaging->fresh())
            ->max_units->toBe(4)
            ->max_weight->toBe(2500);
    });

    test('packaging names are unique', function () {
        Packaging::factory()->create(['name' => 'Small box']);
        Packaging::factory()->create(['name' => 'Small box']);
    })->throws(QueryException::class);
});
