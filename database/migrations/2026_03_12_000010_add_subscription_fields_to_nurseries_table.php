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
            $table->string('stripe_customer_id')->nullable()->after('opening_times');
            $table->string('stripe_subscription_id')->nullable()->after('stripe_customer_id');
            $table->string('stripe_status')->nullable()->after('stripe_subscription_id');
            $table->timestamp('current_period_start')->nullable()->after('stripe_status');
            $table->timestamp('current_period_end')->nullable()->after('current_period_start');
            $table->timestamp('past_due_since')->nullable()->after('current_period_end');
            $table->timestamp('locked_at')->nullable()->after('past_due_since');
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
                'stripe_customer_id',
                'stripe_subscription_id',
                'stripe_status',
                'current_period_start',
                'current_period_end',
                'past_due_since',
                'locked_at',
            ]);
        });
    }
};
