<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::create('sectors', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('farmer_id');
            $table->uuid('growth_stage_id')->nullable(); // إضافة العلاقة مع جدول مراحل النمو
            $table->integer('sector_number'); // رقم القطاع (من 1 إلى 6)
            $table->float('sodium_level')->nullable();
            $table->float('moisture_level')->nullable();
            $table->boolean('irrigation_status')->default(false); // حالة الري
            $table->date('planting_date')->nullable(); // تاريخ الزراعة
            $table->timestamps();

            $table->foreign('farmer_id')->references('id')->on('farmers')->onDelete('cascade');
            $table->foreign('growth_stage_id')->references('id')->on('growth_stages')->onDelete('set null'); // إضافة المفتاح الخارجي
        });
    }

    public function down()
    {
        Schema::dropIfExists('sectors');
    }
};
