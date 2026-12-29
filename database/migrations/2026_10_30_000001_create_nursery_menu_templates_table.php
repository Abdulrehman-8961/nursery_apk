<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Reusable, customisable menu charts kept in the Weekly Menu "Menu templates" folder.
        Schema::create('nursery_menu_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nursery_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->json('layout');
            $table->json('meals')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        // A week made from a custom template keeps its own days and meal columns.
        Schema::table('nursery_menus', function (Blueprint $table) {
            $table->json('layout')->nullable()->after('notes');
            $table->json('meals')->nullable()->after('layout');
        });
    }

    public function down(): void
    {
        Schema::table('nursery_menus', function (Blueprint $table) {
            $table->dropColumn(['layout', 'meals']);
        });
        Schema::dropIfExists('nursery_menu_templates');
    }
};
