<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medicine_reminder_child', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('medicine_reminder_id');
            $table->unsignedBigInteger('child_id');
            $table->timestamps();

            $table->unique(['medicine_reminder_id', 'child_id']);
            $table->foreign('medicine_reminder_id')->references('id')->on('medicine_reminders')->onDelete('cascade');
            $table->foreign('child_id')->references('id')->on('children')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('medicine_reminder_child');
    }
};
