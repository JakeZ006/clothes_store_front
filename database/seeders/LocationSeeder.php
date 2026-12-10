<?php

namespace Database\Seeders;

use App\Models\Location;
use Illuminate\Database\Seeder;

class LocationSeeder extends Seeder
{
    /**
     * Shelves to create: aisles A–D, each with 5 bays of 4 shelves (80 in all).
     * A smaller part of the layout LocationFactory picks from.
     */
    private const AISLES = ['A', 'B', 'C', 'D'];

    private const BAYS = 5;

    private const SHELVES = 4;

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (self::AISLES as $aisle) {
            foreach (range(1, self::BAYS) as $bay) {
                foreach (range(1, self::SHELVES) as $shelf) {
                    Location::factory()->create(compact('aisle', 'bay', 'shelf'));
                }
            }
        }
    }
}
