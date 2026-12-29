<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * New child registration link: parents register a new child themselves. The child waits as
 * "pending" (hidden from registers, ratios and invoices) until staff approve it and pick a room,
 * so a pending child has no room yet.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('children', function (Blueprint $table) {
            $table->string('registration_status', 20)->nullable()->after('nursery_id')->index();
            $table->timestamp('registered_at')->nullable()->after('registration_status');
            $table->unsignedBigInteger('room_id')->nullable()->change();
        });

        Schema::table('nurseries', function (Blueprint $table) {
            $table->string('registration_token', 64)->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('nurseries', function (Blueprint $table) {
            $table->dropUnique(['registration_token']);
            $table->dropColumn('registration_token');
        });

        Schema::table('children', function (Blueprint $table) {
            $table->dropIndex(['registration_status']);
            $table->dropColumn(['registration_status', 'registered_at']);
        });
    }
};
