<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('low_stock_catalog_items', 'category')) {
            Schema::table('low_stock_catalog_items', function (Blueprint $table) {
                $table->string('category')->nullable()->after('name');
                $table->string('supplier')->nullable()->after('category');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('low_stock_catalog_items', 'category')) {
            Schema::table('low_stock_catalog_items', function (Blueprint $table) {
                $table->dropColumn(['category', 'supplier']);
            });
        }
    }
};
