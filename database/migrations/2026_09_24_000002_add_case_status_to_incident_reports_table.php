<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('incident_reports', function (Blueprint $table) {
            if (!Schema::hasColumn('incident_reports', 'status')) {
                $table->string('status', 20)->default('open')->after('image_paths');
            }

            if (!Schema::hasColumn('incident_reports', 'closed_at')) {
                $table->dateTime('closed_at')->nullable()->after('status');
            }

            if (!Schema::hasColumn('incident_reports', 'closed_by')) {
                $table->foreignId('closed_by')->nullable()->after('closed_at')->constrained('users')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('incident_reports', function (Blueprint $table) {
            if (Schema::hasColumn('incident_reports', 'closed_by')) {
                $table->dropForeign(['closed_by']);
                $table->dropColumn('closed_by');
            }

            if (Schema::hasColumn('incident_reports', 'closed_at')) {
                $table->dropColumn('closed_at');
            }

            if (Schema::hasColumn('incident_reports', 'status')) {
                $table->dropColumn('status');
            }
        });
    }
};
