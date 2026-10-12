<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('potty_child', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('potty_id');
            $table->unsignedBigInteger('child_id');
            $table->timestamps();

            $table->unique(['potty_id', 'child_id']);
            $table->foreign('potty_id')->references('id')->on('potties')->onDelete('cascade');
            $table->foreign('child_id')->references('id')->on('children')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('potty_child');
    }
};
