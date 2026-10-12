<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('weekly_plan_cells', function (Blueprint $table) {
            if (!Schema::hasColumn('weekly_plan_cells', 'learning_areas')) {
                $table->json('learning_areas')->nullable()->after('content');
            }

            if (!Schema::hasColumn('weekly_plan_cells', 'activity')) {
                $table->string('activity')->nullable()->after('learning_areas');
            }

            if (!Schema::hasColumn('weekly_plan_cells', 'custom_activity')) {
                $table->string('custom_activity')->nullable()->after('activity');
            }
        });

        Schema::table('lesson_plans', function (Blueprint $table) {
            if (!Schema::hasColumn('lesson_plans', 'learning_areas')) {
                $table->json('learning_areas')->nullable()->after('learning_framework');
            }

            if (!Schema::hasColumn('lesson_plans', 'uploaded_files')) {
                $table->json('uploaded_files')->nullable()->after('learning_areas');
            }
        });
    }

    public function down(): void
    {
        Schema::table('weekly_plan_cells', function (Blueprint $table) {
            foreach (['custom_activity', 'activity', 'learning_areas'] as $column) {
                if (Schema::hasColumn('weekly_plan_cells', $column)) {
                    $table->dropColumn($column);
                }
            }
        });

        Schema::table('lesson_plans', function (Blueprint $table) {
            foreach (['uploaded_files', 'learning_areas'] as $column) {
                if (Schema::hasColumn('lesson_plans', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
