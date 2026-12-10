<?php

namespace Database\Seeders;

use App\Models\Pigeonhole;
use Illuminate\Database\Seeder;

class PigeonholeSeeder extends Seeder
{
    /**
     * Number of pigeonholes, coded PH-01 to PH-12.
     */
    public const COUNT = 12;

    /**
     * Run the database seeds. All start empty.
     */
    public function run(): void
    {
        foreach (range(1, self::COUNT) as $n) {
            Pigeonhole::factory()->create(['code' => sprintf('PH-%02d', $n)]);
        }
    }
}
