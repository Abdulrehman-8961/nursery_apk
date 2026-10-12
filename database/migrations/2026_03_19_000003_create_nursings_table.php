<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nursings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('nursery_id');
            $table->unsignedBigInteger('room_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->dateTime('recorded_at')->nullable();
            $table->unsignedInteger('duration_minutes')->nullable();
            $table->unsignedInteger('left_minutes')->nullable();
            $table->unsignedInteger('right_minutes')->nullable();
            $table->string('last_side', 10)->nullable(); // left|right
            $table->string('reaction', 50)->nullable();
            $table->string('note')->nullable();
            $table->text('extra_note')->nullable();
            $table->json('image_paths')->nullable();
            $table->timestamps();

            $table->index(['nursery_id', 'room_id']);
            $table->index(['nursery_id', 'recorded_at']);
        });

        Schema::create('nursing_child', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('nursing_id');
            $table->unsignedBigInteger('child_id');
            $table->timestamps();

            $table->unique(['nursing_id', 'child_id']);
            $table->index(['child_id', 'nursing_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nursing_child');
        Schema::dropIfExists('nursings');
    }
};

