<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_action_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('nursery_id');
            $table->unsignedBigInteger('user_id'); // staff member
            $table->unsignedBigInteger('room_id')->nullable();
            $table->string('action', 20); // created|updated|deleted
            $table->string('entity_type', 60); // message|bottle|diaper|...
            $table->unsignedBigInteger('entity_id')->nullable();
            $table->json('child_ids')->nullable();
            $table->dateTime('occurred_at')->nullable(); // business time (e.g., served_at), fallback created_at
            $table->json('meta')->nullable(); // summary payload
            $table->timestamps();

            $table->index(['nursery_id', 'occurred_at'], 'sal_nursery_time_idx');
            $table->index(['nursery_id', 'user_id', 'occurred_at'], 'sal_nursery_user_time_idx');

            $table->foreign('nursery_id', 'sal_nursery_fk')->references('id')->on('nurseries')->onDelete('cascade');
            $table->foreign('user_id', 'sal_user_fk')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('room_id', 'sal_room_fk')->references('id')->on('rooms')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_action_logs');
    }
};

