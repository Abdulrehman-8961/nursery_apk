<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('baths', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('nursery_id');
            $table->unsignedBigInteger('room_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->dateTime('recorded_at')->nullable();
            $table->unsignedInteger('duration_minutes')->nullable();
            $table->json('bath_items')->nullable(); // hair_wash, cut_nails, ear_cleaning, tooth_brushing
            $table->string('reaction', 50)->nullable();
            $table->string('note')->nullable();
            $table->text('extra_note')->nullable();
            $table->json('image_paths')->nullable();
            $table->timestamps();

            $table->index(['nursery_id', 'room_id']);
            $table->index(['nursery_id', 'recorded_at']);
        });

        Schema::create('bath_child', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('bath_id');
            $table->unsignedBigInteger('child_id');
            $table->timestamps();

            $table->unique(['bath_id', 'child_id']);
            $table->index(['child_id', 'bath_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bath_child');
        Schema::dropIfExists('baths');
    }
};

