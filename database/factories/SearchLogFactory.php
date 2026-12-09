<?php

namespace Database\Factories;

use App\Models\SearchLog;
use App\Support\DeviceType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SearchLog>
 */
class SearchLogFactory extends Factory
{
    /**
     * Things shoppers search for that the shop doesn't sell, so some searches have no results.
     *
     * @var list<string>
     */
    public const UNMATCHED_TERMS = ['kilt', 'wellies', 'swimsuit', 'beanie', 'trainers', 'scarf', 'gloves'];

    /**
     * Define the model's default state: a search some time in the last 90 days.
     *
     * Use term() to set the term and its result count together.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $term = fake()->randomElement([...ProductFactory::GARMENTS, ...ProductFactory::COLOURS]);
        $searchedAt = fake()->dateTimeBetween('-90 days');
        $userAgent = fake()->userAgent();

        return [
            'session_id' => fake()->sha1(),
            'term' => $term,
            'normalised_term' => SearchLog::normalise($term),
            'results_count' => fake()->numberBetween(0, 20),
            'filters' => fake()->optional(0.2)->passthrough(['colour' => fake()->randomElement(ProductFactory::COLOURS)]),
            'device_type' => DeviceType::fromUserAgent($userAgent),
            'user_agent' => $userAgent,
            'searched_at' => $searchedAt,
            'created_at' => $searchedAt,
            'updated_at' => $searchedAt,
        ];
    }

    /**
     * Search for the given term, with the given number of results.
     */
    public function term(string $term, int $resultsCount): static
    {
        return $this->state(fn () => [
            'term' => $term,
            'normalised_term' => SearchLog::normalise($term),
            'results_count' => $resultsCount,
        ]);
    }
}
