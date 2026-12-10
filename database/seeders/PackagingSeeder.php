<?php

namespace Database\Seeders;

use App\Models\Packaging;
use Illuminate\Database\Seeder;

class PackagingSeeder extends Seeder
{
    /**
     * The three types of packaging: how many items and how much weight (grams) each can hold.
     *
     * @var list<array{name: string, max_units: int, max_weight: int}>
     */
    public const TYPES = [
        ['name' => 'Mailer bag', 'max_units' => 2, 'max_weight' => 1000],
        ['name' => 'Small box', 'max_units' => 5, 'max_weight' => 5000],
        ['name' => 'Large box', 'max_units' => 15, 'max_weight' => 15000],
    ];

    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        foreach (self::TYPES as $type) {
            Packaging::factory()->create($type);
        }
    }
}
