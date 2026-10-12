<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('risk_assessment_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('nursery_id');
            $table->string('title', 160);
            $table->string('area', 30)->default('indoor'); // indoor|outdoor|other
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->foreign('nursery_id')->references('id')->on('nurseries')->onDelete('cascade');
            $table->index(['nursery_id', 'area', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('risk_assessment_items');
    }
};

