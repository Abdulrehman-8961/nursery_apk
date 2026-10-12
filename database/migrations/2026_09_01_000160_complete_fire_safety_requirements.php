<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fire_drills', function (Blueprint $table) {
            $table->boolean('all_children_accounted_for')->nullable()->after('assembly_point');
            $table->boolean('alarm_warning_given')->nullable()->after('all_children_accounted_for');
            $table->boolean('exit_route_clear')->nullable()->after('alarm_warning_given');
            $table->boolean('assembly_point_reached')->nullable()->after('exit_route_clear');
            $table->boolean('had_problems')->nullable()->after('assembly_point_reached');
            $table->text('action_needed')->nullable()->after('had_problems');
            $table->string('completed_by_name')->nullable()->after('action_needed');
            $table->text('comments')->nullable()->after('completed_by_name');
            $table->string('action_status', 30)->default('not_required')->after('next_due_on');
            $table->date('action_due_on')->nullable()->after('action_status');
            $table->timestamp('action_completed_at')->nullable()->after('action_due_on');
            $table->foreignId('action_completed_by')->nullable()->after('action_completed_at');
            $table->foreign('action_completed_by', 'fire_drill_action_completed_by_fk')
                ->references('id')->on('users')->nullOnDelete();
            $table->index(['nursery_id', 'action_status', 'action_due_on'], 'fire_drill_action_lookup_idx');
        });

        DB::table('fire_drills')->where('outcome', 'completed')->update(['outcome' => 'satisfactory']);
        DB::table('fire_drills')->where('outcome', 'action_required')->update(['action_status' => 'open']);

        Schema::create('fire_evacuation_map_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nursery_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('version');
            $table->boolean('is_current')->default(true);
            $table->string('map_path')->nullable();
            $table->string('original_filename')->nullable();
            $table->string('mime_type', 100)->nullable();
            $table->json('details')->nullable();
            $table->timestamp('uploaded_at');
            $table->date('review_date')->nullable();
            $table->date('next_review_date')->nullable();
            $table->text('review_notes')->nullable();
            $table->timestamps();
            $table->unique(['nursery_id', 'version'], 'fire_map_nursery_version_unique');
            $table->index(['nursery_id', 'is_current'], 'fire_map_current_lookup_idx');
            $table->index(['nursery_id', 'next_review_date'], 'fire_map_review_lookup_idx');
        });

        Schema::create('fire_risk_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nursery_id')->constrained()->cascadeOnDelete();
            $table->foreignId('completed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title')->default('Fire Plan Risk Assessment');
            $table->date('assessment_date');
            $table->date('next_review_date')->nullable();
            $table->string('status', 20)->default('draft');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->index(['nursery_id', 'assessment_date'], 'fire_risk_nursery_date_idx');
            $table->index(['nursery_id', 'next_review_date'], 'fire_risk_review_lookup_idx');
        });

        Schema::create('fire_risk_assessment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fire_risk_assessment_id');
            $table->unsignedInteger('position');
            $table->string('hazard');
            $table->text('risk');
            $table->text('control_measure');
            $table->date('review_date')->nullable();
            $table->timestamps();
            $table->foreign('fire_risk_assessment_id', 'fire_risk_item_assessment_fk')
                ->references('id')->on('fire_risk_assessments')->cascadeOnDelete();
            $table->unique(['fire_risk_assessment_id', 'position'], 'fire_risk_item_position_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fire_risk_assessment_items');
        Schema::dropIfExists('fire_risk_assessments');
        Schema::dropIfExists('fire_evacuation_map_versions');

        Schema::table('fire_drills', function (Blueprint $table) {
            $table->dropForeign('fire_drill_action_completed_by_fk');
            $table->dropIndex('fire_drill_action_lookup_idx');
            $table->dropColumn([
                'all_children_accounted_for', 'alarm_warning_given', 'exit_route_clear',
                'assembly_point_reached', 'had_problems', 'action_needed', 'completed_by_name',
                'comments', 'action_status', 'action_due_on', 'action_completed_at',
                'action_completed_by',
            ]);
        });
    }
};
