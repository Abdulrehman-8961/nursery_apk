<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('medicine_reminders', 'repeat_interval_minutes')) {
            return;
        }

        Schema::table('medicine_reminders', function (Blueprint $table) {
            $table->unsignedSmallInteger('repeat_interval_minutes')->nullable()->after('is_daily');
        });
    }

    public function down(): void
    {
        if (!Schema::hasColumn('medicine_reminders', 'repeat_interval_minutes')) {
            return;
        }

        Schema::table('medicine_reminders', function (Blueprint $table) {
            $table->dropColumn('repeat_interval_minutes');
        });
    }
};
