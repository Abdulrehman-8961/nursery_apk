<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('low_stock_items', function (Blueprint $table) {
            $table->unsignedInteger('quantity')->nullable()->after('item');
        });
    }

    public function down(): void
    {
        Schema::table('low_stock_items', function (Blueprint $table) {
            $table->dropColumn('quantity');
        });
    }
};

