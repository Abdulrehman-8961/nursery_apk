<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('weight_child', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('weight_id');
            $table->unsignedBigInteger('child_id');
            $table->timestamps();

            $table->foreign('weight_id')->references('id')->on('weights')->onDelete('cascade');
            $table->foreign('child_id')->references('id')->on('children')->onDelete('cascade');
            $table->unique(['weight_id', 'child_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('weight_child');
    }
};
