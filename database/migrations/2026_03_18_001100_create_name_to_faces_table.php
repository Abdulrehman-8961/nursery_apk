<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('name_to_faces', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('nursery_id');
            $table->unsignedBigInteger('room_id')->nullable();
            $table->unsignedBigInteger('user_id');
            $table->dateTime('recorded_at')->nullable();
            $table->boolean('target_room')->default(true);
            $table->boolean('target_playground')->default(false);
            $table->string('selected_scope', 20)->default('all');
            $table->unsignedInteger('selected_count')->default(0);
            $table->text('note')->nullable();
            $table->timestamps();

            $table->foreign('nursery_id')->references('id')->on('nurseries')->onDelete('cascade');
            $table->foreign('room_id')->references('id')->on('rooms')->nullOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('name_to_faces');
    }
};

