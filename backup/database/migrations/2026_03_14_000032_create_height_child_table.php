<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('height_child', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('height_id');
            $table->unsignedBigInteger('child_id');
            $table->timestamps();

            $table->foreign('height_id')->references('id')->on('heights')->onDelete('cascade');
            $table->foreign('child_id')->references('id')->on('children')->onDelete('cascade');
            $table->unique(['height_id', 'child_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('height_child');
    }
};
