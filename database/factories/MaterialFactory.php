<?php

namespace Database\Factories;

use App\Models\Material;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Material>
 */
class MaterialFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->randomElement([
                'Recycled Polyester', 'Linen', 'Wool',
                'Organic Cotton', 'Hemp', 'Bamboo', 'Merino Wool', 'Tencel',
                'Cashmere', 'Silk', 'Denim', 'Corduroy', 'Fleece', 'Modal',
            ]),
        ];
    }
}
