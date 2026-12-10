<?php

namespace Database\Factories;

use App\Models\Location;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Location>
 */
class LocationFactory extends Factory
{
    /**
     * The warehouse layout: aisles A–F, each with 20 bays of 6 shelves.
     *
     * @var list<string>
     */
    public const AISLES = ['A', 'B', 'C', 'D', 'E', 'F'];

    public const BAYS = 20;

    public const SHELVES = 6;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // Pick a shelf no other factory location has taken, as each shelf must be unique.
        $shelvesPerAisle = self::BAYS * self::SHELVES;
        $n = fake()->unique()->numberBetween(0, count(self::AISLES) * $shelvesPerAisle - 1);

        return [
            'aisle' => self::AISLES[intdiv($n, $shelvesPerAisle)],
            'bay' => intdiv($n % $shelvesPerAisle, self::SHELVES) + 1,
            'shelf' => $n % self::SHELVES + 1,
        ];
    }
}
