<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('nurseries', function (Blueprint $table) {
            $table->timestamp('disabled_at')->nullable()->after('locked_at');
            $table->string('disabled_reason')->nullable()->after('disabled_at');
        });
    }

    public function down()
    {
        Schema::table('nurseries', function (Blueprint $table) {
            $table->dropColumn(['disabled_at', 'disabled_reason']);
        });
    }
};

