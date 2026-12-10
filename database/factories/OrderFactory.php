<?php

namespace Database\Factories;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Services\Cart;
use Faker\Factory as FakerFactory;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Order>
 */
class OrderFactory extends Factory
{
    /**
     * Cities orders are delivered to, with their county.
     *
     * @var array<string, string>
     */
    private const CITIES = [
        'London' => 'Greater London',
        'Bristol' => 'Avon',
        'Manchester' => 'Greater Manchester',
        'Leeds' => 'West Yorkshire',
        'Birmingham' => 'West Midlands',
        'Brighton' => 'East Sussex',
        'Glasgow' => 'Lanarkshire',
        'Cardiff' => 'South Glamorgan',
    ];

    /**
     * Define the model's default state: a UK order placed some time in the last 90 days.
     *
     * Totals start at zero; withItems() adds products and fills them in.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $placedAt = fake()->dateTimeBetween('-90 days');

        // The app's Faker is en_US; these orders are UK ones, with real-looking names, streets and postcodes.
        $uk = FakerFactory::create('en_GB');
        $city = fake()->randomElement(array_keys(self::CITIES));

        return [
            // Set here too, so it's there even if model events are switched off.
            'reference' => 'ORD-'.Str::ulid(),
            'status' => Order::STATUS_PAID,
            'user_id' => User::factory(),
            'session_id' => fake()->sha1(),
            'customer_name' => $uk->name(),
            'email' => fake()->safeEmail(),
            'phone' => fake()->optional()->numerify('07700 9#####'),
            'address_line_1' => $uk->buildingNumber().' '.$uk->streetName(),
            'address_line_2' => fake()->optional(0.3)->passthrough('Flat '.fake()->numberBetween(1, 20)),
            'city' => $city,
            'county' => fake()->boolean(70) ? self::CITIES[$city] : null,
            'postcode' => $uk->postcode(),
            'country' => 'GB',
            'currency' => 'GBP',
            'subtotal' => '0.00',
            'total' => '0.00',
            'item_count' => 0,
            'line_count' => 0,
            'device_type' => fake()->randomElement(['desktop', 'desktop', 'mobile', 'mobile', 'mobile', 'tablet']),
            'user_agent' => fake()->userAgent(),
            'placed_at' => $placedAt,
            'paid_at' => $placedAt, // paid at checkout, like a real order
            'created_at' => $placedAt,
            'updated_at' => $placedAt,
        ];
    }

    /**
     * Percentage of random orders that are a single product bought once.
     */
    private const SINGLE_ITEM_CHANCE = 40;

    /**
     * Add 1–4 existing products (or the given number) and fill in the order's totals.
     *
     * Without a line count, SINGLE_ITEM_CHANCE% of orders hold exactly one item.
     */
    public function withItems(?int $lines = null): static
    {
        return $this->afterCreating(function (Order $order) use ($lines) {
            $singleItem = $lines === null && fake()->boolean(self::SINGLE_ITEM_CHANCE);
            $products = Product::inRandomOrder()->limit($singleItem ? 1 : ($lines ?? fake()->numberBetween(1, 4)))->get();

            foreach ($products as $product) {
                OrderItem::factory()
                    ->for($order)
                    ->forProduct($product, $singleItem ? 1 : fake()->numberBetween(1, 3))
                    ->create(['created_at' => $order->placed_at, 'updated_at' => $order->placed_at]);
            }

            $items = $order->items()->get();
            $subtotalPence = $items->sum(fn (OrderItem $item) => Cart::toPence($item->line_total));

            $order->update([
                'subtotal' => Cart::fromPence($subtotalPence),
                'total' => Cart::fromPence($subtotalPence),
                'item_count' => $items->sum('quantity'),
                'line_count' => $items->count(),
            ]);
        });
    }
}
