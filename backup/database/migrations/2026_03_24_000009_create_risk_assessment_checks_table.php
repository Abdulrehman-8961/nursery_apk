<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('risk_assessment_checks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('nursery_id');
            $table->unsignedBigInteger('risk_assessment_item_id');
            $table->date('week_start_date'); // Monday of the week
            $table->boolean('mon')->default(false);
            $table->boolean('tue')->default(false);
            $table->boolean('wed')->default(false);
            $table->boolean('thu')->default(false);
            $table->boolean('fri')->default(false);
            $table->text('action_taken')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();

            // Short name to avoid MySQL identifier length limits.
            $table->unique(['risk_assessment_item_id', 'week_start_date'], 'ra_item_week_uniq');
            $table->foreign('nursery_id')->references('id')->on('nurseries')->onDelete('cascade');
            $table->foreign('risk_assessment_item_id')->references('id')->on('risk_assessment_items')->onDelete('cascade');
            $table->foreign('updated_by')->references('id')->on('users')->nullOnDelete();
            $table->index(['nursery_id', 'week_start_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('risk_assessment_checks');
    }
};
