<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('staff_contracts')) {
            Schema::create('staff_contracts', function (Blueprint $table) {
                $table->id();
                $table->foreignId('nursery_id')->constrained()->cascadeOnDelete();
                $table->foreignId('staff_id')->unique()->constrained('users')->cascadeOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('status', 30)->default('draft');
                $table->text('employee_address')->nullable();
                $table->string('mobile_number', 50)->nullable();
                $table->string('emergency_contact_name')->nullable();
                $table->string('emergency_contact_number', 50)->nullable();
                $table->text('national_insurance_number')->nullable();
                $table->string('dbs_number', 100)->nullable();
                $table->date('employment_start_date')->nullable();
                $table->string('job_title')->nullable();
                $table->json('working_hours')->nullable();
                $table->decimal('total_hours_per_week', 8, 2)->nullable();
                $table->decimal('payment_per_hour', 10, 2)->nullable();
                $table->decimal('weekly_total', 10, 2)->nullable();
                $table->decimal('monthly_wage', 10, 2)->nullable();
                $table->string('bank_account_holder')->nullable();
                $table->text('bank_address')->nullable();
                $table->text('bank_account_number')->nullable();
                $table->text('bank_sort_code')->nullable();
                $table->boolean('payment_consent')->default(false);
                $table->boolean('holiday_terms_accepted')->default(false);
                $table->boolean('key_worker_terms_accepted')->default(false);
                $table->boolean('own_child_clause_applies')->default(false);
                $table->text('custom_terms')->nullable();
                $table->string('employee_signature')->nullable();
                $table->date('employee_signed_on')->nullable();
                $table->string('employer_name')->nullable();
                $table->string('employer_signature')->nullable();
                $table->date('employer_signed_on')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();
                $table->index(['nursery_id', 'status']);
            });
        }

        if (!Schema::hasTable('staff_references')) {
            Schema::create('staff_references', function (Blueprint $table) {
                $table->id();
                $table->foreignId('nursery_id')->constrained()->cascadeOnDelete();
                $table->foreignId('staff_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->unsignedTinyInteger('reference_number');
                $table->string('status', 30)->default('draft');
                $table->string('candidate_position')->nullable();
                $table->string('referee_name')->nullable();
                $table->string('referee_job_organisation')->nullable();
                $table->string('relationship_to_candidate')->nullable();
                $table->string('referee_email')->nullable();
                $table->string('referee_phone', 50)->nullable();
                $table->string('known_duration')->nullable();
                $table->text('reliability_attendance')->nullable();
                $table->text('professionalism_attitude')->nullable();
                $table->text('children_colleagues')->nullable();
                $table->text('suitability_role')->nullable();
                $table->string('safeguarding_concern', 20)->nullable();
                $table->text('safeguarding_details')->nullable();
                $table->string('recommendation', 30)->nullable();
                $table->string('referee_signature')->nullable();
                $table->date('referee_signed_on')->nullable();
                $table->boolean('received')->default(false);
                $table->string('checked_by')->nullable();
                $table->date('checked_on')->nullable();
                $table->string('outcome', 30)->nullable();
                $table->text('office_notes')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();
                $table->unique(['staff_id', 'reference_number']);
                $table->index(['nursery_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_references');
        Schema::dropIfExists('staff_contracts');
    }
};
