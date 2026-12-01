<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::create('alerts', function (Blueprint $table) {
            $table->id();
            $table->uuid('farmer_id'); // يستخدم UUID لأنه مرتبط بجدول farmers
            $table->uuid('sector_id'); // تعديل هنا لاستخدام UUID بدلاً من foreignId
            $table->text('message');
            $table->timestamp('alert_time');
            $table->timestamps();

            $table->foreign('farmer_id')->references('id')->on('farmers')->onDelete('cascade');
            $table->foreign('sector_id')->references('id')->on('sectors')->onDelete('cascade');
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('alerts');
    }
};

