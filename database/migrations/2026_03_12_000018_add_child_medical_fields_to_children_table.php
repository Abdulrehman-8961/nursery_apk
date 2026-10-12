<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('children', function (Blueprint $table) {
            $table->string('doctor_name')->nullable()->after('child_additional_info');
            $table->string('doctor_phone')->nullable()->after('doctor_name');
            $table->string('doctor_address')->nullable()->after('doctor_phone');
            $table->boolean('is_immunised')->default(false)->after('doctor_address');
            $table->boolean('immunisation_record_by_staff')->default(false)->after('is_immunised');
            $table->boolean('anaphylaxis_risk')->default(false)->after('immunisation_record_by_staff');
            $table->boolean('has_allergies')->default(false)->after('anaphylaxis_risk');
            $table->boolean('has_medical_conditions')->default(false)->after('has_allergies');
            $table->boolean('has_dietary_restrictions')->default(false)->after('has_medical_conditions');
            $table->text('medical_notes')->nullable()->after('has_dietary_restrictions');
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('children', function (Blueprint $table) {
            $table->dropColumn([
                'doctor_name',
                'doctor_phone',
                'doctor_address',
                'is_immunised',
                'immunisation_record_by_staff',
                'anaphylaxis_risk',
                'has_allergies',
                'has_medical_conditions',
                'has_dietary_restrictions',
                'medical_notes',
            ]);
        });
    }
};
