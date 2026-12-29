<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One month free trial for new nurseries: the card is saved at sign up and charged
     * automatically when the trial ends. Existing nurseries keep trial_available = false.
     */
    public function up()
    {
        Schema::table('nurseries', function (Blueprint $table) {
            $table->boolean('trial_available')->default(false)->after('billing_currency');
            $table->timestamp('trial_ends_at')->nullable()->after('trial_available');
            $table->timestamp('trial_canceled_at')->nullable()->after('trial_ends_at');
        });
    }

    public function down()
    {
        Schema::table('nurseries', function (Blueprint $table) {
            $table->dropColumn(['trial_available', 'trial_ends_at', 'trial_canceled_at']);
        });
    }
};
