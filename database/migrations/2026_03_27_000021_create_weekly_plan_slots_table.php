<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('weekly_plan_slots', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('nursery_id');
            $table->unsignedBigInteger('weekly_plan_id');
            $table->unsignedTinyInteger('day_of_week'); // 1=Mon ... 7=Sun
            $table->time('start_time');
            $table->time('end_time');
            $table->string('title', 160);
            $table->text('notes')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['weekly_plan_id', 'day_of_week', 'sort_order'], 'wps_plan_day_sort_idx');
            $table->index(['nursery_id', 'weekly_plan_id'], 'wps_nursery_plan_idx');
            $table->foreign('nursery_id', 'wps_nursery_fk')->references('id')->on('nurseries')->onDelete('cascade');
            $table->foreign('weekly_plan_id', 'wps_plan_fk')->references('id')->on('weekly_plans')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('weekly_plan_slots');
    }
};

