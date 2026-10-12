<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('children', function (Blueprint $table) {
            if (!Schema::hasColumn('children', 'about_child_details')) {
                $table->json('about_child_details')->nullable();
            }

            if (!Schema::hasColumn('children', 'parent_guardian_details')) {
                $table->json('parent_guardian_details')->nullable();
            }

            if (!Schema::hasColumn('children', 'getting_to_know')) {
                $table->json('getting_to_know')->nullable();
            }

            if (!Schema::hasColumn('children', 'immunisation_record_path')) {
                $table->string('immunisation_record_path')->nullable();
            }

            if (!Schema::hasColumn('children', 'immunisation_dates')) {
                $table->json('immunisation_dates')->nullable();
            }

            if (!Schema::hasColumn('children', 'allergies')) {
                $table->json('allergies')->nullable();
            }

            if (!Schema::hasColumn('children', 'medical_conditions')) {
                $table->json('medical_conditions')->nullable();
            }

            if (!Schema::hasColumn('children', 'dietary_requirements')) {
                $table->json('dietary_requirements')->nullable();
            }

            if (!Schema::hasColumn('children', 'medications')) {
                $table->json('medications')->nullable();
            }

            if (!Schema::hasColumn('children', 'healthcare_professionals')) {
                $table->json('healthcare_professionals')->nullable();
            }

            if (!Schema::hasColumn('children', 'medical_alerts')) {
                $table->json('medical_alerts')->nullable();
            }
        });
    }

    public function down(): void
    {
        $columns = [
            'about_child_details',
            'parent_guardian_details',
            'getting_to_know',
            'immunisation_record_path',
            'immunisation_dates',
            'allergies',
            'medical_conditions',
            'dietary_requirements',
            'medications',
            'healthcare_professionals',
            'medical_alerts',
        ];

        Schema::table('children', function (Blueprint $table) use ($columns) {
            foreach ($columns as $column) {
                if (Schema::hasColumn('children', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
