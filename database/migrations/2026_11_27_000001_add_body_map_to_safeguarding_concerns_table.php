<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Body map marks on a safeguarding concern (client request, 27 Nov 2026).
// Stored as JSON: [{"side":"front|back","x":0-200,"y":0-420,"note":"..."}]
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('safeguarding_concerns') && !Schema::hasColumn('safeguarding_concerns', 'body_map')) {
            Schema::table('safeguarding_concerns', function (Blueprint $table) {
                $table->json('body_map')->nullable()->after('concern_details');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('safeguarding_concerns', 'body_map')) {
            Schema::table('safeguarding_concerns', function (Blueprint $table) {
                $table->dropColumn('body_map');
            });
        }
    }
};
