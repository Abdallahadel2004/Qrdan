<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::create('growth_stages', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('stage_name');
            $table->integer('start_day');
            $table->integer('end_day');
            $table->float('min_temperature')->nullable();
            $table->float('max_temperature')->nullable();
            $table->float('min_humidity')->nullable();
            $table->float('max_humidity')->nullable();
            $table->float('min_nitrogen')->nullable();
            $table->float('max_nitrogen')->nullable();
            $table->float('min_phosphorus')->nullable();
            $table->float('max_phosphorus')->nullable();
            $table->float('min_potassium')->nullable();
            $table->float('max_potassium')->nullable();
            $table->timestamps();

            // تحسين سرعة البحث
            $table->index(['start_day', 'end_day']);
        });
    }

    public function down()
    {
        Schema::dropIfExists('growth_stages');
    }
};
