<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('diapers', function (Blueprint $table) {
            // $table->text('extra_note')->nullable()->after('note');
        });
    }

    public function down(): void
    {
        Schema::table('diapers', function (Blueprint $table) {
            $table->dropColumn('extra_note');
        });
    }
};
