<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('low_stock_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('low_stock_list_id');
            $table->string('item', 120);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->foreign('low_stock_list_id')->references('id')->on('low_stock_lists')->onDelete('cascade');
            $table->index(['low_stock_list_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('low_stock_items');
    }
};

