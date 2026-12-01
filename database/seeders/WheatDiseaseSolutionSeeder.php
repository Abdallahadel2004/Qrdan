<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class WheatDiseaseSolutionSeeder extends Seeder
{
    public function run()
    {
        DB::table('wheat_disease_solutions')->delete();
        $solutions = [
            // Rust (الصدأ)
            ['disease_name' => 'rust', 'stage' => 'مبكرة', 'solution' => 'رش Tebuconazole أو Propiconazole فور ظهور البقع الصفراء.'],
            ['disease_name' => 'rust', 'stage' => 'متوسطة', 'solution' => 'استخدام Azoxystrobin عند انتشار المرض.'],
            ['disease_name' => 'rust', 'stage' => 'متقدمة', 'solution' => 'استخدام Tebuconazole مع Mancozeb للحالات الشديدة.'],

            // Septoria Leaf Blotch (التبقع السبتوري)
            ['disease_name' => 'septoria_blotch', 'stage' => 'مبكرة', 'solution' => 'رش Tebuconazole أو Mancozeb.'],
            ['disease_name' => 'septoria_blotch', 'stage' => 'متوسطة', 'solution' => 'استخدام Prothioconazole.'],
            ['disease_name' => 'septoria_blotch', 'stage' => 'متقدمة', 'solution' => 'استخدام Mancozeb + Tebuconazole عند شدة العدوى.'],

            // Powdery Mildew (البياض الدقيقي)
            ['disease_name' => 'powdery_mildew', 'stage' => 'مبكرة', 'solution' => 'رش مبيدات فطرية تحتوي على الكبريت أو Tebuconazole.'],
            ['disease_name' => 'powdery_mildew', 'stage' => 'متوسطة', 'solution' => 'استخدام Azoxystrobin عند استمرار المرض.'],
            ['disease_name' => 'powdery_mildew', 'stage' => 'متقدمة', 'solution' => 'استخدام Strobilurins + Triazoles للحالات المتقدمة.'],

            // Aphid (المن)
            ['disease_name' => 'aphid', 'stage' => 'مبكرة', 'solution' => 'رش مستخلصات النيم أو النوم.'],
            ['disease_name' => 'aphid', 'stage' => 'متوسطة', 'solution' => 'استخدام Imidacloprid.'],
            ['disease_name' => 'aphid', 'stage' => 'متقدمة', 'solution' => 'استخدام Lambda + Thiamethoxam أو cyhalothrin للحالات الشديدة.'],
        ];

        DB::table('wheat_disease_solutions')->insert($solutions);
    }
}
