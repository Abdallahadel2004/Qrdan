<?php

namespace Database\Seeders;

use App\Models\Sector;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class SectorSeeder extends Seeder
{
    public function run(): void
    {
        $farmerId = 'c2ec00aa-0ebf-4dd5-aa2d-7ba8deea1364';

        for ($i = 1; $i <= 6; $i++) {
            Sector::firstOrCreate(
                [
                    'farmer_id' => $farmerId,
                    'sector_number' => $i,
                ],
                [
                    'id' => (string) Str::uuid(),
                    'internal_id' => $i,
                    'sodium_level' => rand(5, 15),
                    'moisture_level' => rand(10, 30),
                    'irrigation_status' => false,
                    'planting_date' => now()->subDays(rand(20, 40)),
                ]
            );
        }
    }
}
