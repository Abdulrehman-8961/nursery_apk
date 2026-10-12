<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('behaviors', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('nursery_id');
            $table->unsignedBigInteger('room_id')->nullable();
            $table->unsignedBigInteger('user_id');
            $table->dateTime('recorded_at')->nullable();
            $table->boolean('all_day')->default(false);
            $table->string('behavior_type', 50)->nullable();
            $table->text('note')->nullable();
            $table->text('extra_note')->nullable();
            $table->boolean('staff_only')->default(false);
            $table->text('private_notes')->nullable();
            $table->json('image_paths')->nullable();
            $table->timestamps();

            $table->foreign('nursery_id')->references('id')->on('nurseries')->onDelete('cascade');
            $table->foreign('room_id')->references('id')->on('rooms')->nullOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
        });
    }

    public function down()
    {
        Schema::dropIfExists('behaviors');
    }
};

