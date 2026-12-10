<?php

use App\Models\Manufacturer;
use App\Models\Material;
use App\Models\Product;
use App\Models\Stock;
use Inertia\Testing\AssertableInertia as Assert;

// Adding products is an admin page: admins only, from an allowed IP. See AdminAccessTest for everyone else.
beforeEach(fn () => asAdmin());

describe('GET /products/create', function () {
    test('renders the add products page with sorted options', function () {
        $zenith = Manufacturer::factory()->create(['name' => 'Zenith']);
        $acme = Manufacturer::factory()->create(['name' => 'Acme']);
        $wool = Material::factory()->create(['name' => 'Wool']);
        $linen = Material::factory()->create(['name' => 'Linen']);
        Product::factory()->for($zenith)->for($wool)->create(['colour' => 'navy']);
        Product::factory()->for($acme)->for($linen)->create(['colour' => 'black']);
        Product::factory()->for($acme)->for($wool)->create(['colour' => 'navy']);

        $this->get('/products/create')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('AddProducts')
                ->where('manufacturers', [['id' => $acme->id, 'name' => 'Acme'], ['id' => $zenith->id, 'name' => 'Zenith']])
                ->where('materials', [['id' => $linen->id, 'name' => 'Linen'], ['id' => $wool->id, 'name' => 'Wool']])
                ->where('colours', ['black', 'navy']));
    });

    test('renders with empty options when the database is empty', function () {
        $this->get('/products/create')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('AddProducts')
                ->has('manufacturers', 0)
                ->has('materials', 0)
                ->has('colours', 0));
    });
});

describe('POST /products', function () {
    beforeEach(function () {
        $this->manufacturer = Manufacturer::factory()->create(['name' => 'Acme']);
        $this->material = Material::factory()->create(['name' => 'Wool']);

        $this->valid = [
            'name' => 'Alpine Jacket',
            'colour' => 'navy',
            'size' => 'L',
            'price' => '12.4',
            'weight' => 350,
            'manufacturer_id' => $this->manufacturer->id,
            'material_id' => $this->material->id,
        ];
    });

    test('creates a product with an existing manufacturer and material', function () {
        $response = $this->post('/products', $this->valid);

        $product = Product::sole();
        $response->assertRedirect(route('products.show', $product));

        expect($product)
            ->name->toBe('Alpine Jacket')
            ->colour->toBe('navy')
            ->size->toBe('L')
            ->price->toBe('12.40')
            ->weight->toBe(350)
            ->manufacturer_id->toBe($this->manufacturer->id)
            ->material_id->toBe($this->material->id);
    });

    test('creates a new manufacturer and material from their names', function () {
        $this->post('/products', [
            ...$this->valid,
            'manufacturer_id' => null,
            'manufacturer_name' => '  Zenith  ',
            'material_id' => null,
            'material_name' => 'Linen',
        ])->assertRedirect();

        $product = Product::sole();

        expect($product->manufacturer->name)->toBe('Zenith')
            ->and($product->material->name)->toBe('Linen')
            ->and(Manufacturer::count())->toBe(2)
            ->and(Material::count())->toBe(2);
    });

    test('a new name matching an existing one reuses it', function () {
        $this->post('/products', [
            ...$this->valid,
            'manufacturer_id' => null,
            'manufacturer_name' => 'Acme',
            'material_id' => null,
            'material_name' => 'Wool',
        ])->assertRedirect();

        expect(Product::sole())
            ->manufacturer_id->toBe($this->manufacturer->id)
            ->material_id->toBe($this->material->id)
            ->and(Manufacturer::count())->toBe(1)
            ->and(Material::count())->toBe(1);
    });

    test('the new product shows up in the product list once it has stock', function () {
        $this->post('/products', $this->valid);

        // A new product has no stock yet, so it isn't listed.
        $this->get('/products')->assertInertia(fn (Assert $page) => $page->has('products', 0));

        Stock::factory()->for(Product::sole())->create(['quantity' => 4]);

        $this->get('/products')
            ->assertInertia(fn (Assert $page) => $page
                ->has('products', 1)
                ->where('products.0.name', 'Alpine Jacket')
                ->where('products.0.price', '12.40')
                ->where('products.0.available_quantity', 4));
    });

    test('invalid input is rejected and nothing is created', function (array $overrides, array|string $errors) {
        $this->from('/products/create')
            ->post('/products', [...$this->valid, ...$overrides])
            ->assertRedirect('/products/create')
            ->assertSessionHasErrors($errors);

        expect(Product::count())->toBe(0)
            ->and(Manufacturer::count())->toBe(1)
            ->and(Material::count())->toBe(1);
    })->with([
        'missing name' => [['name' => ''], 'name'],
        'missing colour' => [['colour' => ''], 'colour'],
        'missing size' => [['size' => ''], 'size'],
        'missing price' => [['price' => ''], 'price'],
        'name too long' => [['name' => str_repeat('a', 256)], 'name'],
        'non-numeric price' => [['price' => 'ten'], 'price'],
        'negative price' => [['price' => '-1'], 'price'],
        'price with three decimals' => [['price' => '9.999'], 'price'],
        'price too large' => [['price' => '100000000'], 'price'],
        'missing weight' => [['weight' => ''], 'weight'],
        'non-numeric weight' => [['weight' => 'heavy'], 'weight'],
        'decimal weight' => [['weight' => '1.5'], 'weight'],
        'zero weight' => [['weight' => 0], 'weight'],
        'negative weight' => [['weight' => -1], 'weight'],
        'weight too large' => [['weight' => 4294967296], 'weight'],
        'unknown manufacturer' => [['manufacturer_id' => 999], 'manufacturer_id'],
        'unknown material' => [['material_id' => 999], 'material_id'],
        'no manufacturer' => [['manufacturer_id' => null], ['manufacturer_id', 'manufacturer_name']],
        'no material' => [['material_id' => null], ['material_id', 'material_name']],
        'manufacturer id and name' => [['manufacturer_name' => 'Zenith'], 'manufacturer_id'],
        'material id and name' => [['material_name' => 'Linen'], 'material_id'],
        'blank new manufacturer name' => [['manufacturer_id' => null, 'manufacturer_name' => '   '], 'manufacturer_name'],
    ]);
});
