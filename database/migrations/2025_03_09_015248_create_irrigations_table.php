<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::create('irrigations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('sector_id');
            $table->float('humidity'); // نسبة الرطوبة عند تشغيل/إيقاف الري
            $table->string('action'); // "start" أو "stop"
            $table->boolean('irrigation_status')->default(false); // الحالة الحقيقية للري
            $table->timestamps();
            
            $table->foreign('sector_id')->references('id')->on('sectors')->onDelete('cascade');
            
        });
    }

    public function down()
    {
        Schema::dropIfExists('irrigations');
    }
};
