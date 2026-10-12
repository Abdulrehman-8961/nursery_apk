<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('behavior_child', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('behavior_id');
            $table->unsignedBigInteger('child_id');
            $table->timestamps();

            $table->unique(['behavior_id', 'child_id']);
            $table->foreign('behavior_id')->references('id')->on('behaviors')->onDelete('cascade');
            $table->foreign('child_id')->references('id')->on('children')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('behavior_child');
    }
};

