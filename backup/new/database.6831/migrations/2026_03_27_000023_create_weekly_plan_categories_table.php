<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('weekly_plan_categories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('nursery_id');
            $table->string('title', 160);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['nursery_id', 'title'], 'wpc_nursery_title_uniq');
            $table->index(['nursery_id', 'sort_order'], 'wpc_nursery_sort_idx');
            $table->foreign('nursery_id', 'wpc_nursery_fk')->references('id')->on('nurseries')->onDelete('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('weekly_plan_categories');
    }
};

