<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lesson_plans', function (Blueprint $table) {
            $table->unsignedInteger('sort_order')->default(0)->after('learning_framework');
            $table->index(['nursery_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::table('lesson_plans', function (Blueprint $table) {
            $table->dropIndex(['nursery_id', 'sort_order']);
            $table->dropColumn('sort_order');
        });
    }
};

