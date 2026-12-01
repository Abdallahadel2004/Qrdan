<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::create('camera_images', function (Blueprint $table) {
            $table->id();
            $table->char('sector_id', 36); // القطاع الذي تم التقاط الصورة فيه
            $table->string('image_path'); // مسار حفظ الصورة
            $table->json('ai_result')->nullable();
            $table->timestamp('captured_at')->nullable(); // وقت التقاط الصورة
            $table->timestamps();

            // مفتاح أجنبي للربط مع جدول القطاعات
            $table->foreign('sector_id')->references('id')->on('sectors')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('camera_images');
    }
};
