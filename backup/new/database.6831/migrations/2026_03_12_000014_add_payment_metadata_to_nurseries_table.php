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
        Schema::table('nurseries', function (Blueprint $table) {
            $table->string('last_payment_intent_id')->nullable()->after('stripe_payment_method_id');
            $table->string('last_payment_charge_id')->nullable()->after('last_payment_intent_id');
            $table->unsignedInteger('last_payment_amount')->nullable()->after('last_payment_charge_id');
            $table->string('last_payment_currency', 10)->nullable()->after('last_payment_amount');
            $table->string('last_payment_method_last4', 8)->nullable()->after('last_payment_currency');
            $table->string('last_payment_method_brand', 40)->nullable()->after('last_payment_method_last4');
            $table->timestamp('last_payment_at')->nullable()->after('last_payment_method_brand');
            $table->timestamp('due_notice_sent_at')->nullable()->after('last_payment_at');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('nurseries', function (Blueprint $table) {
            $table->dropColumn([
                'last_payment_intent_id',
                'last_payment_charge_id',
                'last_payment_amount',
                'last_payment_currency',
                'last_payment_method_last4',
                'last_payment_method_brand',
                'last_payment_at',
                'due_notice_sent_at',
            ]);
        });
    }
};
