<?php

use App\Models\Product;
use Illuminate\Database\QueryException;

test('the factory gives every product a weight in grams', function () {
    Product::factory()->count(10)->create();

    Product::all()->each(fn (Product $product) => expect($product->weight)
        ->toBeInt()
        ->toBeGreaterThanOrEqual(100)
        ->toBeLessThanOrEqual(1500));
});

test('the weight can be read by product id', function () {
    $product = Product::factory()->create(['weight' => 425]);

    expect(Product::whereKey($product->id)->value('weight'))->toBe(425);
});

test('a product cannot be saved without a weight', function () {
    Product::factory()->create(['weight' => null]);
})->throws(QueryException::class);

test('the weight is cast to an integer', function () {
    $product = Product::factory()->create(['weight' => '250']);

    expect($product->fresh()->weight)->toBe(250);
});
