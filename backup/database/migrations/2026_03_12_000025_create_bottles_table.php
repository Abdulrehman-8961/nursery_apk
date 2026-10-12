<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bottles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nursery_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->dateTime('served_at')->nullable();
            $table->unsignedInteger('duration_minutes')->default(0);
            $table->string('type', 50)->nullable();
            $table->decimal('quantity', 8, 2)->nullable();
            $table->string('unit', 10)->nullable();
            $table->string('reaction', 20)->nullable();
            $table->text('note')->nullable();
            $table->json('image_paths')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bottles');
    }
};
