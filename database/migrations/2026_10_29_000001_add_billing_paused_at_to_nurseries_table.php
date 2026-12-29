<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Super Admin "Pause charging": while set, nursery:charge skips the nursery and it is never locked.
     */
    public function up()
    {
        Schema::table('nurseries', function (Blueprint $table) {
            $table->timestamp('billing_paused_at')->nullable()->after('trial_canceled_at');
        });
    }

    public function down()
    {
        Schema::table('nurseries', function (Blueprint $table) {
            $table->dropColumn('billing_paused_at');
        });
    }
};
