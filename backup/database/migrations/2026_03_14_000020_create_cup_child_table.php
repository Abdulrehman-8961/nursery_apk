<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cup_child', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('cup_id');
            $table->unsignedBigInteger('child_id');
            $table->timestamps();

            $table->unique(['cup_id', 'child_id']);
            $table->foreign('cup_id')->references('id')->on('cups')->onDelete('cascade');
            $table->foreign('child_id')->references('id')->on('children')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cup_child');
    }
};
