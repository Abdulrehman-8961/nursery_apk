<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_schedule_slots', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('nursery_id');
            $table->unsignedBigInteger('daily_schedule_id');
            $table->time('start_time');
            $table->time('end_time');
            $table->string('title', 160);
            $table->text('notes')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['nursery_id', 'daily_schedule_id', 'sort_order'], 'dss_schedule_sort_idx');
            $table->foreign('nursery_id', 'dss_nursery_fk')->references('id')->on('nurseries')->onDelete('cascade');
            $table->foreign('daily_schedule_id', 'dss_schedule_fk')->references('id')->on('daily_schedules')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_schedule_slots');
    }
};

