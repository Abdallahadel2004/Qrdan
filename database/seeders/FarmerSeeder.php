<?php

namespace Database\Seeders;

use App\Models\Farmer;
use Illuminate\Database\Seeder;

class FarmerSeeder extends Seeder
{
    public function run(): void
    {
        Farmer::firstOrCreate(
            ['id' => 'c2ec00aa-0ebf-4dd5-aa2d-7ba8deea1364'],
            [
                'name' => 'Test Farmer',
                'national_id' => '12345678901234',
                'phone' => '01012345678',
                'login_code' => 'ABC123',
                'latitude' => 30.0444,
                'longitude' => 31.2357,
            ]
        );
    }
}
