<?php

namespace Database\Seeders;

use App\Models\Manufacturer;
use App\Models\Material;
use App\Models\Product;
use Database\Factories\ProductFactory;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Range for how many products each manufacturer makes, picked at random per manufacturer.
     * The maximum must not exceed the number of garments, as each product is a different garment.
     */
    private const MIN_PRODUCTS_PER_MANUFACTURER = 5;

    private const MAX_PRODUCTS_PER_MANUFACTURER = 15;

    /**
     * Run the database seeds.
     *
     * Each manufacturer gets between 5 and 15 different garments, each made from one of the
     * materials created by MaterialSeeder, picked at random. ManufacturerSeeder
     * and MaterialSeeder must run first.
     */
    public function run(): void
    {
        $materials = Material::all();

        foreach (Manufacturer::all() as $manufacturer) {
            $garments = collect(ProductFactory::GARMENTS)
                ->shuffle()
                ->take(random_int(self::MIN_PRODUCTS_PER_MANUFACTURER, self::MAX_PRODUCTS_PER_MANUFACTURER));

            foreach ($garments as $garment) {
                Product::factory()
                    ->for($manufacturer)
                    ->recycle($materials)
                    ->garment($garment)
                    ->create();
            }
        }
    }
}
