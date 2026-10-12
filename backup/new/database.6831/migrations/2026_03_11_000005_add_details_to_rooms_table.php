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
            $table->string('short_description')->nullable()->after('name');
            $table->string('ratio_type')->nullable()->after('capacity');
            $table->unsignedInteger('ratio_teachers')->nullable()->after('ratio_type');
            $table->unsignedInteger('ratio_children')->nullable()->after('ratio_teachers');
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
            $table->dropColumn(['short_description', 'ratio_type', 'ratio_teachers', 'ratio_children']);
        });
    }
};
