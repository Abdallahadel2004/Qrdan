<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::create('wheat_disease_stages', function (Blueprint $table) {
            $table->id();
            $table->string('disease_name');
            $table->string('stage'); // (مبكرة - متوسطة - متقدمة)
            $table->integer('min_months'); // الحد الأدنى لفترة المرحلة
            $table->integer('max_months')->nullable(); // الحد الأقصى لفترة المرحلة
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('wheat_disease_stages');
    }
};

