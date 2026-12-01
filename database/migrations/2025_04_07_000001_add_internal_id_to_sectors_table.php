<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddInternalIdToSectorsTable extends Migration
{
    public function up()
    {
        Schema::table('sectors', function (Blueprint $table) {
            $table->integer('internal_id')->unique()->nullable()->after('id');
        });
    }

    public function down()
    {
        Schema::table('sectors', function (Blueprint $table) {
            $table->dropColumn('internal_id');
        });
    }
}
