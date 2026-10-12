<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('mood_child', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('mood_id');
            $table->unsignedBigInteger('child_id');
            $table->timestamps();

            $table->unique(['mood_id', 'child_id']);
            $table->foreign('mood_id')->references('id')->on('moods')->onDelete('cascade');
            $table->foreign('child_id')->references('id')->on('children')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('mood_child');
    }
};
