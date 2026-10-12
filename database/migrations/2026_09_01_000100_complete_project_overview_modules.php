<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('rooms', 'is_visible')) {
            Schema::table('rooms', function (Blueprint $table) {
                $table->boolean('is_visible')->default(true)->after('name');
            });
        }

        if (!Schema::hasTable('child_menu_plans')) {
            Schema::create('child_menu_plans', function (Blueprint $table) {
                $table->id();
                $table->foreignId('nursery_id')->constrained()->cascadeOnDelete();
                $table->foreignId('child_id')->constrained()->cascadeOnDelete();
                $table->string('title');
                $table->date('week_start')->nullable();
                $table->json('meals')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->index(['nursery_id', 'week_start']);
            });
        }

        if (!Schema::hasTable('staff_documents')) {
            Schema::create('staff_documents', function (Blueprint $table) {
                $table->id();
                $table->foreignId('nursery_id')->constrained()->cascadeOnDelete();
                $table->foreignId('staff_id')->constrained('users')->cascadeOnDelete();
                $table->string('category', 50);
                $table->string('title');
                $table->date('document_date')->nullable();
                $table->date('expires_at')->nullable();
                $table->string('file_path');
                $table->string('original_name');
                $table->string('mime_type')->nullable();
                $table->timestamps();
                $table->index(['nursery_id', 'category']);
            });
        }

        if (!Schema::hasTable('child_progress_reviews')) {
            Schema::create('child_progress_reviews', function (Blueprint $table) {
                $table->id();
                $table->foreignId('nursery_id')->constrained()->cascadeOnDelete();
                $table->foreignId('child_id')->constrained()->cascadeOnDelete();
                $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('review_type', 30);
                $table->date('review_date');
                $table->date('next_review_due')->nullable();
                $table->string('status', 30)->default('completed');
                $table->text('summary')->nullable();
                $table->text('strengths')->nullable();
                $table->text('development_needs')->nullable();
                $table->text('parent_comments')->nullable();
                $table->timestamps();
                $table->index(['nursery_id', 'review_type', 'review_date']);
            });
        }

        if (!Schema::hasTable('calendar_events')) {
            Schema::create('calendar_events', function (Blueprint $table) {
                $table->id();
                $table->foreignId('nursery_id')->constrained()->cascadeOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('title');
                $table->date('starts_on');
                $table->date('ends_on')->nullable();
                $table->string('priority', 20)->default('medium');
                $table->string('category', 50)->default('general');
                $table->text('description')->nullable();
                $table->string('link_url', 1000)->nullable();
                $table->unsignedInteger('reminder_days_before')->default(0);
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();
                $table->index(['nursery_id', 'starts_on', 'priority']);
            });
        }

        if (!Schema::hasTable('fire_drills')) {
            Schema::create('fire_drills', function (Blueprint $table) {
                $table->id();
                $table->foreignId('nursery_id')->constrained()->cascadeOnDelete();
                $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->date('drill_date');
                $table->time('drill_time')->nullable();
                $table->unsignedInteger('evacuation_seconds')->nullable();
                $table->unsignedInteger('staff_count')->default(0);
                $table->unsignedInteger('child_count')->default(0);
                $table->string('assembly_point')->nullable();
                $table->text('details')->nullable();
                $table->string('outcome', 30)->default('completed');
                $table->date('next_due_on')->nullable();
                $table->timestamps();
                $table->index(['nursery_id', 'drill_date']);
            });
        }

        if (!Schema::hasTable('fire_plans')) {
            Schema::create('fire_plans', function (Blueprint $table) {
                $table->id();
                $table->foreignId('nursery_id')->unique()->constrained()->cascadeOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('title')->default('Fire and Emergency Evacuation Plan');
                $table->string('assembly_point')->nullable();
                $table->string('emergency_contact')->nullable();
                $table->longText('instructions')->nullable();
                $table->longText('staff_responsibilities')->nullable();
                $table->longText('risk_notes')->nullable();
                $table->string('map_path')->nullable();
                $table->timestamps();
            });
        }

        if (!Schema::hasTable('outings')) {
            Schema::create('outings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('nursery_id')->constrained()->cascadeOnDelete();
                $table->foreignId('staff_in_charge_id')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('risk_assessment_item_id')->nullable()->constrained('risk_assessment_items')->nullOnDelete();
                $table->string('title');
                $table->date('outing_date');
                $table->time('departure_time')->nullable();
                $table->time('return_time')->nullable();
                $table->string('location')->nullable();
                $table->string('phone')->nullable();
                $table->string('emergency_contact')->nullable();
                $table->string('status', 30)->default('planned');
                $table->text('notes')->nullable();
                $table->json('card_details')->nullable();
                $table->json('checklist')->nullable();
                $table->timestamps();
                $table->index(['nursery_id', 'outing_date']);
            });
        }

        if (!Schema::hasTable('child_outing')) {
            Schema::create('child_outing', function (Blueprint $table) {
                $table->foreignId('outing_id')->constrained()->cascadeOnDelete();
                $table->foreignId('child_id')->constrained()->cascadeOnDelete();
                $table->primary(['outing_id', 'child_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('child_outing');
        Schema::dropIfExists('outings');
        Schema::dropIfExists('fire_plans');
        Schema::dropIfExists('fire_drills');
        Schema::dropIfExists('calendar_events');
        Schema::dropIfExists('child_progress_reviews');
        Schema::dropIfExists('staff_documents');
        Schema::dropIfExists('child_menu_plans');

        if (Schema::hasColumn('rooms', 'is_visible')) {
            Schema::table('rooms', function (Blueprint $table) {
                $table->dropColumn('is_visible');
            });
        }
    }
};
