<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::create('sensor_data', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('sector_id');
            $table->float('temperature')->nullable();
            $table->float('humidity')->nullable();
            $table->float('nitrogen')->nullable(); // ✅ تعديل الاسم ليطابق الـ Model
            $table->float('phosphorus')->nullable();
            $table->float('potassium')->nullable();
            $table->timestamp('recorded_at')->nullable()->useCurrent(); // ✅ جعلها تلقائية إذا لم تُرسل
            $table->timestamps();

            $table->foreign('sector_id')->references('id')->on('sectors')->cascadeOnDelete(); // 
        });
    }

    public function down()
    {
        Schema::dropIfExists('sensor_data');
    }
};
