<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pumpings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('nursery_id');
            $table->unsignedBigInteger('room_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->dateTime('recorded_at')->nullable();
            $table->unsignedInteger('duration_minutes')->nullable();
            $table->string('bottle_label')->nullable();
            $table->decimal('volume', 6, 2)->nullable();
            $table->string('unit', 10)->nullable(); // oz, ml, ...
            $table->string('side', 10)->nullable(); // left|both|right
            $table->string('note')->nullable();
            $table->text('extra_note')->nullable();
            $table->json('image_paths')->nullable();
            $table->timestamps();

            $table->index(['nursery_id', 'room_id']);
            $table->index(['nursery_id', 'recorded_at']);
        });

        Schema::create('pumping_child', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('pumping_id');
            $table->unsignedBigInteger('child_id');
            $table->timestamps();

            $table->unique(['pumping_id', 'child_id']);
            $table->index(['child_id', 'pumping_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pumping_child');
        Schema::dropIfExists('pumpings');
    }
};

