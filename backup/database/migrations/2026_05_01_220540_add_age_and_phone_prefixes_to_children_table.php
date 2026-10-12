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
        Schema::table('children', function (Blueprint $table) {
               $table->string('age')->nullable()->after('date_of_birth');
            $table->string('parent_phone_prefix')->nullable()->after('parent_phone');
            $table->string('emergency_contact_phone_prefix')->nullable()->after('emergency_contact_phone');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('children', function (Blueprint $table) {
             $table->dropColumn(['age', 'parent_phone_prefix', 'emergency_contact_phone_prefix']);
        });
    }
};

