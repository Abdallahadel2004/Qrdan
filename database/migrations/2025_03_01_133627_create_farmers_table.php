<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::create('farmers', function (Blueprint $table) {
            $table->uuid('id')->primary(); // UUID بدلاً من ID العادي
            $table->string('name');
            $table->string('national_id')->unique(); // الرقم القومي
            $table->string('phone')->unique(); // رقم الهاتف
            $table->string('login_code')->unique(); // كود تسجيل الدخول العشوائي
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('farmers');
    }
};

