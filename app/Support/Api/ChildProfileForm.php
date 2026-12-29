<?php

namespace App\Support\Api;

use App\Models\Nursery;
use Illuminate\Support\Str;

/** Field names match the existing child enrolment form and ChildController rules. */
class ChildProfileForm
{
    /** Collection details are hidden on Edit child (website and app); set true to show them again. */
    private const SHOW_COLLECTION = false;

    /**
     * The website's "Getting To Know Your Child" sections: key => [title, [field => question]].
     * Shared by the app form and the About the child print.
     */
    public static function gettingToKnowSections(): array
    {
        return [
            'childcare_history' => ['Childcare History', ['attended_before' => 'Has your child attended childcare before?', 'type' => 'Type of childcare', 'notes' => 'Additional notes']],
            'family_relationships' => ['Family & Relationships', ['special_people' => "Special people in your child's life", 'enjoys_spending_time_with' => 'People your child enjoys spending time with', 'celebrations' => 'Family celebrations, festivals, and important events', 'languages_spoken_home' => 'Languages spoken at home']],
            'interests_preferences' => ['Interests & Preferences', ['favourite_activities' => 'Favourite activities', 'favourite_books' => 'Favourite books', 'favourite_songs' => 'Favourite songs and nursery rhymes', 'favourite_games' => 'Favourite games', 'favourite_foods' => 'Favourite foods', 'foods_disliked' => 'Foods disliked', 'other_interests' => 'Other interests']],
            'emotional_wellbeing' => ['Emotional Wellbeing', ['emotion_expression' => 'How does your child express emotions?', 'comfort_items' => 'Comfort items', 'fears' => 'Fears', 'sensitivities' => 'Sensitivities', 'comfort_support' => 'What helps comfort your child?']],
            'toileting' => ['Toileting', ['nappies_potty_toilet' => 'Nappies / Potty / Toilet', 'concerns' => 'Any toileting concerns', 'accidents' => 'Accidents', 'notes' => 'Additional notes']],
            'sleep_routine' => ['Sleep Routine', ['nap_times' => 'Nap times', 'routine' => 'Sleep routine', 'comfort_items' => 'Comfort items', 'mood_on_waking' => 'Mood on waking']],
            'physical_development' => ['Physical Development', ['gross_motor_skills' => 'Gross motor skills', 'fine_motor_skills' => 'Fine motor skills', 'mobility_information' => 'Mobility information', 'notes' => 'Additional notes']],
            'communication_language' => ['Communication & Language', ['main_language' => 'Main language spoken', 'additional_languages' => 'Additional languages', 'communication_methods' => 'Communication methods', 'favourites' => 'Favourite stories/books and songs/rhymes']],
            'learning_development' => ['Learning & Development', ['twenty_seven_month_check_completed' => '2 Year / 27 Month Check completed?', 'due_date' => 'Due date', 'developmental_information' => 'Additional developmental information']],
            'additional_information' => ['Additional Information', ['anything_else' => 'Anything else we should know about your child?']],
        ];
    }

    /** The website's phone code list (country table), with its common codes as a fallback. */
    private static function phonePrefixes(): array
    {
        if (\Illuminate\Support\Facades\Schema::hasTable('country')) {
            return \App\Models\Country::orderBy('nicename')->get(['nicename', 'phonecode'])
                ->mapWithKeys(fn ($country) => ['+' . $country->phonecode => '+' . $country->phonecode . ' - ' . $country->nicename])->all();
        }

        return array_combine(['+44', '+1', '+34', '+61', '+86', '+91', '+92'], ['+44', '+1', '+34', '+61', '+86', '+91', '+92']);
    }

