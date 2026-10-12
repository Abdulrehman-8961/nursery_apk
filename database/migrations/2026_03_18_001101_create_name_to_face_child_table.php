<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('name_to_face_child', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('name_to_face_id');
            $table->unsignedBigInteger('child_id');
            $table->timestamps();

            $table->unique(['name_to_face_id', 'child_id']);
            $table->foreign('name_to_face_id')->references('id')->on('name_to_faces')->onDelete('cascade');
            $table->foreign('child_id')->references('id')->on('children')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('name_to_face_child');
    }
};

