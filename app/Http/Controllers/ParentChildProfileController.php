<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\Country;
use Illuminate\Http\Request;

class ParentChildProfileController extends ChildController
{
    public function __construct()
    {
        // Public token route. Access is controlled by the unguessable token and allow_parent_edit flag.
    }

    public function show(string $token)
    {
        $child = $this->findEditableChild($token);
        $countries = Country::orderBy('nicename')->get(['nicename', 'phonecode']);
        $nursery = $child->nursery;
        $showMedicalAlertSettings = false;

        return view('parent.child_profile', compact('child', 'countries', 'nursery', 'showMedicalAlertSettings'));
    }

    public function submit(Request $request, string $token)
    {
        $child = $this->findEditableChild($token);

        $validated = $request->validate(array_merge([
            'name' => ['required', 'string', 'max:255', \App\Support\SpamName::rule()],
            'photo' => ['nullable', 'image_or_heic', 'max:10240'],
            // Section 7: date of birth is required, as on the staff form.
            'date_of_birth' => ['required', 'date', 'before_or_equal:today'],
            'country_of_birth' => ['nullable', 'string', 'max:255'],
            'gender' => ['nullable', 'string', 'max:20'],
            'first_language' => ['nullable', 'string', 'max:255'],
            'second_language' => ['nullable', 'string', 'max:255'],
            'parent_title' => ['nullable', 'string', 'max:100'],
            'parent_relationship' => ['nullable', 'string', 'max:100'],
            'parent_is_emergency_contact' => ['nullable', 'boolean'],
            'collection_name' => ['nullable', 'string', 'max:255', \App\Support\SpamName::rule()],
            'collection_relationship' => ['nullable', 'string', 'max:255'],
            'collection_phone' => ['nullable', 'string', 'max:50'],
            'collection_address' => ['nullable', 'string', 'max:255'],
            'collection_photo' => ['nullable', 'image_or_heic', 'max:10240'],
            'collection_use_weekdays' => ['nullable', 'boolean'],
            'collection_weekdays' => ['nullable', 'array'],
            'collection_weekdays.*' => ['string', 'in:mon,tue,wed,thu,fri,sat,sun'],
            'collection_from_date' => ['nullable', 'date'],
            'collection_to_date' => ['nullable', 'date', 'after_or_equal:collection_from_date'],
            'collection_other_date' => ['nullable', 'date'],
            'collection_notes' => ['nullable', 'string', 'max:2000'],
            'child_toilet_trained' => ['nullable', 'boolean'],
            'child_fears' => ['nullable', 'array'],
            'child_fears.*' => ['string', 'max:50'],
            'child_enjoys' => ['nullable', 'array'],
            'child_enjoys.*' => ['string', 'max:50'],
            'child_questions' => ['nullable', 'array'],
            'child_questions.*.label' => ['nullable', 'string', 'max:255'],
            'child_questions.*.answer' => ['nullable', 'string', 'max:255'],
            'child_additional_info' => ['nullable', 'string', 'max:2000'],
            'doctors' => ['nullable', 'array'],
            'doctors.*.name' => ['nullable', 'string', 'max:255'],
            'doctors.*.phone' => ['nullable', 'string', 'max:50'],
            'doctors.*.address' => ['nullable', 'string', 'max:255'],
            'is_immunised' => ['nullable', 'boolean'],
            'immunisation_record_by_staff' => ['nullable', 'boolean'],
            'anaphylaxis_risk' => ['nullable', 'boolean'],
            'has_allergies' => ['nullable', 'boolean'],
            'has_medical_conditions' => ['nullable', 'boolean'],
            'has_dietary_restrictions' => ['nullable', 'boolean'],
            'medical_notes' => ['nullable', 'string', 'max:2000'],
            'required_primary' => ['nullable', 'array'],
            'required_primary.*' => ['file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,gif,webp,heic,heif'],
            'required_items' => ['nullable', 'array'],
            'required_items.*.id' => ['nullable', 'integer'],
            'required_items.*.name' => ['nullable', 'string', 'max:255'],
            'required_items.*.files' => ['nullable', 'array'],
            'required_items.*.files.*' => ['file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,gif,webp,heic,heif'],
            'parent_name' => ['nullable', 'string', 'max:255', \App\Support\SpamName::rule()],
            'parent_email' => ['nullable', 'email', 'max:255'],
            'parent_phone' => ['nullable', 'string', 'max:50'],
            'parent_receives_text_messages' => ['required', 'boolean'],
            'emergency_contact_name' => ['nullable', 'string', 'max:255', \App\Support\SpamName::rule()],
            'emergency_contact_phone' => ['nullable', 'string', 'max:50'],
            'emergency_contact_receives_text_messages' => ['required', 'boolean'],
            'parent_address' => ['nullable', 'string', 'max:255'],
            'booking_full_day' => ['nullable', 'boolean'],
            'booking_full_day_days' => ['nullable', 'array'],
            'booking_full_day_days.*' => ['string', 'in:mon,tue,wed,thu,fri'],
            'booking_morning' => ['nullable', 'boolean'],
            'booking_morning_days' => ['nullable', 'array'],
            'booking_morning_days.*' => ['string', 'in:mon,tue,wed,thu,fri'],
            'booking_afternoon' => ['nullable', 'boolean'],
            'booking_afternoon_days' => ['nullable', 'array'],
            'booking_afternoon_days.*' => ['string', 'in:mon,tue,wed,thu,fri'],
            'booking_period_from' => ['nullable', 'date'],
            'booking_period_to' => ['nullable', 'date', 'after_or_equal:booking_period_from'],
            'age' => ['nullable', 'string', 'max:255'],
            'parent_phone_prefix' => ['nullable', 'string', 'max:10'],
            'emergency_contact_phone_prefix' => ['nullable', 'string', 'max:10'],
        ], $this->phaseTwoValidationRules()));

        $photoPath = $child->photo_path;
        if ($request->hasFile('photo')) {
            if ($photoPath) {
                $this->deleteUpload($photoPath);
            }
            $photoPath = $this->storeUpload($request->file('photo'), 'child-photos');
        }

        $collectionPhotoPath = $child->collection_photo_path;
        if ($request->hasFile('collection_photo')) {
            if ($collectionPhotoPath) {
                $this->deleteUpload($collectionPhotoPath);
            }
            $collectionPhotoPath = $this->storeUpload($request->file('collection_photo'), 'collection-photos');
        }

        $collectionOtherDates = $this->normalizeSingleDate($validated['collection_other_date'] ?? null);
        $childQuestions = $this->normalizeQuestions($validated['child_questions'] ?? []);
        $phaseTwoProfile = $this->phaseTwoChildProfileData($request, $validated, $child);

        $child->update([
            'name' => $validated['name'],
            'photo_path' => $photoPath,
            'date_of_birth' => $validated['date_of_birth'] ?? null,
            'country_of_birth' => $validated['country_of_birth'] ?? null,
            'gender' => $validated['gender'] ?? null,
            'first_language' => $validated['first_language'] ?? null,
            'second_language' => $validated['second_language'] ?? null,
            'parent_title' => $validated['parent_title'] ?? null,
            'parent_relationship' => $validated['parent_relationship'] ?? null,
            'parent_is_emergency_contact' => !empty($validated['parent_is_emergency_contact']),
            'collection_name' => $validated['collection_name'] ?? null,
            'collection_relationship' => $validated['collection_relationship'] ?? null,
            'collection_phone' => $validated['collection_phone'] ?? null,
            'collection_address' => $validated['collection_address'] ?? null,
            'collection_photo_path' => $collectionPhotoPath,
            'collection_use_weekdays' => !empty($validated['collection_use_weekdays']),
            'collection_weekdays' => $validated['collection_weekdays'] ?? [],
            'collection_from_date' => $validated['collection_from_date'] ?? null,
            'collection_to_date' => $validated['collection_to_date'] ?? null,
            'collection_other_dates' => $collectionOtherDates,
            'collection_notes' => $validated['collection_notes'] ?? null,
            'child_toilet_trained' => !empty($validated['child_toilet_trained']),
            'child_fears' => $validated['child_fears'] ?? ($child->child_fears ?? []),
            'child_enjoys' => $validated['child_enjoys'] ?? ($child->child_enjoys ?? []),
            'child_questions' => $childQuestions ?: ($child->child_questions ?? []),
            'child_additional_info' => $validated['child_additional_info'] ?? null,
            'is_immunised' => !empty($validated['is_immunised']),
            'immunisation_record_by_staff' => !empty($validated['immunisation_record_by_staff']),
            'anaphylaxis_risk' => !empty($validated['anaphylaxis_risk']),
            'has_allergies' => !empty($validated['has_allergies']),
            'has_medical_conditions' => !empty($validated['has_medical_conditions']),
            'has_dietary_restrictions' => !empty($validated['has_dietary_restrictions']),
            'medical_notes' => $validated['medical_notes'] ?? null,
            'parent_name' => $validated['parent_name'] ?? null,
            'parent_email' => $validated['parent_email'] ?? null,
            'parent_phone' => $this->combinePhone($validated['parent_phone_prefix'] ?? null, $validated['parent_phone'] ?? null),
            'parent_receives_text_messages' => (bool) $validated['parent_receives_text_messages'],
            'emergency_contact_name' => $validated['emergency_contact_name'] ?? null,
            'emergency_contact_phone' => $this->combinePhone($validated['emergency_contact_phone_prefix'] ?? null, $validated['emergency_contact_phone'] ?? null),
            'emergency_contact_receives_text_messages' => (bool) $validated['emergency_contact_receives_text_messages'],
            'parent_address' => $validated['parent_address'] ?? null,
            'booking_full_day' => !empty($validated['booking_full_day']),
            'booking_full_day_days' => $validated['booking_full_day_days'] ?? [],
            'booking_morning' => !empty($validated['booking_morning']),
            'booking_morning_days' => $validated['booking_morning_days'] ?? [],
            'booking_afternoon' => !empty($validated['booking_afternoon']),
            'booking_afternoon_days' => $validated['booking_afternoon_days'] ?? [],
            'booking_period_from' => $validated['booking_period_from'] ?? null,
            'booking_period_to' => $validated['booking_period_to'] ?? null,
            'age' => $validated['age'] ?? null,
            'parent_phone_prefix' => $validated['parent_phone_prefix'] ?? null,
            'emergency_contact_phone_prefix' => $validated['emergency_contact_phone_prefix'] ?? null,
            'parent_form_submitted_at' => now(),
            ...$phaseTwoProfile,
        ]);

        $this->syncRequiredItems($child, $request, $validated);
        $this->syncDoctors($child, $validated['doctors'] ?? []);

        return redirect()
            ->route('parent.children.edit', $child->parent_form_token)
            ->with('status', $child->isPendingRegistration()
                ? "Thank you. {$child->name}'s registration has been sent to the nursery. They will check it and be in touch. You can come back to this page to add or change anything."
                : 'Thank you. The child profile has been submitted to the nursery.');
    }

    private function findEditableChild(string $token): Child
    {
        // Includes children a parent registered who are still waiting for the nursery's approval.
        $child = Child::withoutGlobalScope('registered')->where('parent_form_token', $token)
            ->whereNotNull('parent_form_token')
            ->with('nursery', 'doctors', 'requiredItems.files')
            ->firstOrFail();

        if (!$child->allow_parent_edit) {
            abort(403);
        }

        return $child;
    }

    private function combinePhone(?string $prefix, ?string $number): ?string
    {
        $cleanNumber = preg_replace('/[^\d]/', '', (string) $number);
        if ($cleanNumber === '') {
            return null;
        }

        $prefix = $prefix ?: '+44';
        $prefixDigits = preg_replace('/[^\d]/', '', $prefix);
        if ($prefixDigits && str_starts_with($cleanNumber, $prefixDigits)) {
            $cleanNumber = substr($cleanNumber, strlen($prefixDigits));
        }

        return $prefix . $cleanNumber;
    }
}
