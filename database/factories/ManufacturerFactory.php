<?php

namespace Database\Factories;

use App\Models\Manufacturer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Manufacturer>
 */
class ManufacturerFactory extends Factory
{
    /**
     * The longest a manufacturer name can be.
     */
    public const MAX_NAME_LENGTH = 10;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // Keep drawing unique single-word names until one fits within the limit.
        do {
            $name = fake()->unique()->lastName();
        } while (mb_strlen($name) > self::MAX_NAME_LENGTH);

        return [
            'name' => $name,
        ];
    }
}
