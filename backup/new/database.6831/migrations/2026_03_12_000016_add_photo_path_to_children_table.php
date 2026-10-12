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
            $table->string('photo_path')->nullable()->after('name');
            $table->string('country_of_birth')->nullable()->after('photo_path');
            $table->string('gender', 20)->nullable()->after('country_of_birth');
            $table->string('chick_other_id')->nullable()->after('gender');
            $table->date('chick_other_id_start')->nullable()->after('chick_other_id');
            $table->date('chick_other_id_end')->nullable()->after('chick_other_id_start');
            $table->boolean('remind_chick_expiry')->default(false)->after('chick_other_id_end');
            $table->string('first_language')->nullable()->after('remind_chick_expiry');
            $table->string('second_language')->nullable()->after('first_language');
            $table->string('parent_title')->nullable()->after('second_language');
            $table->string('parent_relationship')->nullable()->after('parent_title');
            $table->boolean('invite_parent_app')->default(false)->after('parent_relationship');
            $table->boolean('allow_parent_edit')->default(false)->after('invite_parent_app');
            $table->boolean('parent_is_emergency_contact')->default(false)->after('allow_parent_edit');
            $table->string('collection_name')->nullable()->after('parent_is_emergency_contact');
            $table->string('collection_relationship')->nullable()->after('collection_name');
            $table->string('collection_phone')->nullable()->after('collection_relationship');
            $table->string('collection_address')->nullable()->after('collection_phone');
            $table->string('collection_photo_path')->nullable()->after('collection_address');
            $table->boolean('collection_use_weekdays')->default(true)->after('collection_photo_path');
            $table->json('collection_weekdays')->nullable()->after('collection_use_weekdays');
            $table->date('collection_from_date')->nullable()->after('collection_weekdays');
            $table->date('collection_to_date')->nullable()->after('collection_from_date');
            $table->json('collection_other_dates')->nullable()->after('collection_to_date');
            $table->text('collection_notes')->nullable()->after('collection_other_dates');
            $table->boolean('child_toilet_trained')->default(false)->after('collection_notes');
            $table->json('child_fears')->nullable()->after('child_toilet_trained');
            $table->json('child_enjoys')->nullable()->after('child_fears');
            $table->json('child_questions')->nullable()->after('child_enjoys');
            $table->text('child_additional_info')->nullable()->after('child_questions');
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
                'photo_path',
                'country_of_birth',
                'gender',
                'chick_other_id',
                'chick_other_id_start',
                'chick_other_id_end',
                'remind_chick_expiry',
                'first_language',
                'second_language',
                'parent_title',
                'parent_relationship',
                'invite_parent_app',
                'allow_parent_edit',
                'parent_is_emergency_contact',
                'collection_name',
                'collection_relationship',
                'collection_phone',
                'collection_address',
                'collection_photo_path',
                'collection_use_weekdays',
                'collection_weekdays',
                'collection_from_date',
                'collection_to_date',
                'collection_other_dates',
                'collection_notes',
                'child_toilet_trained',
                'child_fears',
                'child_enjoys',
                'child_questions',
                'child_additional_info',
            ]);
        });
    }
};
