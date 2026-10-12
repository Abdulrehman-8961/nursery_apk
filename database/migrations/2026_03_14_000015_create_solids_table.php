<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solids', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('nursery_id');
            $table->unsignedBigInteger('room_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->dateTime('start_time')->nullable();
            $table->dateTime('end_time')->nullable();
            $table->unsignedInteger('duration_minutes')->default(0);
            $table->string('solid_type')->nullable();
            $table->string('quantity_amount')->nullable();
            $table->string('quantity_unit')->nullable();
            $table->string('menu_type')->nullable();
            $table->string('reaction')->nullable();
            $table->string('note')->nullable();
            $table->text('extra_note')->nullable();
            $table->json('image_paths')->nullable();
            $table->timestamps();

            $table->foreign('nursery_id')->references('id')->on('nurseries')->onDelete('cascade');
            $table->foreign('room_id')->references('id')->on('rooms')->nullOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solids');
    }
};
