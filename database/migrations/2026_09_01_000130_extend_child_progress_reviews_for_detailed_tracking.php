<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('child_progress_reviews', function (Blueprint $table) {
            if (!Schema::hasColumn('child_progress_reviews', 'term')) {
                $table->string('term')->nullable()->after('review_type');
            }
            if (!Schema::hasColumn('child_progress_reviews', 'key_person_id')) {
                $table->foreignId('key_person_id')->nullable()->after('reviewer_id')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('child_progress_reviews', 'assessment_data')) {
                $table->json('assessment_data')->nullable()->after('status');
            }
            if (!Schema::hasColumn('child_progress_reviews', 'review_data')) {
                $table->json('review_data')->nullable()->after('assessment_data');
            }
            if (!Schema::hasColumn('child_progress_reviews', 'photo_path')) {
                $table->string('photo_path')->nullable()->after('review_data');
            }
            if (!Schema::hasColumn('child_progress_reviews', 'provided_to_parent_on')) {
                $table->date('provided_to_parent_on')->nullable()->after('next_review_due');
            }
        });
    }

    public function down(): void
    {
        Schema::table('child_progress_reviews', function (Blueprint $table) {
            if (Schema::hasColumn('child_progress_reviews', 'key_person_id')) {
                $table->dropForeign(['key_person_id']);
            }
            $columns = collect(['term', 'key_person_id', 'assessment_data', 'review_data', 'photo_path', 'provided_to_parent_on'])
                ->filter(fn ($column) => Schema::hasColumn('child_progress_reviews', $column))
                ->all();
            if ($columns) {
                $table->dropColumn($columns);
            }
        });
    }
};
