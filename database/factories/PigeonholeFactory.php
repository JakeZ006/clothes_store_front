<?php

namespace Database\Factories;

use App\Models\Pigeonhole;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Pigeonhole>
 */
class PigeonholeFactory extends Factory
{
    /**
     * Define the model's default state: an empty slot.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => 'PH-'.str_pad((string) fake()->unique()->numberBetween(1, 999), 2, '0', STR_PAD_LEFT),
            'order_id' => null,
        ];
    }
}
