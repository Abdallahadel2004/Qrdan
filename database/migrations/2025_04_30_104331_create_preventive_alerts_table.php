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
        Schema::create('preventive_alerts', function (Blueprint $table) {
            $table->id();
            $table->string('stage');
            $table->text('message');
            $table->timestamp('alert_time')->nullable();
            $table->string('repetition')->nullable();
            $table->timestamps();
        });
    }
    public function down()
    {
        Schema::dropIfExists('preventive_alerts');
    }
};
