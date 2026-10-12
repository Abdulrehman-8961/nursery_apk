<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nursery_id')->constrained()->cascadeOnDelete();
            $table->string('payment_intent_id')->unique();
            $table->string('charge_id')->nullable();
            $table->unsignedInteger('amount')->nullable();
            $table->string('currency', 10)->nullable();
            $table->string('card_brand', 40)->nullable();
            $table->string('card_last4', 8)->nullable();
            $table->string('status', 30)->default('succeeded');
            $table->string('description')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists('payments');
    }
};
