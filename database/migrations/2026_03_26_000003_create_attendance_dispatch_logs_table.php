<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_dispatch_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nursery_id')->constrained()->cascadeOnDelete();
            $table->foreignId('child_id')->nullable()->constrained('children')->nullOnDelete();
            $table->date('session_date');
            $table->string('channel', 10); // email | sms
            $table->string('to', 255)->nullable();
            $table->string('status', 20)->default('queued'); // queued | sent | failed | skipped
            $table->text('error_message')->nullable();
            $table->json('payload')->nullable();
            $table->dateTime('sent_at')->nullable();
            $table->timestamps();

            $table->index(['nursery_id', 'session_date', 'channel']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendance_dispatch_logs');
    }
};

