<?php

namespace Database\Seeders;

use App\Models\Location;
use App\Models\Product;
use App\Models\Stock;
use Illuminate\Database\Seeder;

class StockSeeder extends Seeder
{
    /**
     * Share of products that are out of stock on purpose (always at least one): each keeps a
     * shelf but has 0 on it, so it's hidden from the product list and can't be ordered.
     */
    private const OUT_OF_STOCK_PERCENT = 10;

    /**
     * Run the database seeds.
     *
     * Each other product is put on 1–3 different shelves, picked at random. ProductSeeder and
     * LocationSeeder must run first.
     */
    public function run(): void
    {
        $locations = Location::all();
        $products = Product::all();

        $outOfStock = $products
            ->random(max(1, intdiv($products->count() * self::OUT_OF_STOCK_PERCENT, 100)))
            ->modelKeys();

        foreach ($products as $product) {
            if (in_array($product->id, $outOfStock, true)) {
                Stock::factory()->for($product)->for($locations->random())->create(['quantity' => 0]);

                continue;
            }

            foreach ($locations->random(random_int(1, 3)) as $location) {
                Stock::factory()
                    ->for($product)
                    ->for($location)
                    ->create(['quantity' => random_int(1, 60)]);
            }
        }
    }
}
