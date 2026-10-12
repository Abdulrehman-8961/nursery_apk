<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('nursery_menus', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nursery_id')->constrained()->cascadeOnDelete();
            $table->string('title')->default('Weekly Menu');
            $table->date('week_start');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['nursery_id', 'week_start']);
        });

        Schema::create('nursery_menu_days', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nursery_menu_id')->constrained('nursery_menus')->cascadeOnDelete();
            $table->string('day', 20);
            $table->text('breakfast')->nullable();
            $table->text('morning_snack')->nullable();
            $table->text('lunch')->nullable();
            $table->text('afternoon_snack')->nullable();
            $table->text('tea')->nullable();
            $table->timestamps();

            $table->unique(['nursery_menu_id', 'day']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('nursery_menu_days');
        Schema::dropIfExists('nursery_menus');
    }
};
