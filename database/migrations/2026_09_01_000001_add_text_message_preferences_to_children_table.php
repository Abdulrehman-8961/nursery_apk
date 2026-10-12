<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('children', function (Blueprint $table) {
            if (!Schema::hasColumn('children', 'parent_receives_text_messages')) {
                $table->boolean('parent_receives_text_messages')
                    ->default(true)
                    ->after('parent_phone');
            }

            if (!Schema::hasColumn('children', 'emergency_contact_receives_text_messages')) {
                $table->boolean('emergency_contact_receives_text_messages')
                    ->default(true)
                    ->after('emergency_contact_phone');
            }
        });
    }

    public function down(): void
    {
        Schema::table('children', function (Blueprint $table) {
            $columns = [];

            if (Schema::hasColumn('children', 'parent_receives_text_messages')) {
                $columns[] = 'parent_receives_text_messages';
            }

            if (Schema::hasColumn('children', 'emergency_contact_receives_text_messages')) {
                $columns[] = 'emergency_contact_receives_text_messages';
            }

            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });
    }
};
