<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('phone_camera_images', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('sector_id');
            $table->string('image_path');
            $table->json('ai_result')->nullable();
            $table->timestamp('captured_at');
            $table->timestamps();

            $table->foreign('sector_id')
                  ->references('id')
                  ->on('sectors')
                  ->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('phone_camera_images');
    }
};
