<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('need_child', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('need_id');
            $table->unsignedBigInteger('child_id');
            $table->timestamps();

            $table->unique(['need_id', 'child_id']);
            $table->foreign('need_id')->references('id')->on('needs')->onDelete('cascade');
            $table->foreign('child_id')->references('id')->on('children')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('need_child');
    }
};

