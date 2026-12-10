<?php

namespace Database\Factories;

use App\Models\OrderItem;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<OrderItem>
 */
class OrderItemFactory extends Factory
{
    /**
     * Define the model's default state: a copy of a new product, bought 1–3 times.
     *
     * Use forProduct() to copy an existing product instead.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // Closures only run for fields a state hasn't set, so forProduct() creates nothing extra.
        $product = fn (array $attributes): Product => Product::with(['manufacturer', 'material'])->whereKey($attributes['product_id'])->firstOrFail();

        return [
            'product_id' => Product::factory(),
            'product_name' => fn (array $attributes) => $product($attributes)->name,
            'manufacturer_id' => fn (array $attributes) => $product($attributes)->manufacturer_id,
            'manufacturer_name' => fn (array $attributes) => $product($attributes)->manufacturer->name,
            'material_id' => fn (array $attributes) => $product($attributes)->material_id,
            'material_name' => fn (array $attributes) => $product($attributes)->material->name,
            'colour' => fn (array $attributes) => $product($attributes)->colour,
            'size' => fn (array $attributes) => $product($attributes)->size,
            'unit_price' => fn (array $attributes) => $product($attributes)->price,
            'quantity' => fake()->numberBetween(1, 3),
            'line_total' => fn (array $attributes) => number_format((float) $attributes['unit_price'] * $attributes['quantity'], 2, '.', ''),
        ];
    }

    /**
     * Copy the given product's current details into the item.
     */
    public function forProduct(Product $product, int $quantity = 1): static
    {
        return $this->state(fn () => $this->snapshot($product, $quantity));
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(Product $product, int $quantity): array
    {
        $product->loadMissing(['manufacturer', 'material']);

        return [
            'product_id' => $product->id,
            'product_name' => $product->name,
            'manufacturer_id' => $product->manufacturer_id,
            'manufacturer_name' => $product->manufacturer->name,
            'material_id' => $product->material_id,
            'material_name' => $product->material->name,
            'colour' => $product->colour,
            'size' => $product->size,
            'weight' => $product->weight,
            'unit_price' => $product->price,
            'quantity' => $quantity,
            'line_total' => number_format((float) $product->price * $quantity, 2, '.', ''),
        ];
    }
}
