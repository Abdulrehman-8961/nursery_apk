<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Section 8: enquiries and waiting list. One row per family enquiry, from the nursery's public
 * enquiry form or entered by staff, moving through: new, contacted, visit booked, waiting list,
 * offered, enrolled (a child is created) or lost.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enquiries', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->foreignId('nursery_id')->constrained()->cascadeOnDelete();
            $table->string('child_name', 120);
            $table->date('child_date_of_birth')->nullable();
            $table->string('parent_name', 120);
            $table->string('parent_email', 191)->nullable();
            $table->string('parent_phone', 40)->nullable();
            $table->date('preferred_start_date')->nullable();
            $table->foreignId('room_id')->nullable()->constrained('rooms')->nullOnDelete();
            $table->string('session_type', 12)->default('full_day');
            $table->json('days')->nullable();
            $table->string('funding', 120)->nullable();
            $table->string('source', 20)->default('staff');
            $table->text('message')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 16)->default('new');
            $table->timestamp('visit_at')->nullable();
            $table->string('lost_reason', 160)->nullable();
            $table->foreignId('child_id')->nullable()->constrained('children')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['nursery_id', 'status']);
        });

        Schema::table('nurseries', function (Blueprint $table) {
            $table->string('enquiry_form_token', 48)->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('nurseries', function (Blueprint $table) {
            $table->dropUnique(['enquiry_form_token']);
            $table->dropColumn('enquiry_form_token');
        });
        Schema::dropIfExists('enquiries');
    }
};
