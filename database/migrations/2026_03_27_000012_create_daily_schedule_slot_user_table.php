<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_schedule_slot_user', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('daily_schedule_slot_id');
            $table->unsignedBigInteger('user_id');
            $table->timestamps();

            $table->unique(['daily_schedule_slot_id', 'user_id'], 'dssu_slot_user_uniq');
            $table->foreign('daily_schedule_slot_id', 'dssu_slot_fk')->references('id')->on('daily_schedule_slots')->onDelete('cascade');
            $table->foreign('user_id', 'dssu_user_fk')->references('id')->on('users')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_schedule_slot_user');
    }
};

