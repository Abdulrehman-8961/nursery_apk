<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('nurseries', function (Blueprint $table) {
            $table->boolean('billing_enabled')->default(false)->after('opening_times');
            $table->unsignedInteger('billing_monthly_amount')->nullable()->after('billing_enabled'); // cents
            $table->string('billing_currency', 10)->default('usd')->after('billing_monthly_amount');
        });
    }

    public function down()
    {
        Schema::table('nurseries', function (Blueprint $table) {
            $table->dropColumn(['billing_enabled', 'billing_monthly_amount', 'billing_currency']);
        });
    }
};

