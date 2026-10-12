<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('staff_attendance_sessions', function (Blueprint $table) {
            if (!Schema::hasColumn('staff_attendance_sessions', 'sequence')) {
                $table->unsignedInteger('sequence')->default(1)->after('period');
            }
        });

        Schema::table('staff_attendance_sessions', function (Blueprint $table) {
            if (!$this->indexExists('staff_attendance_sessions', 'staff_attendance_staff_user_fk_idx')) {
                $table->index('staff_user_id', 'staff_attendance_staff_user_fk_idx');
            }
        });

        Schema::table('staff_attendance_sessions', function (Blueprint $table) {
            $table->dropUnique('staff_attendance_unique_staff_day_period');
            $table->unique(
                ['staff_user_id', 'session_date', 'period', 'sequence'],
                'staff_attendance_unique_staff_day_period_seq'
            );
        });
    }

    public function down(): void
    {
        Schema::table('staff_attendance_sessions', function (Blueprint $table) {
            $table->dropUnique('staff_attendance_unique_staff_day_period_seq');
            $table->unique(
                ['staff_user_id', 'session_date', 'period'],
                'staff_attendance_unique_staff_day_period'
            );
        });

        Schema::table('staff_attendance_sessions', function (Blueprint $table) {
            if ($this->indexExists('staff_attendance_sessions', 'staff_attendance_staff_user_fk_idx')) {
                $table->dropIndex('staff_attendance_staff_user_fk_idx');
            }
        });

        Schema::table('staff_attendance_sessions', function (Blueprint $table) {
            if (Schema::hasColumn('staff_attendance_sessions', 'sequence')) {
                $table->dropColumn('sequence');
            }
        });
    }

    private function indexExists(string $table, string $index): bool
    {
        $connection = Schema::getConnection();

        if ($connection->getDriverName() === 'sqlite') {
            return collect(DB::select("PRAGMA index_list({$table})"))
                ->contains(fn ($row) => ($row->name ?? null) === $index);
        }

        return DB::table('information_schema.statistics')
            ->where('table_schema', $connection->getDatabaseName())
            ->where('table_name', $table)
            ->where('index_name', $index)
            ->exists();
    }
};
