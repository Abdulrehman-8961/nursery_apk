<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doctor_visit_child', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('doctor_visit_id');
            $table->unsignedBigInteger('child_id');
            $table->timestamps();

            $table->foreign('doctor_visit_id')->references('id')->on('doctor_visits')->onDelete('cascade');
            $table->foreign('child_id')->references('id')->on('children')->onDelete('cascade');
            $table->unique(['doctor_visit_id', 'child_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('doctor_visit_child');
    }
};
