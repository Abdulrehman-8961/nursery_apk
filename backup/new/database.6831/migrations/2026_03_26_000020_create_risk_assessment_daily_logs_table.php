<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('risk_assessment_daily_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('nursery_id');
            $table->date('assessed_on');
            $table->unsignedBigInteger('room_id')->nullable();
            $table->timestamps();

            $table->unique(['nursery_id', 'assessed_on', 'room_id'], 'ra_daily_log_uniq');
            // Use short foreign key names to avoid MySQL identifier length limits.
            $table->foreign('nursery_id', 'ra_dl_nursery_fk')->references('id')->on('nurseries')->onDelete('cascade');
            $table->foreign('room_id', 'ra_dl_room_fk')->references('id')->on('rooms')->nullOnDelete();
            $table->index(['nursery_id', 'assessed_on'], 'ra_dl_nursery_day_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('risk_assessment_daily_logs');
    }
};