    /**
     * The website's "Add child" form (children/create): only Child info, Assign Room, Parent
     * Details and Parent / Guardian Details. Everything else is added later on Edit child.
     * "section" fields start a new card; "inline" groups show their fields in that card.
     */
    public static function createFields(Nursery $nursery): array
    {
        $prefixes = self::phonePrefixes();
        $text = fn ($key, $label, $extra = []) => array_merge(['key' => $key, 'label' => $label, 'type' => 'text'], $extra);
        $section = fn ($label) => ['key' => '_section_' . Str::slug($label, '_'), 'label' => $label, 'type' => 'section'];

        return [
            $section('Child info'),
            $text('name', 'Child name', ['required' => true]),
            ['key' => 'about_child_details', 'label' => 'Child info', 'type' => 'group', 'inline' => true, 'fields' => [
                $text('surname', 'Surname'), $text('hebrew_name', "Child's Hebrew name"),
            ]],
            // Section 7: required, as on the website.
            ['key' => 'date_of_birth', 'label' => 'Date of birth', 'type' => 'date', 'required' => true],
            ['key' => 'photo', 'label' => 'Photo', 'type' => 'file'],
            $section('Assign Room'),
            ['key' => 'room_id', 'label' => 'Room', 'type' => 'choice', 'required' => true, 'options' => $nursery->rooms()->orderBy('name')->pluck('name', 'id')->all()],
            $section('Parent Details'),
            $text('parent_name', 'Parent name'),
            $text('parent_email', 'Parent email'),
            ['key' => 'parent_phone_prefix', 'label' => 'Parent phone code', 'type' => 'choice', 'options' => $prefixes],
            $text('parent_phone', 'Parent phone'),
            ['key' => 'parent_receives_text_messages', 'label' => 'This contact receives text messages', 'type' => 'bool'],
            $section('Parent / Guardian Details'),
            ['key' => 'parent_guardian_details', 'label' => 'Parent / Guardian Details', 'type' => 'group', 'inline' => true, 'fields' => [
                $text('mother_name', "Mother's name"), $text('mother_ni_number', "Mother's NI number"), $text('mother_mobile', "Mother's mobile number"), ['key' => 'mother_receives_text_messages', 'label' => 'This contact receives text messages', 'type' => 'bool'],
                $text('father_name', "Father's name"), $text('father_ni_number', "Father's NI number"), $text('father_mobile', "Father's mobile number"), ['key' => 'father_receives_text_messages', 'label' => 'This contact receives text messages', 'type' => 'bool'],
                $text('guardian_name', 'Guardian name'), $text('guardian_mobile', 'Guardian mobile number'), ['key' => 'guardian_receives_text_messages', 'label' => 'This contact receives text messages', 'type' => 'bool'],
            ]],
            $text('emergency_contact_name', 'Emergency contact name'),
            ['key' => 'emergency_contact_phone_prefix', 'label' => 'Emergency contact phone code', 'type' => 'choice', 'options' => $prefixes],
            $text('emergency_contact_phone', 'Emergency contact phone'),
            ['key' => 'emergency_contact_receives_text_messages', 'label' => 'This contact receives text messages', 'type' => 'bool'],
            $text('parent_address', 'Parent address'),
        ];
    }

