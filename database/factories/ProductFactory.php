<?php

namespace Database\Factories;

use App\Models\Manufacturer;
use App\Models\Material;
use App\Models\Product;
use App\Models\Stock;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Types of clothing a product can be.
     *
     * @var list<string>
     */
    public const GARMENTS = [
        'T-Shirt', 'Polo Shirt', 'Long Sleeve Top', 'Hoodie', 'Sweatshirt', 'Jumper', 'Cardigan',
        'Shirt', 'Jacket', 'Coat', 'Jeans', 'Chinos', 'Joggers', 'Shorts', 'Dress', 'Skirt', 'Vest',
    ];

    /**
     * Clothing colours, as CSS named colour keywords so they can be used
     * directly as HTML/CSS colour values.
     *
     * @var list<string>
     */
    public const COLOURS = [
        'black', 'white', 'navy', 'grey', 'olive', 'maroon', 'beige', 'forestgreen', 'skyblue', 'darkslategray',
    ];

    /**
     * Words that describe a garment's style.
     *
     * @var list<string>
     */
    private const STYLES = [
        'Classic', 'Relaxed', 'Slim Fit', 'Oversized', 'Heavyweight', 'Lightweight', 'Cropped', 'Vintage',
    ];

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'manufacturer_id' => Manufacturer::factory(),
            'material_id' => Material::factory(),
            'name' => fake()->randomElement(self::STYLES).' '.fake()->randomElement(self::GARMENTS),
            'colour' => fake()->randomElement(self::COLOURS),
            'size' => fake()->randomElement(['XS', 'S', 'M', 'L', 'XL', 'XXL']),
            'weight' => fake()->numberBetween(100, 1500),
            'price' => fake()->randomFloat(2, 8, 120),
        ];
    }

    /**
     * Put this many of the product on a shelf, so it shows in the product list and can be ordered.
     */
    public function inStock(int $quantity = 10): static
    {
        return $this->has(Stock::factory()->state(['quantity' => $quantity]), 'stock');
    }

    /**
     * Give the product a stock row with none left, as the seeder does on purpose for some.
     */
    public function outOfStock(): static
    {
        return $this->inStock(0);
    }

    /**
     * Make the product a specific type of garment, e.g. "Hoodie".
     */
    public function garment(string $garment): static
    {
        return $this->state(fn (array $attributes) => [
            'name' => fake()->randomElement(self::STYLES).' '.$garment,
        ]);
    }
}
