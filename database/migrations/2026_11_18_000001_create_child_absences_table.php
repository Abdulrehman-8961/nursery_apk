<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Section 5: "Mark remaining children absent" with a reason (sick, holiday, ...). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('child_absences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('nursery_id')->constrained()->cascadeOnDelete();
            $table->foreignId('child_id')->constrained()->cascadeOnDelete();
            $table->date('absence_date');
            $table->string('reason', 20);
            $table->string('note', 500)->nullable();
            $table->foreignId('recorded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['child_id', 'absence_date']);
            $table->index(['nursery_id', 'absence_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('child_absences');
    }
};