    public static function fields(Nursery $nursery): array
    {
        $f = fn ($key, $type = 'text', $extra = []) => array_merge(['key' => $key, 'label' => Str::headline($key), 'type' => $type], $extra);
        $group = fn ($key, $keys, $type = 'text') => $f($key, 'group', ['fields' => array_map(fn ($k) => $f($k, $type), $keys)]);
        $rows = fn ($key, $fields) => $f($key, 'items', ['item_label' => Str::singular(Str::headline($key)), 'fields' => $fields]);
        $days = ['mon' => 'Monday', 'tue' => 'Tuesday', 'wed' => 'Wednesday', 'thu' => 'Thursday', 'fri' => 'Friday', 'sat' => 'Saturday', 'sun' => 'Sunday'];
        // Ordered and labelled like the website's Edit child tabs; "section" fields start each tab.
        $section = fn ($label) => ['key' => '_section_' . Str::slug($label, '_'), 'label' => $label, 'type' => 'section'];
        $label = fn ($key, $text, $type = 'text', $extra = []) => $f($key, $type, ['label' => $text] + $extra);
        $prefixes = self::phonePrefixes();
        $yesNo = ['yes' => 'Yes', 'no' => 'No'];
        $fields = [
            $section('About the child'),
            $label('name', 'Name', 'text', ['required' => true]),
            $f('about_child_details', 'group', ['label' => 'About Child', 'inline' => true, 'fields' => [
                $label('surname', 'Surname'), $label('hebrew_name', "Child's Hebrew name"),
                $label('home_number', 'Home number'), $label('funding_code', 'Child funding code'),
                $label('funding_expiry_date', 'Funding code expiry / reconfirmation date'), $label('funding_information', 'Funding information'),
                $label('funded_hours_per_week', 'Funded hours per week', 'number'),
                $label('usual_collector', 'Who will usually collect the child?'), $label('occasional_collector', 'Who may sometimes fetch the child?'),
            ]]),
            $label('date_of_birth', 'Date of birth', 'date', ['required' => true]),
            $label('country_of_birth', 'Country of birth', 'text', ['required' => true]),
            $label('gender', 'Gender', 'choice', ['options' => ['male' => 'Male', 'female' => 'Female', 'other' => 'Other']]),
            $label('first_language', 'First language', 'text', ['required' => true]),
            $label('second_language', 'Second language'),
            $f('photo', 'file', ['label' => 'Child photo']),
            $section('Assign room'),
            $label('room_id', 'Select room', 'choice', ['required' => true, 'options' => $nursery->rooms()->orderBy('name')->pluck('name', 'id')->all()]),
            $section('Parents or guardians'),
            $label('parent_name', 'Name'), $label('parent_title', 'Title'), $label('parent_email', 'Email'), $label('parent_address', 'Street address'),
            $label('parent_relationship', 'Relationship to child', 'choice', ['options' => ['mother' => 'Mother', 'father' => 'Father', 'guardian' => 'Guardian', 'other' => 'Other']]),
            $label('parent_phone_prefix', 'Parent phone code', 'choice', ['options' => $prefixes]),
            $label('parent_phone', 'Parent phone'),
            $label('parent_receives_text_messages', 'This contact receives text messages', 'bool'),
            $label('invite_parent_app', 'Invite this parent/guardian to use the parents app', 'bool'),
            $label('allow_parent_edit', 'Allow this parent/guardian to edit enrolment form', 'bool'),
            $label('parent_is_emergency_contact', 'Set as emergency contact', 'bool'),
            $section('Parent / Guardian Details'),
            $f('parent_guardian_details', 'group', ['label' => 'Parent / Guardian Details', 'inline' => true, 'fields' => [
                $label('mother_name', "Mother's name"), $label('mother_ni_number', "Mother's NI number"), $label('mother_mobile', "Mother's mobile number"), $label('mother_receives_text_messages', 'This contact receives text messages', 'bool'),
                $label('father_name', "Father's name"), $label('father_ni_number', "Father's NI number"), $label('father_mobile', "Father's mobile number"), $label('father_receives_text_messages', 'This contact receives text messages', 'bool'),
                $label('guardian_name', 'Guardian name'), $label('guardian_mobile', 'Guardian mobile number'), $label('guardian_receives_text_messages', 'This contact receives text messages', 'bool'),
            ]]),
            $label('emergency_contact_name', 'Emergency contact name'),
            $label('emergency_contact_phone_prefix', 'Emergency contact phone code', 'choice', ['options' => $prefixes]),
            $label('emergency_contact_phone', 'Emergency contact phone'),
            $label('emergency_contact_receives_text_messages', 'This contact receives text messages', 'bool'),
        ];
        $gettingToKnow = self::gettingToKnowSections();
        $fields[] = $section('Getting to know your child');
        $fields[] = $label('child_toilet_trained', 'Toilet trained?', 'bool');
        $fields[] = $f('getting_to_know', 'group', ['label' => 'Getting To Know Your Child', 'fields' => collect($gettingToKnow)->map(fn ($group, $key) => $f($key, 'group', ['label' => $group[0], 'fields' => collect($group[1])->map(fn ($text, $name) =>
            in_array($name, ['attended_before', 'twenty_seven_month_check_completed'], true)
                ? $label($name, $text, 'choice', ['options' => $yesNo])
                : $label($name, $text, $name === 'due_date' ? 'date' : 'multiline'))->values()->all()]))->values()->all()]);
        $fields[] = $label('child_additional_info', 'Anything else we should know about your child?', 'multiline');
        $fields[] = $rows('child_questions', [$label('label', 'Question'), $label('answer', 'Answer')]);
        // Collection is hidden like the website's tab (SHOW_COLLECTION); the saved values are still kept.
        if (self::SHOW_COLLECTION) array_push($fields,
            $section('Collection details'),
            $label('collection_name', 'Name', 'text', ['required' => true]),
            $label('collection_relationship', 'Relationship to child', 'text', ['required' => true]),
            $label('collection_phone', 'Phone number'),
            $label('collection_address', 'Street address', 'text', ['required' => true]),
            $f('collection_photo_url', 'link', ['label' => 'Open collector photo']), $f('collection_photo', 'file', ['label' => 'Collector photo']),
            $label('collection_use_weekdays', 'Weekdays (off = From - To dates)', 'bool'),
            $label('collection_weekdays', 'Select days', 'multiple', ['options' => $days]),
            $label('collection_from_date', 'From date', 'date'), $label('collection_to_date', 'To date', 'date'),
            $label('collection_other_date', 'Select other dates', 'date'),
            $label('collection_notes', 'Notes', 'multiline', ['required' => true]),
        );
        array_push($fields,
            $section('Medical & health'),
            $f('doctors', 'items', ['label' => 'Doctor details', 'item_label' => 'Doctor', 'fields' => [$label('name', 'Name'), $label('phone', 'Phone'), $label('address', 'Street address')]]),
            $label('is_immunised', 'Immunised?', 'bool'),
            $f('immunisation_record_url', 'link', ['label' => 'Open immunisation record']),
            $label('immunisation_record_upload', 'Immunisation record upload', 'file'),
            $label('immunisation_record_by_staff', 'Record checked by staff?', 'bool'),
            $f('immunisation_dates', 'group', ['label' => 'Immunisations', 'fields' => array_map(fn ($k, $t) => $label($k, $t, 'date'), ['mmr', 'polio', 'hib', 'tetanus', 'diphtheria', 'men_c'], ['MMR', 'Polio', 'HIB', 'Tetanus', 'Diphtheria', 'Men C'])]),
            $label('has_allergies', 'Does the child have any allergies or sensitivities?', 'bool'),
            $f('allergies', 'items', ['label' => 'Allergies', 'item_label' => 'Allergy', 'fields' => [$label('name', 'Allergy name'), $label('type', 'Type', 'choice', ['options' => ['food' => 'Food', 'medication' => 'Medication', 'environmental' => 'Environmental', 'other' => 'Other']]), $label('severity', 'Severity', 'choice', ['options' => ['mild' => 'Mild', 'moderate' => 'Moderate', 'severe' => 'Severe']]), $label('symptoms', 'Symptoms', 'multiline'), $label('emergency_treatment_required', 'Emergency treatment required', 'bool'), $label('epipen_required', 'EpiPen required', 'bool'), $f('action_plan_path', 'hidden'), $f('action_plan_url', 'link', ['label' => 'Open allergy action plan']), $label('action_plan_upload', 'Allergy action plan upload', 'file')]]),
            $label('has_medical_conditions', 'Does your child have any medical conditions or additional needs?', 'bool'),
            $f('medical_conditions', 'items', ['label' => 'Medical Conditions', 'item_label' => 'Condition', 'fields' => [$label('name', 'Condition name'), $label('date_diagnosed', 'Date diagnosed', 'date'), $label('medication_required', 'Medication required', 'bool'), $label('medication_details', 'Medication details', 'multiline'), $f('emergency_care_plan_path', 'hidden'), $f('emergency_care_plan_url', 'link', ['label' => 'Open emergency care plan']), $label('emergency_care_plan_upload', 'Emergency care plan upload', 'file')]]),
            $label('has_dietary_restrictions', 'Does your child have any dietary restrictions?', 'bool'),
            $f('dietary_requirements', 'group', ['label' => 'Dietary Requirements', 'fields' => [$label('types', 'Dietary requirements', 'multiple', ['options' => array_combine(['vegetarian', 'vegan', 'halal', 'kosher', 'dairy_free', 'gluten_free', 'nut_free', 'other'], ['Vegetarian', 'Vegan', 'Halal', 'Kosher', 'Dairy free', 'Gluten free', 'Nut free', 'Other'])]), $label('notes', 'Additional notes', 'multiline')]]),
            $f('medications', 'items', ['label' => 'Medication', 'item_label' => 'Medication', 'fields' => [$label('name', 'Medication name'), $label('dosage', 'Dosage'), $label('frequency', 'Frequency'), $label('instructions', 'Administration instructions', 'multiline')]]),
            $f('healthcare_professionals', 'items', ['label' => 'Healthcare Professionals', 'item_label' => 'Professional', 'fields' => [$label('role', 'Professional type'), $label('name', 'Name'), $label('phone', 'Phone'), $label('email', 'Email'), $label('notes', 'Notes', 'multiline')]]),
            $f('medical_alerts', 'group', ['label' => 'Medical Alerts', 'fields' => [$label('locations', 'Show alert on', 'multiple', ['options' => ['child_profile' => 'Child profile', 'attendance' => 'Attendance', 'meals' => 'Meals', 'outings' => 'Outings', 'emergency_contact_sheet' => 'Emergency contact sheet']]), $label('notes', 'Alert notes', 'multiline')]]),
            $label('medical_notes', 'Notes', 'multiline'),
            $label('anaphylaxis_risk', 'Anaphylaxis risk?', 'bool'),
            $section('Required Items / Upload Documents'),
            $f('required_primary_files', 'stored_files', ['label' => "Child's passport or birth certificate"]),
            $f('required_primary', 'file', ['label' => 'Upload files', 'multiple' => true]),
            $f('required_items', 'items', ['label' => 'Other attachments', 'item_label' => 'Attachment', 'fields' => [$f('id', 'hidden'), $label('name', 'Attachment name'), $f('stored_files', 'stored_files', ['label' => 'Uploaded files']), $label('files', 'Upload files', 'file', ['multiple' => true])]]),
            $section('Consent And Permissions'),
            $f('consent_permissions', 'group', ['label' => 'Consent And Permissions', 'inline' => true, 'fields' => array_merge(array_map(fn ($key, $text) => $label($key, $text, 'bool'), [
                'local_outings', 'wider_outings_transport', 'photos_internal', 'photos_external', 'observation_sharing',
                'emergency_medical_treatment', 'first_aid', 'medication', 'sunscreen', 'nappy_cream', 'food_tasting', 'face_paint',
            ], [
                'Local outings and short walks', 'Outings that require transport', 'Photos for internal nursery records', 'Photos for displays, website, or social media', 'Observation and learning evidence sharing',
                'Emergency medical treatment', 'First aid treatment', 'Medication administration when authorised', 'Sunscreen application', 'Nappy cream or barrier cream application', 'Food tasting and cooking activities', 'Face paint, messy play, or similar activity materials',
            ]), [$label('signed_by', 'Signed by parent / guardian'), $label('signed_at', 'Signed date', 'date'), $label('notes', 'Permission notes', 'multiline')])]),
            $section('Type of booking'),
        );
        foreach (['full_day' => 'Full Day Care', 'morning' => 'Mornings Only', 'afternoon' => 'Afternoons Only'] as $period => $text) {
            $fields[] = $label('booking_' . $period, $text, 'bool');
            $fields[] = $label('booking_' . $period . '_days', $text . ' days', 'multiple', ['options' => array_slice($days, 0, 5, true)]);
        }
        $fields[] = $label('booking_period_from', 'Anticipated booking period', 'date');
        $fields[] = $label('booking_period_to', 'Anticipated booking period to', 'date');


        return $fields;
    }
}
