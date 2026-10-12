<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('weekly_plans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('nursery_id');
            $table->date('week_start_date'); // Monday
            $table->string('share_token', 64)->nullable();
            $table->timestamps();

            $table->unique(['nursery_id', 'week_start_date'], 'wp_nursery_week_uniq');
            $table->index(['nursery_id', 'week_start_date'], 'wp_nursery_week_idx');
            $table->unique(['share_token'], 'wp_share_token_uniq');
            $table->foreign('nursery_id', 'wp_nursery_fk')->references('id')->on('nurseries')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('weekly_plans');
    }
};

