<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('children', function (Blueprint $table) {
            $table->boolean('booking_full_day')->default(false);
            $table->json('booking_full_day_days')->nullable();
            $table->boolean('booking_morning')->default(false);
            $table->json('booking_morning_days')->nullable();
            $table->boolean('booking_afternoon')->default(false);
            $table->json('booking_afternoon_days')->nullable();
            $table->date('booking_period_from')->nullable();
            $table->date('booking_period_to')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('children', function (Blueprint $table) {
            $table->dropColumn([
                'booking_full_day',
                'booking_full_day_days',
                'booking_morning',
                'booking_morning_days',
                'booking_afternoon',
                'booking_afternoon_days',
                'booking_period_from',
                'booking_period_to',
            ]);
        });
    }
};
