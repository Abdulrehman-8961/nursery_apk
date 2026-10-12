<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('children', function (Blueprint $table) {
            if (!Schema::hasColumn('children', 'parent_form_token')) {
                $table->string('parent_form_token', 80)->nullable()->unique()->after('allow_parent_edit');
            }

            if (!Schema::hasColumn('children', 'parent_form_submitted_at')) {
                $table->timestamp('parent_form_submitted_at')->nullable()->after('parent_form_token');
            }
        });
    }

    public function down(): void
    {
        Schema::table('children', function (Blueprint $table) {
            if (Schema::hasColumn('children', 'parent_form_token')) {
                $table->dropUnique(['parent_form_token']);
                $table->dropColumn('parent_form_token');
            }

            if (Schema::hasColumn('children', 'parent_form_submitted_at')) {
                $table->dropColumn('parent_form_submitted_at');
            }
        });
    }
};
