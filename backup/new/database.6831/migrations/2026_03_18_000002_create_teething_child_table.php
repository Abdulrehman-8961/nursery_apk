<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('teething_child', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('teething_id');
            $table->unsignedBigInteger('child_id');
            $table->timestamps();

            $table->unique(['teething_id', 'child_id']);
            $table->foreign('teething_id')->references('id')->on('teethings')->onDelete('cascade');
            $table->foreign('child_id')->references('id')->on('children')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('teething_child');
    }
};
