<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('child_attendance_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nursery_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('child_id')->constrained('children')->cascadeOnDelete();
            $table->foreignId('recorded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('session_date');
            $table->string('period', 2); // am | pm
            $table->dateTime('checked_in_at')->nullable();
            $table->dateTime('checked_out_at')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['nursery_id', 'session_date', 'period']);
            $table->unique(['child_id', 'session_date', 'period'], 'child_attendance_unique_child_day_period');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('child_attendance_sessions');
    }
};

