<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::create('wheat_disease_solutions', function (Blueprint $table) {
            $table->id();
            $table->string('disease_name');
            $table->string('stage'); // (مبكرة - متوسطة - متقدمة)
            $table->text('solution'); // الحل المقترح لكل مرحلة
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('wheat_disease_solutions');
    }
};
