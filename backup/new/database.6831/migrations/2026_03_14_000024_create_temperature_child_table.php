<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('temperature_child', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('temperature_id');
            $table->unsignedBigInteger('child_id');
            $table->timestamps();

            $table->unique(['temperature_id', 'child_id']);
            $table->foreign('temperature_id')->references('id')->on('temperatures')->onDelete('cascade');
            $table->foreign('child_id')->references('id')->on('children')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('temperature_child');
    }
};
