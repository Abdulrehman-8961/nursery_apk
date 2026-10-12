<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('low_stock_lists', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('nursery_id');
            $table->unsignedBigInteger('user_id');
            $table->text('message')->nullable();
            $table->string('status')->default('draft'); // draft|sent
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->foreign('nursery_id')->references('id')->on('nurseries')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->index(['nursery_id', 'user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('low_stock_lists');
    }
};

