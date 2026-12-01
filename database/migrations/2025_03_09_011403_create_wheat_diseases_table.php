<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        Schema::create('wheat_diseases', function (Blueprint $table) {
            $table->id();
            $table->uuid('sector_id'); // رقم القطاع
            
            // وجود المرض (true/false)
            $table->boolean('rust')->default(false);
            $table->boolean('septoria_blotch')->default(false);
            $table->boolean('powdery_mildew')->default(false);
            $table->boolean('aphid')->default(false);

            // تاريخ اكتشاف المرض
            $table->date('rust_detected_at')->nullable();
            $table->date('septoria_blotch_detected_at')->nullable();
            $table->date('powdery_mildew_detected_at')->nullable();
            $table->date('aphid_detected_at')->nullable();

            $table->timestamps();

            $table->foreign('sector_id')->references('id')->on('sectors')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('wheat_diseases');
    }
};
