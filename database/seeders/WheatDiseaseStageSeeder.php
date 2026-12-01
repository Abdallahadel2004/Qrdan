<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class WheatDiseaseStageSeeder extends Seeder
{
    public function run()
    {
        Schema::disableForeignKeyConstraints();
        DB::table('wheat_disease_solutions')->delete();
        DB::table('wheat_disease_stages')->delete();
        Schema::enableForeignKeyConstraints();

        $stages = [
            // Rust
            ['disease_name' => 'rust', 'stage' => 'مبكرة', 'min_months' => 2, 'max_months' => 3.99],
            ['disease_name' => 'rust', 'stage' => 'متوسطة', 'min_months' => 4, 'max_months' => 4.99],
            ['disease_name' => 'rust', 'stage' => 'متقدمة', 'min_months' => 5, 'max_months' => 5.9],

            // Septoria blotch
            ['disease_name' => 'septoria_blotch', 'stage' => 'مبكرة', 'min_months' => 2, 'max_months' => 3],
            ['disease_name' => 'septoria_blotch', 'stage' => 'متوسطة', 'min_months' => 3, 'max_months' => 4],
            ['disease_name' => 'septoria_blotch', 'stage' => 'متقدمة', 'min_months' => 4, 'max_months' => 5.9],

            // Powdery mildew
            ['disease_name' => 'powdery_mildew', 'stage' => 'مبكرة', 'min_months' => 2, 'max_months' => 2.99],
            ['disease_name' => 'powdery_mildew', 'stage' => 'متوسطة', 'min_months' => 3, 'max_months' => 4],
            ['disease_name' => 'powdery_mildew', 'stage' => 'متقدمة', 'min_months' => 4, 'max_months' => 5.9],

            // Aphid
            ['disease_name' => 'aphid', 'stage' => 'مبكرة', 'min_months' => 1, 'max_months' => 2.99],
            ['disease_name' => 'aphid', 'stage' => 'متوسطة', 'min_months' => 3, 'max_months' => 4],
            ['disease_name' => 'aphid', 'stage' => 'متقدمة', 'min_months' => 4, 'max_months' => 5.9],
        ];

        DB::table('wheat_disease_stages')->insert($stages);
    }
}
