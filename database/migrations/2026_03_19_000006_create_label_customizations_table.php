<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('label_customizations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('nursery_id');
            $table->unsignedBigInteger('room_id')->nullable();
            $table->string('action_key', 50);
            $table->string('title')->nullable();
            $table->json('labels')->nullable();
            $table->timestamps();

            $table->unique(['nursery_id', 'room_id', 'action_key'], 'label_customizations_unique');
            $table->index(['nursery_id', 'room_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('label_customizations');
    }
};

