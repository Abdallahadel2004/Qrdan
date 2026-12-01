<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('wheat_disease_stages', function (Blueprint $table) {
            $table->decimal('min_months', 4, 2)->change();
            $table->decimal('max_months', 4, 2)->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('wheat_disease_stages', function (Blueprint $table) {
            $table->integer('min_months')->change();
            $table->integer('max_months')->nullable()->change();
        });
    }
};
