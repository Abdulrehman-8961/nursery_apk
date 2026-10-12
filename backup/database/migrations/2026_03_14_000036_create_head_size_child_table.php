<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('head_size_child', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('head_size_id');
            $table->unsignedBigInteger('child_id');
            $table->timestamps();

            $table->foreign('head_size_id')->references('id')->on('head_sizes')->onDelete('cascade');
            $table->foreign('child_id')->references('id')->on('children')->onDelete('cascade');
            $table->unique(['head_size_id', 'child_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('head_size_child');
    }
};
