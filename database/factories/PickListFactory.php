<?php

namespace Database\Factories;

use App\Models\PickList;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * An empty pick list. To fill one with orders, use App\Services\Picking::start().
 *
 * @extends Factory<PickList>
 */
class PickListFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'picker_name' => fake()->firstName(),
            'completed_at' => null,
        ];
    }

    public function completed(): static
    {
        return $this->state(fn () => ['completed_at' => now()]);
    }
}
