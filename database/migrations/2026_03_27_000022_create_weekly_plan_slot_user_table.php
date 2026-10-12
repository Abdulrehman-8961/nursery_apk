<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('weekly_plan_slot_user', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('weekly_plan_slot_id');
            $table->unsignedBigInteger('user_id');
            $table->timestamps();

            $table->unique(['weekly_plan_slot_id', 'user_id'], 'wpsu_slot_user_uniq');
            $table->foreign('weekly_plan_slot_id', 'wpsu_slot_fk')->references('id')->on('weekly_plan_slots')->onDelete('cascade');
            $table->foreign('user_id', 'wpsu_user_fk')->references('id')->on('users')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('weekly_plan_slot_user');
    }
};

