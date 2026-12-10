<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Seeder;

class OrderSeeder extends Seeder
{
    /**
     * Number of demo orders, spread over the last 90 days.
     */
    private const ORDERS = 150;

    /**
     * Number of demo customer accounts the orders are shared between.
     */
    private const CUSTOMERS = 40;

    /**
     * Run the database seeds. Needs products, so run it after ProductSeeder.
     */
    public function run(): void
    {
        // A pool of demo customers, so most of them have placed more than one order.
        $customers = User::factory()->count(self::CUSTOMERS)->create();

        Order::factory()->count(self::ORDERS)->recycle($customers)->withItems()->create();
    }
}
