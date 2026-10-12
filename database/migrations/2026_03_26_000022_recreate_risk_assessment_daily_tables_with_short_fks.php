<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // If a prior migration attempt created these tables without foreign keys,
        // recreate them with short constraint names (MySQL identifier length limits).
        Schema::dropIfExists('risk_assessment_daily_entries');
        Schema::dropIfExists('risk_assessment_daily_logs');

        Schema::create('risk_assessment_daily_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('nursery_id');
            $table->date('assessed_on');
            $table->unsignedBigInteger('room_id')->nullable();
            $table->timestamps();

            $table->unique(['nursery_id', 'assessed_on', 'room_id'], 'ra_daily_log_uniq');
            $table->foreign('nursery_id', 'ra_dl_nursery_fk')->references('id')->on('nurseries')->onDelete('cascade');
            $table->foreign('room_id', 'ra_dl_room_fk')->references('id')->on('rooms')->nullOnDelete();
            $table->index(['nursery_id', 'assessed_on'], 'ra_dl_nursery_day_idx');
        });

        Schema::create('risk_assessment_daily_entries', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('nursery_id');
            $table->unsignedBigInteger('risk_assessment_daily_log_id');
            $table->unsignedBigInteger('risk_assessment_item_id');
            $table->boolean('ticked')->default(false);
            $table->text('note')->nullable();
            $table->unsignedBigInteger('completed_by_user_id')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['risk_assessment_daily_log_id', 'risk_assessment_item_id'], 'ra_daily_entry_uniq');
            $table->foreign('nursery_id', 'ra_de_nursery_fk')->references('id')->on('nurseries')->onDelete('cascade');
            $table->foreign('risk_assessment_daily_log_id', 'ra_de_log_fk')->references('id')->on('risk_assessment_daily_logs')->onDelete('cascade');
            $table->index(['nursery_id', 'completed_by_user_id', 'completed_at'], 'ra_de_completed_idx');
        });

        // Optional foreign keys (created only if referenced tables exist).
        if (Schema::hasTable('risk_assessment_items')) {
            Schema::table('risk_assessment_daily_entries', function (Blueprint $table) {
                $table->foreign('risk_assessment_item_id', 'ra_de_item_fk')
                    ->references('id')
                    ->on('risk_assessment_items')
                    ->onDelete('cascade');
            });
        }

        if (Schema::hasTable('users')) {
            Schema::table('risk_assessment_daily_entries', function (Blueprint $table) {
                $table->foreign('completed_by_user_id', 'ra_de_completed_by_fk')
                    ->references('id')
                    ->on('users')
                    ->nullOnDelete();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('risk_assessment_daily_entries');
        Schema::dropIfExists('risk_assessment_daily_logs');
    }
};
