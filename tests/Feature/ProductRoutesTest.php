<?php

use App\Models\Manufacturer;
use App\Models\Material;
use App\Models\Product;
use Inertia\Testing\AssertableInertia as Assert;

describe('route registration', function () {
    test('named routes resolve to the expected urls', function () {
        expect(route('products.index', absolute: false))->toBe('/products')
            ->and(route('products.show', 5, absolute: false))->toBe('/products/5')
            ->and(route('products.create', absolute: false))->toBe('/products/create')
            ->and(route('products.store', absolute: false))->toBe('/products');
    });

    test('product pages only accept GET and HEAD', function (string $method, string $uri) {
        $this->call($method, $uri)->assertMethodNotAllowed();
    })->with([
        'PUT /products/1' => ['PUT', '/products/1'],
        'PATCH /products/1' => ['PATCH', '/products/1'],
        'DELETE /products/1' => ['DELETE', '/products/1'],
        'PUT /products' => ['PUT', '/products'],
        'POST /products/create' => ['POST', '/products/create'],
    ]);

    test('the root url has no route', function () {
        $this->get('/')->assertNotFound();
    });
});

describe('GET /products', function () {
    test('renders the product list page with every prop', function () {
        Product::factory()->count(3)->inStock()->create();

        $this->get('/products')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('ProductList')
                ->has('products', 3, fn (Assert $product) => $product
                    ->has('manufacturer.name')
                    ->has('material.name')
                    ->whereType('weight', 'integer')
                    ->etc())
                ->has('manufacturers', 3)
                ->has('materials', 3)
                ->has('colours')
                ->has('maxPrice')
                ->where('filters', []));
    });

    test('renders an empty list when there are no products', function () {
        $this->get('/products')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('ProductList')
                ->has('products', 0)
                ->where('maxPrice', 0));
    });

    test('lists products alphabetically by name', function () {
        foreach (['Cosy Socks', 'Alpine Jacket', 'Breezy Shirt'] as $name) {
            Product::factory()->inStock()->create(['name' => $name]);
        }

        $this->get('/products')
            ->assertInertia(fn (Assert $page) => $page
                ->where('products.0.name', 'Alpine Jacket')
                ->where('products.1.name', 'Breezy Shirt')
                ->where('products.2.name', 'Cosy Socks'));
    });

    test('prices always have two decimal places', function () {
        Product::factory()->inStock()->create(['price' => 12.4]);

        $this->get('/products')
            ->assertInertia(fn (Assert $page) => $page
                ->where('products.0.price', '12.40')
                ->where('maxPrice', 13));
    });
});

describe('GET /products query string', function () {
    beforeEach(function () {
        $this->acme = Manufacturer::factory()->create(['name' => 'Acme']);
        $this->zenith = Manufacturer::factory()->create(['name' => 'Zenith']);
        $this->wool = Material::factory()->create(['name' => 'Wool']);
        $this->linen = Material::factory()->create(['name' => 'Linen']);

        $make = fn (string $name, Manufacturer $manufacturer, Material $material, string $colour, string $size, float $price) => Product::factory()
            ->for($manufacturer)
            ->for($material)
            ->inStock()
            ->create(compact('name', 'colour', 'size', 'price'));

        $make('Alpine Jacket', $this->acme, $this->wool, 'navy', 'L', 90);
        $make('Breezy Shirt', $this->acme, $this->linen, 'white', 'M', 25);
        $make('Cosy Jumper', $this->zenith, $this->wool, 'maroon', 'XL', 55);
        $make('Denim Shorts', $this->zenith, $this->linen, 'navy', 'XXL', 20);
    });

    test('filters products', function (Closure $query, array $expected) {
        $this->get(route('products.index', $query->call($this)))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('products', fn ($products) => collect($products)->pluck('name')->all() === $expected));
    })->with([
        'search by name' => [fn () => ['search' => 'jacket'], ['Alpine Jacket']],
        'search by colour' => [fn () => ['search' => 'maroon'], ['Cosy Jumper']],
        'search by size (partial match)' => [fn () => ['search' => 'XL'], ['Cosy Jumper', 'Denim Shorts']],
        'search by manufacturer name' => [fn () => ['search' => 'zenith'], ['Cosy Jumper', 'Denim Shorts']],
        'search by material name' => [fn () => ['search' => 'linen'], ['Breezy Shirt', 'Denim Shorts']],
        'search is trimmed' => [fn () => ['search' => '  shirt  '], ['Breezy Shirt']],
        'blank search is ignored' => [fn () => ['search' => '   '], ['Alpine Jacket', 'Breezy Shirt', 'Cosy Jumper', 'Denim Shorts']],
        'search with no matches' => [fn () => ['search' => 'kilt'], []],
        'manufacturer' => [fn () => ['manufacturer' => $this->acme->id], ['Alpine Jacket', 'Breezy Shirt']],
        'material' => [fn () => ['material' => $this->wool->id], ['Alpine Jacket', 'Cosy Jumper']],
        'colour' => [fn () => ['colour' => 'navy'], ['Alpine Jacket', 'Denim Shorts']],
        'max price (inclusive)' => [fn () => ['max_price' => 25], ['Breezy Shirt', 'Denim Shorts']],
        'empty filters are ignored' => [fn () => ['manufacturer' => '', 'colour' => ''], ['Alpine Jacket', 'Breezy Shirt', 'Cosy Jumper', 'Denim Shorts']],
        'filters combine with AND' => [fn () => ['colour' => 'navy', 'material' => $this->linen->id], ['Denim Shorts']],
        'search is grouped before other filters' => [fn () => ['search' => 'wool', 'colour' => 'navy'], ['Alpine Jacket']],
    ]);

    test('echoes the active filters back to the page', function () {
        $query = ['search' => 'shirt', 'colour' => 'white', 'max_price' => '30'];

        $this->get(route('products.index', [...$query, 'ignored' => 'x']))
            ->assertInertia(fn (Assert $page) => $page->where('filters', $query));
    });

    test('provides sorted filter options', function () {
        $this->get('/products')
            ->assertInertia(fn (Assert $page) => $page
                ->where('manufacturers.0.name', 'Acme')
                ->where('manufacturers.1.name', 'Zenith')
                ->where('materials.0.name', 'Linen')
                ->where('materials.1.name', 'Wool')
                ->where('colours', ['maroon', 'navy', 'white'])
                ->where('maxPrice', 90));
    });
});

describe('GET /products/{product}', function () {
    test('renders the product view page with its relations', function () {
        $product = Product::factory()->create();

        $this->get(route('products.show', $product))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('ProductView')
                ->where('product.id', $product->id)
                ->where('product.name', $product->name)
                ->where('product.weight', $product->weight)
                ->where('product.manufacturer.name', $product->manufacturer->name)
                ->where('product.material.name', $product->material->name));
    });

    test('returns 404 for a product that does not exist', function () {
        $this->get('/products/999')->assertNotFound();
    });

    test('returns 404 for a non-numeric id', function () {
        $this->get('/products/not-a-number')->assertNotFound();
    });
});
