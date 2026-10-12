<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('health_child', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('health_id');
            $table->unsignedBigInteger('child_id');
            $table->timestamps();

            $table->unique(['health_id', 'child_id']);
            $table->foreign('health_id')->references('id')->on('healths')->onDelete('cascade');
            $table->foreign('child_id')->references('id')->on('children')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('health_child');
    }
};
