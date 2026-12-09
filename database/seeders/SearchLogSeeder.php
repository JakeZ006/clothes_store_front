<?php

namespace Database\Seeders;

use App\Models\Manufacturer;
use App\Models\Order;
use App\Models\Product;
use App\Models\SearchLog;
use Database\Factories\ProductFactory;
use Database\Factories\SearchLogFactory;
use Illuminate\Database\Seeder;

class SearchLogSeeder extends Seeder
{
    /**
     * Number of demo searches, spread over the last 90 days.
     */
    private const SEARCHES = 600;

    /**
     * Percentage of searches made by shoppers who went on to order.
     */
    private const ORDERING_SHARE = 35;

    /**
     * Run the database seeds. Needs products, so run it after ProductSeeder.
     *
     * Terms are garments, colours and manufacturers (popular ones picked more often), plus some
     * the shop doesn't sell. Each result count is what the search really returns.
     */
    public function run(): void
    {
        $terms = [
            ...ProductFactory::GARMENTS,
            ...ProductFactory::COLOURS,
            ...Manufacturer::pluck('name'),
            ...SearchLogFactory::UNMATCHED_TERMS,
        ];

        // Weight terms so a few are clearly the most searched, as in a real shop.
        $weighted = collect($terms)->flatMap(fn (string $term, int $i) => array_fill(0, max(1, 12 - $i % 12), $term))->all();

        $resultCounts = collect($terms)->mapWithKeys(fn (string $term) => [$term => Product::search($term)->count()]);

        // Searches made by shoppers who then ordered share the order's browser session, shortly before it,
        // so "searchers who ordered" on the analytics page has something to show.
        $orders = Order::whereNotNull('session_id')->get(['session_id', 'placed_at', 'device_type', 'user_agent']);

        for ($i = 0; $i < self::SEARCHES; $i++) {
            $term = fake()->randomElement($weighted);

            // Some shoppers type in lower case.
            $typed = fake()->boolean(60) ? mb_strtolower($term) : $term;

            $search = SearchLog::factory()->term($typed, $resultCounts[$term]);

            if ($orders->isNotEmpty() && fake()->boolean(self::ORDERING_SHARE)) {
                $order = $orders->random();
                $searchedAt = $order->placed_at->copy()->subMinutes(fake()->numberBetween(2, 90));

                $search = $search->state([
                    'session_id' => $order->session_id,
                    'device_type' => $order->device_type,
                    'user_agent' => $order->user_agent,
                    'searched_at' => $searchedAt,
                    'created_at' => $searchedAt,
                    'updated_at' => $searchedAt,
                ]);
            }

            $search->create();
        }
    }
}
