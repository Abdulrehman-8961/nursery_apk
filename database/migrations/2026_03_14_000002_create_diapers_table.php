<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('diapers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nursery_id')->constrained()->cascadeOnDelete();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->dateTime('changed_at')->nullable();
            $table->string('type', 20)->nullable();
            $table->boolean('open_air_accident')->default(false);
            $table->boolean('diaper_cream')->default(false);
            $table->boolean('diaper_leak')->default(false);
            $table->string('quantity', 50)->nullable();
            $table->string('stool_consistency', 50)->nullable();
            $table->string('stool_color', 50)->nullable();
            $table->text('note')->nullable();
            $table->text('extra_note')->nullable();
            $table->json('image_paths')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('diapers');
    }
};
