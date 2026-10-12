<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('rooms', function (Blueprint $table) {
            $table->time('ratio_time_from')->nullable()->after('ratio_children');
            $table->time('ratio_time_to')->nullable()->after('ratio_time_from');
            $table->unsignedInteger('ratio_time_teachers')->nullable()->after('ratio_time_to');
            $table->unsignedInteger('ratio_time_children')->nullable()->after('ratio_time_teachers');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('rooms', function (Blueprint $table) {
            $table->dropColumn(['ratio_time_from', 'ratio_time_to', 'ratio_time_teachers', 'ratio_time_children']);
        });
    }
};
