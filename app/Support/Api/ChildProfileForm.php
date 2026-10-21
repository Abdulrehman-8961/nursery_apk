<?php

namespace App\Support\Api;

use App\Models\Nursery;
use Illuminate\Support\Str;

/** Field names match the existing child enrolment form and ChildController rules. */
class ChildProfileForm
{
    public static function fields(Nursery $nursery): array
    {
        $f = fn ($key, $type = 'text', $extra = []) => array_merge(['key' => $key, 'label' => Str::headline($key), 'type' => $type], $extra);
        $group = fn ($key, $keys, $type = 'text') => $f($key, 'group', ['fields' => array_map(fn ($k) => $f($k, $type), $keys)]);
        $rows = fn ($key, $fields) => $f($key, 'items', ['item_label' => Str::singular(Str::headline($key)), 'fields' => $fields]);
        $days = ['mon' => 'Monday', 'tue' => 'Tuesday', 'wed' => 'Wednesday', 'thu' => 'Thursday', 'fri' => 'Friday', 'sat' => 'Saturday', 'sun' => 'Sunday'];
        $fields = [
            $f('name', 'text', ['required' => true, 'label' => 'Full name']),
            $f('room_id', 'choice', ['required' => true, 'label' => 'Room', 'options' => $nursery->rooms()->orderBy('name')->pluck('name', 'id')->all()]),
            $f('photo', 'file', ['label' => 'Child photo']), $f('date_of_birth', 'date'),
            $f('country_of_birth'), $f('gender', 'choice', ['options' => ['male' => 'Male', 'female' => 'Female', 'other' => 'Other']]),
            $f('first_language'), $f('second_language'),
            $group('about_child_details', ['surname', 'hebrew_name', 'home_number', 'funding_code', 'funding_expiry_date', 'funding_information', 'usual_collector', 'occasional_collector']),
            $f('parent_name'), $f('parent_title'), $f('parent_relationship', 'choice', ['options' => ['mother' => 'Mother', 'father' => 'Father', 'guardian' => 'Guardian', 'other' => 'Other']]), $f('parent_email'), $f('parent_address'),
            $f('parent_phone_prefix'), $f('parent_phone'), $f('parent_receives_text_messages', 'bool'),
            $group('parent_guardian_details', ['mother_name', 'mother_ni_number', 'mother_mobile', 'father_name', 'father_ni_number', 'father_mobile', 'guardian_name', 'guardian_mobile']),
            $f('emergency_contact_name'), $f('emergency_contact_phone_prefix'), $f('emergency_contact_phone'),
            $f('emergency_contact_receives_text_messages', 'bool'), $f('parent_is_emergency_contact', 'bool'),
            $f('invite_parent_app', 'bool', ['label' => 'Invite parent to enrolment form']), $f('allow_parent_edit', 'bool'),
            $f('collection_name'), $f('collection_relationship'), $f('collection_phone'), $f('collection_address'), $f('collection_photo_url', 'link', ['label' => 'Open collector photo']), $f('collection_photo', 'file'),
            $f('collection_use_weekdays', 'bool'), $f('collection_weekdays', 'multiple', ['options' => $days]),
            $f('collection_from_date', 'date'), $f('collection_to_date', 'date'), $f('collection_other_date', 'date'), $f('collection_notes', 'multiline'),
            $f('child_toilet_trained', 'bool'), $f('child_additional_info', 'multiline'),
            $rows('child_questions', [$f('label'), $f('answer')]),
            $rows('doctors', [$f('name'), $f('phone'), $f('address')]),
            $f('is_immunised', 'bool'), $f('immunisation_record_by_staff', 'bool'), $f('immunisation_record_url', 'link', ['label' => 'Open immunisation record']), $f('immunisation_record_upload', 'file'),
            $group('immunisation_dates', ['mmr', 'polio', 'hib', 'tetanus', 'diphtheria', 'men_c'], 'date'),
            $f('anaphylaxis_risk', 'bool'), $f('has_allergies', 'bool'), $f('has_medical_conditions', 'bool'), $f('has_dietary_restrictions', 'bool'),
            $f('medical_notes', 'multiline'),
            $rows('allergies', [$f('name'), $f('type', 'choice', ['options' => ['food' => 'Food', 'medication' => 'Medication', 'environmental' => 'Environmental', 'other' => 'Other']]), $f('severity', 'choice', ['options' => ['mild' => 'Mild', 'moderate' => 'Moderate', 'severe' => 'Severe']]), $f('symptoms', 'multiline'), $f('emergency_treatment_required', 'bool'), $f('epipen_required', 'bool'), $f('action_plan_path', 'hidden'), $f('action_plan_url', 'link', ['label' => 'Open allergy action plan']), $f('action_plan_upload', 'file')]),
            $rows('medical_conditions', [$f('name'), $f('date_diagnosed', 'date'), $f('medication_required', 'bool'), $f('medication_details', 'multiline'), $f('emergency_care_plan_path', 'hidden'), $f('emergency_care_plan_url', 'link', ['label' => 'Open emergency care plan']), $f('emergency_care_plan_upload', 'file')]),
            $f('dietary_requirements', 'group', ['fields' => [$f('types', 'multiple', ['options' => array_combine(['vegetarian', 'vegan', 'halal', 'kosher', 'dairy_free', 'gluten_free', 'nut_free', 'other'], ['Vegetarian', 'Vegan', 'Halal', 'Kosher', 'Dairy free', 'Gluten free', 'Nut free', 'Other'])]), $f('notes', 'multiline')]]),
            $rows('medications', [$f('name'), $f('dosage'), $f('frequency'), $f('instructions', 'multiline')]),
            $rows('healthcare_professionals', [$f('role'), $f('name'), $f('phone'), $f('email'), $f('notes', 'multiline')]),
            $f('medical_alerts', 'group', ['fields' => [$f('locations', 'multiple', ['options' => ['child_profile' => 'Child profile', 'attendance' => 'Attendance', 'meals' => 'Meals', 'outings' => 'Outings', 'emergency_contact_sheet' => 'Emergency contact sheet']]), $f('notes', 'multiline')]]),
            $f('consent_permissions', 'group', ['fields' => array_merge(array_map(fn ($key) => $f($key, 'bool'), [
                'local_outings', 'wider_outings_transport', 'photos_internal', 'photos_external', 'observation_sharing',
                'emergency_medical_treatment', 'first_aid', 'medication', 'sunscreen', 'nappy_cream', 'food_tasting', 'face_paint',
            ]), [$f('signed_by'), $f('signed_at', 'date'), $f('notes', 'multiline')])]),
            $f('required_primary', 'file', ['label' => 'Passport / birth certificate', 'multiple' => true]),
            $rows('required_items', [$f('id', 'hidden'), $f('name'), $f('files', 'file', ['multiple' => true])]),
        ];
        $gettingToKnow = [
            'childcare_history' => ['attended_before', 'type', 'notes'],
            'family_relationships' => ['special_people', 'enjoys_spending_time_with', 'celebrations', 'languages_spoken_home'],
            'interests_preferences' => ['favourite_activities', 'favourite_books', 'favourite_songs', 'favourite_games', 'favourite_foods', 'foods_disliked', 'other_interests'],
            'emotional_wellbeing' => ['emotion_expression', 'comfort_items', 'fears', 'sensitivities', 'comfort_support'],
            'toileting' => ['nappies_potty_toilet', 'concerns', 'accidents', 'notes'],
            'sleep_routine' => ['nap_times', 'routine', 'comfort_items', 'mood_on_waking'],
            'physical_development' => ['gross_motor_skills', 'fine_motor_skills', 'mobility_information', 'notes'],
            'communication_language' => ['main_language', 'additional_languages', 'communication_methods', 'favourites'],
            'learning_development' => ['twenty_seven_month_check_completed', 'due_date', 'developmental_information'],
            'additional_information' => ['anything_else'],
        ];
        $fields[] = $f('getting_to_know', 'group', ['fields' => collect($gettingToKnow)->map(fn ($keys, $key) => $f($key, 'group', ['fields' => array_map(fn ($name) =>
            in_array($name, ['attended_before', 'twenty_seven_month_check_completed'], true)
                ? $f($name, 'choice', ['options' => ['yes' => 'Yes', 'no' => 'No']])
                : $f($name, $name === 'due_date' ? 'date' : 'multiline'), $keys)]))->values()->all()]);
        foreach (['full_day', 'morning', 'afternoon'] as $period) {
            $fields[] = $f('booking_' . $period, 'bool');
            $fields[] = $f('booking_' . $period . '_days', 'multiple', ['options' => array_slice($days, 0, 5, true)]);
        }
        $fields[] = $f('booking_period_from', 'date');
        $fields[] = $f('booking_period_to', 'date');

        return $fields;
    }
}
