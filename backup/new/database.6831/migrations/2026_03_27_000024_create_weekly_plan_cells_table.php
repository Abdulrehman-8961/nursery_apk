<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('weekly_plan_cells', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('nursery_id');
            $table->unsignedBigInteger('weekly_plan_id');
            $table->unsignedTinyInteger('day_of_week'); // 1=Mon ... 7=Sun
            $table->unsignedBigInteger('weekly_plan_category_id');
            $table->longText('content')->nullable();
            $table->unsignedBigInteger('responsible_user_id')->nullable();
            $table->unsignedBigInteger('updated_by_user_id')->nullable();
            $table->dateTime('updated_at_time')->nullable();
            $table->timestamps();

            $table->unique(['weekly_plan_id', 'day_of_week', 'weekly_plan_category_id'], 'wpcell_uniq');
            $table->index(['nursery_id', 'weekly_plan_id'], 'wpcell_nursery_plan_idx');

            $table->foreign('nursery_id', 'wpcell_nursery_fk')->references('id')->on('nurseries')->onDelete('cascade');
            $table->foreign('weekly_plan_id', 'wpcell_plan_fk')->references('id')->on('weekly_plans')->onDelete('cascade');
            $table->foreign('weekly_plan_category_id', 'wpcell_cat_fk')->references('id')->on('weekly_plan_categories')->onDelete('cascade');
            $table->foreign('responsible_user_id', 'wpcell_resp_fk')->references('id')->on('users')->nullOnDelete();
            $table->foreign('updated_by_user_id', 'wpcell_updby_fk')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('weekly_plan_cells');
    }
};

