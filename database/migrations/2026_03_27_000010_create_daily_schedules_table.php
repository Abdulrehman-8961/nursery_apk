<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_schedules', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('nursery_id');
            $table->date('schedule_date');
            $table->string('share_token', 64)->nullable();
            $table->timestamps();

            $table->unique(['nursery_id', 'schedule_date'], 'ds_nursery_date_uniq');
            $table->index(['nursery_id', 'schedule_date'], 'ds_nursery_date_idx');
            $table->unique(['share_token'], 'ds_share_token_uniq');
            $table->foreign('nursery_id', 'ds_nursery_fk')->references('id')->on('nurseries')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_schedules');
    }
};

