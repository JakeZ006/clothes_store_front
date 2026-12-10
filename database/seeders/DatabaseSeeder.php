<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    // Model events stay on: creating an order item makes its units (OrderItem::booted).

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Demo logins, both with the password "password". Local use only.
        User::factory()->admin()->create(['name' => 'Demo Admin', 'email' => 'admin@example.com']);
        User::factory()->picker()->create(['name' => 'Demo Picker', 'email' => 'picker@example.com']);
        User::factory()->create(['name' => 'Demo Customer', 'email' => 'customer@example.com']);

        $this->call([
            ManufacturerSeeder::class,
            MaterialSeeder::class,
            ProductSeeder::class,
            LocationSeeder::class,
            StockSeeder::class,
            PackagingSeeder::class,
            PigeonholeSeeder::class,
            OrderSeeder::class,
            SearchLogSeeder::class,
        ]);
    }
}
