<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::table('growth_stages', function (Blueprint $table) {
            $table->renameColumn('min_humidity', 'min_soil_humidity');
            $table->renameColumn('max_humidity', 'max_soil_humidity');
        });
    }
    public function down()
    {
        Schema::table('growth_stages', function (Blueprint $table) {
            $table->renameColumn('min_soil_humidity', 'min_humidity');
            $table->renameColumn('max_soil_humidity', 'max_humidity');
        });
    }
};
