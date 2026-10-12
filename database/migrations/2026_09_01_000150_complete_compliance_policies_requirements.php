<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('compliance_policies', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nursery_id')->constrained()->cascadeOnDelete();
            $table->string('category', 100);
            $table->string('title', 180);
            $table->string('slug', 190);
            $table->json('content');
            $table->string('version', 20)->default('1.0');
            $table->date('effective_date')->nullable();
            $table->date('last_reviewed_at')->nullable();
            $table->date('next_review_at')->nullable();
            $table->string('status', 30)->default('current');
            $table->boolean('is_applicable')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['nursery_id', 'slug'], 'compliance_policy_nursery_slug_unique');
            $table->index(['nursery_id', 'category', 'status'], 'compliance_policy_category_status_index');
            $table->index(['nursery_id', 'next_review_at'], 'compliance_policy_review_index');
        });

        Schema::create('compliance_policy_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('compliance_policy_id')->constrained('compliance_policies')->cascadeOnDelete();
            $table->string('version', 20);
            $table->json('content');
            $table->date('effective_date')->nullable();
            $table->date('reviewed_at')->nullable();
            $table->text('change_summary')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['compliance_policy_id', 'created_at'], 'compliance_policy_version_history_index');
        });

        Schema::create('compliance_risk_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nursery_id')->constrained()->cascadeOnDelete();
            $table->string('frequency', 30);
            $table->string('template_key', 100);
            $table->string('title', 180);
            $table->string('context', 255)->nullable();
            $table->date('assessed_on');
            $table->string('status', 30)->default('draft');
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('completed_at')->nullable();
            $table->timestamps();

            $table->index(['nursery_id', 'frequency', 'assessed_on'], 'compliance_risk_frequency_date_index');
            $table->index(['nursery_id', 'status'], 'compliance_risk_status_index');
        });

        Schema::create('compliance_risk_assessment_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('compliance_risk_assessment_id');
            $table->string('category', 100);
            $table->string('checklist_item', 255);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('checked')->default(false);
            $table->text('action_taken')->nullable();
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['compliance_risk_assessment_id', 'sort_order'], 'compliance_risk_item_order_unique');
            $table->foreign('compliance_risk_assessment_id', 'compliance_risk_item_assessment_fk')
                ->references('id')->on('compliance_risk_assessments')->cascadeOnDelete();
        });

        Schema::table('incident_reports', function (Blueprint $table) {
            $table->string('record_type', 30)->default('incident')->after('recorded_at');
            $table->string('place_occurred', 255)->nullable()->after('notes');
            $table->text('how_occurred')->nullable()->after('place_occurred');
            $table->text('injury_description')->nullable()->after('how_occurred');
            $table->text('form_actions_taken')->nullable()->after('injury_description');
            $table->string('witness_signature', 255)->nullable()->after('form_actions_taken');
            $table->dateTime('parents_notified_at')->nullable()->after('witness_signature');
            $table->string('parent_signature', 255)->nullable()->after('parents_notified_at');
            $table->string('practitioner_signature', 255)->nullable()->after('parent_signature');
            $table->text('body_front_notes')->nullable()->after('practitioner_signature');
            $table->text('body_back_notes')->nullable()->after('body_front_notes');
            $table->string('form_status', 30)->nullable()->after('body_back_notes');
        });
    }

    public function down(): void
    {
        Schema::table('incident_reports', function (Blueprint $table) {
            $table->dropColumn([
                'record_type', 'place_occurred', 'how_occurred', 'injury_description',
                'form_actions_taken', 'witness_signature', 'parents_notified_at',
                'parent_signature', 'practitioner_signature', 'body_front_notes',
                'body_back_notes', 'form_status',
            ]);
        });

        Schema::dropIfExists('compliance_risk_assessment_items');
        Schema::dropIfExists('compliance_risk_assessments');
        Schema::dropIfExists('compliance_policy_versions');
        Schema::dropIfExists('compliance_policies');
    }
};
