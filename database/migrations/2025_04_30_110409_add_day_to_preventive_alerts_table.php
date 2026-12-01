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
        Schema::table('preventive_alerts', function (Blueprint $table) {
            $table->dropColumn('alert_time'); // إزالة عمود alert_time إذا كان موجود
            $table->integer('day')->default(0);
        });
    }
    public function down()
    {
        Schema::table('preventive_alerts', function (Blueprint $table) {
            $table->timestamp('alert_time')->nullable(); // إعادة العمود إذا تم التراجع
            $table->dropColumn('day');
        });
    }
};
