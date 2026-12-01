<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class GrowthStagesSeeder extends Seeder
{
    public function run()
    {
        // حذف كل البيانات القديمة لتجنب التكرار (بدون مشاكل foreign key)
        DB::table('growth_stages')->delete();

        $stages = [
            [
                'id' => Str::uuid(),
                'stage_name' => 'الإنبات وتكوين الجذور',
                'start_day' => 1,
                'end_day' => 15,
                'min_soil_humidity' => 70,
                'max_soil_humidity' => 80,
                'min_nitrogen' => 4,
                'max_nitrogen' => 6,
                'min_phosphorus' => 3,
                'max_phosphorus' => 5,
                'min_potassium' => 2,
                'max_potassium' => 4,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'id' => Str::uuid(),
                'stage_name' => 'بداية تكوين الاوراق والجذور',
                'start_day' => 16,
                'end_day' => 30,
                'min_soil_humidity' => 65,
                'max_soil_humidity' => 75,
                'min_nitrogen' => 6,
                'max_nitrogen' => 8,
                'min_phosphorus' => 2.5,
                'max_phosphorus' => 4,
                'min_potassium' => 3,
                'max_potassium' => 5,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'id' => Str::uuid(),
                'stage_name' => 'تعزيز النمو الخضري والتفرعات',
                'start_day' => 31,
                'end_day' => 45,
                'min_soil_humidity' => 60,
                'max_soil_humidity' => 70,
                'min_nitrogen' => 8,
                'max_nitrogen' => 12,
                'min_phosphorus' => 2,
                'max_phosphorus' => 3,
                'min_potassium' => 4,
                'max_potassium' => 6,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'id' => Str::uuid(),
                'stage_name' => 'نمو الأوراق والاستعداد للنمو السريع',
                'start_day' => 46,
                'end_day' => 60,
                'min_soil_humidity' => 55,
                'max_soil_humidity' => 65,
                'min_nitrogen' => 10,
                'max_nitrogen' => 15,
                'min_phosphorus' => 1.5,
                'max_phosphorus' => 2.5,
                'min_potassium' => 6,
                'max_potassium' => 8,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'id' => Str::uuid(),
                'stage_name' => 'التفرعات والنمو السريع',
                'start_day' => 61,
                'end_day' => 75,
                'min_soil_humidity' => 55,
                'max_soil_humidity' => 65,
                'min_nitrogen' => 12,
                'max_nitrogen' => 18,
                'min_phosphorus' => 1,
                'max_phosphorus' => 2,
                'min_potassium' => 6,
                'max_potassium' => 9,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'id' => Str::uuid(),
                'stage_name' => 'تكوين الساق والسنبلة',
                'start_day' => 76,
                'end_day' => 90,
                'min_soil_humidity' => 50,
                'max_soil_humidity' => 60,
                'min_nitrogen' => 10,
                'max_nitrogen' => 15,
                'min_phosphorus' => 1,
                'max_phosphorus' => 2,
                'min_potassium' => 7,
                'max_potassium' => 10,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'id' => Str::uuid(),
                'stage_name' => 'الإزهار وبداية ملء السنابل',
                'start_day' => 91,
                'end_day' => 105,
                'min_soil_humidity' => 45,
                'max_soil_humidity' => 55,
                'min_nitrogen' => 8,
                'max_nitrogen' => 12,
                'min_phosphorus' => 0.5,
                'max_phosphorus' => 1.5,
                'min_potassium' => 8,
                'max_potassium' => 12,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'id' => Str::uuid(),
                'stage_name' => 'اكتمال تكوين السنابل',
                'start_day' => 106,
                'end_day' => 120,
                'min_soil_humidity' => 40,
                'max_soil_humidity' => 50,
                'min_nitrogen' => 5,
                'max_nitrogen' => 10,
                'min_phosphorus' => 0.5,
                'max_phosphorus' => 1,
                'min_potassium' => 10,
                'max_potassium' => 15,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'id' => Str::uuid(),
                'stage_name' => 'امتلاء الحبوب',
                'start_day' => 121,
                'end_day' => 135,
                'min_soil_humidity' => 35,
                'max_soil_humidity' => 45,
                'min_nitrogen' => 5,
                'max_nitrogen' => 8,
                'min_phosphorus' => 0.5,
                'max_phosphorus' => 1,
                'min_potassium' => 10,
                'max_potassium' => 15,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'id' => Str::uuid(),
                'stage_name' => 'بداية النضج التدريجي',
                'start_day' => 136,
                'end_day' => 150,
                'min_soil_humidity' => 30,
                'max_soil_humidity' => 40,
                'min_nitrogen' => 3,
                'max_nitrogen' => 5,
                'min_phosphorus' => 0.5,
                'max_phosphorus' => 0.5,
                'min_potassium' => 8,
                'max_potassium' => 12,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'id' => Str::uuid(),
                'stage_name' => 'اقتراب النضج الكامل',
                'start_day' => 151,
                'end_day' => 165,
                'min_soil_humidity' => 25,
                'max_soil_humidity' => 35,
                'min_nitrogen' => 0,
                'max_nitrogen' => 3,
                'min_phosphorus' => 0,
                'max_phosphorus' => 0.5,
                'min_potassium' => 5,
                'max_potassium' => 8,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'id' => Str::uuid(),
                'stage_name' => 'مرحلة الحصاد',
                'start_day' => 166,
                'end_day' => 180,
                'min_soil_humidity' => 15,
                'max_soil_humidity' => 25,
                'min_nitrogen' => 0,
                'max_nitrogen' => 0,
                'min_phosphorus' => 0,
                'max_phosphorus' => 0,
                'min_potassium' => 0,
                'max_potassium' => 5,
                'created_at' => now(),
                'updated_at' => now()
            ],
        ];

        DB::table('growth_stages')->insert($stages);
    }
}
