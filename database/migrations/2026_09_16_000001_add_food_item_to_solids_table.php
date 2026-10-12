<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('solids', 'food_item')) {
            Schema::table('solids', function (Blueprint $table) {
                $table->string('food_item')->nullable()->after('solid_type');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('solids', 'food_item')) {
            Schema::table('solids', function (Blueprint $table) {
                $table->dropColumn('food_item');
            });
        }
    }
};
