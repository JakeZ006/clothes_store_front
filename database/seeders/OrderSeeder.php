<?php

namespace Database\Seeders;

use App\Models\Order;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    /**
     * Number of demo orders, spread over the last 90 days.
     */
    private const ORDERS = 150;

    /**
     * Run the database seeds. Needs products, so run it after ProductSeeder.
     */
    public function run(): void
    {
        Order::factory()->count(self::ORDERS)->withItems()->create();
    }
}
