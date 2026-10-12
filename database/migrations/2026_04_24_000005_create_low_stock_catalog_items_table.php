<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('low_stock_catalog_items')) {
            return;
        }

        Schema::create('low_stock_catalog_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('nursery_id');
            $table->string('name', 120);
            $table->timestamps();

            $table->foreign('nursery_id')->references('id')->on('nurseries')->onDelete('cascade');
            $table->unique(['nursery_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('low_stock_catalog_items');
    }
};
