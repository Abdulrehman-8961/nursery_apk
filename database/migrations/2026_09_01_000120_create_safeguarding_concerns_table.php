<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('safeguarding_concerns')) {
            Schema::create('safeguarding_concerns', function (Blueprint $table) {
                $table->id();
                $table->foreignId('nursery_id')->constrained()->cascadeOnDelete();
                $table->foreignId('child_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('reported_by')->nullable()->constrained('users')->nullOnDelete();
                $table->dateTime('occurred_at');
                $table->string('concern_type', 80);
                $table->longText('concern_details');
                $table->longText('immediate_action')->nullable();
                $table->string('designated_lead')->nullable();
                $table->text('external_referral')->nullable();
                $table->string('status', 30)->default('open');
                $table->date('follow_up_on')->nullable();
                $table->boolean('confidential')->default(true);
                $table->timestamps();
                $table->index(['nursery_id', 'status', 'follow_up_on']);
            });
        }
    }

    public function down(): void { Schema::dropIfExists('safeguarding_concerns'); }
};
