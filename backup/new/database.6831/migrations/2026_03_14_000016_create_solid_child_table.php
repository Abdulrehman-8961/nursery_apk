<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solid_child', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('solid_id');
            $table->unsignedBigInteger('child_id');
            $table->timestamps();

            $table->unique(['solid_id', 'child_id']);
            $table->foreign('solid_id')->references('id')->on('solids')->onDelete('cascade');
            $table->foreign('child_id')->references('id')->on('children')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solid_child');
    }
};
