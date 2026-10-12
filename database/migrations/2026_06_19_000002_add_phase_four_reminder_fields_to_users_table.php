<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'dbs_expiry_date')) {
                $table->date('dbs_expiry_date')->nullable()->after('profile_image_path');
            }

            if (!Schema::hasColumn('users', 'training_certificate_expiry_date')) {
                $table->date('training_certificate_expiry_date')->nullable()->after('dbs_expiry_date');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'training_certificate_expiry_date')) {
                $table->dropColumn('training_certificate_expiry_date');
            }

            if (Schema::hasColumn('users', 'dbs_expiry_date')) {
                $table->dropColumn('dbs_expiry_date');
            }
        });
    }
};
