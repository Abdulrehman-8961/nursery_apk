<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Child extends Model
{
    use HasFactory;

    protected $fillable = [
        'nursery_id',
        'room_id',
        'name',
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
        'parent_form_token',
        'parent_form_submitted_at',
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
        'doctor_name',
        'doctor_phone',
        'doctor_address',
        'is_immunised',
        'immunisation_record_by_staff',
        'immunisation_record_path',
        'immunisation_dates',
        'anaphylaxis_risk',
        'has_allergies',
        'allergies',
        'has_medical_conditions',
        'medical_conditions',
        'has_dietary_restrictions',
        'dietary_requirements',
        'medications',
        'healthcare_professionals',
        'medical_alerts',
        'medical_notes',
        'about_child_details',
        'parent_guardian_details',
        'getting_to_know',
        'consent_permissions',
        'date_of_birth',
        'parent_name',
        'parent_email',
        'parent_phone',
        'parent_receives_text_messages',
        'emergency_contact_name',
        'emergency_contact_phone',
        'emergency_contact_receives_text_messages',
        'parent_address',
        'booking_full_day',
        'booking_full_day_days',
        'booking_morning',
        'booking_morning_days',
        'booking_afternoon',
        'booking_afternoon_days',
        'booking_period_from',
        'booking_period_to',
         'age',
    'parent_phone_prefix',
    'emergency_contact_phone_prefix',
    ];

    protected $casts = [
        'date_of_birth' => 'date',
        'chick_other_id_start' => 'date',
        'chick_other_id_end' => 'date',
        'remind_chick_expiry' => 'boolean',
        'invite_parent_app' => 'boolean',
        'allow_parent_edit' => 'boolean',
        'parent_form_submitted_at' => 'datetime',
        'parent_is_emergency_contact' => 'boolean',
        'collection_use_weekdays' => 'boolean',
        'collection_weekdays' => 'array',
        'collection_from_date' => 'date',
        'collection_to_date' => 'date',
        'collection_other_dates' => 'array',
        'child_toilet_trained' => 'boolean',
        'child_fears' => 'array',
        'child_enjoys' => 'array',
        'child_questions' => 'array',
        'is_immunised' => 'boolean',
        'immunisation_record_by_staff' => 'boolean',
        'immunisation_dates' => 'array',
        'anaphylaxis_risk' => 'boolean',
        'has_allergies' => 'boolean',
        'allergies' => 'array',
        'has_medical_conditions' => 'boolean',
        'medical_conditions' => 'array',
        'has_dietary_restrictions' => 'boolean',
        'dietary_requirements' => 'array',
        'medications' => 'array',
        'healthcare_professionals' => 'array',
        'medical_alerts' => 'array',
        'about_child_details' => 'array',
        'parent_guardian_details' => 'array',
        'getting_to_know' => 'array',
        'consent_permissions' => 'array',
        'booking_full_day' => 'boolean',
        'booking_full_day_days' => 'array',
        'booking_morning' => 'boolean',
        'booking_morning_days' => 'array',
        'booking_afternoon' => 'boolean',
        'booking_afternoon_days' => 'array',
        'booking_period_from' => 'date',
        'booking_period_to' => 'date',
        'parent_receives_text_messages' => 'boolean',
        'emergency_contact_receives_text_messages' => 'boolean',
    ];

    public function menuPlans()
    {
        return $this->hasMany(ChildMenuPlan::class);
    }

    public function progressReviews()
    {
        return $this->hasMany(ChildProgressReview::class);
    }

    public function nursery()
    {
        return $this->belongsTo(Nursery::class);
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function doctors()
    {
        return $this->hasMany(ChildDoctor::class);
    }

    public function requiredItems()
    {
        return $this->hasMany(ChildRequiredItem::class);
    }

    public function medicalAlertSummary(): array
    {
        $alerts = [];

        if ($this->anaphylaxis_risk) {
            $alerts[] = 'Anaphylaxis risk';
        }

        foreach ($this->allergies ?? [] as $allergy) {
            $name = trim((string) ($allergy['name'] ?? ''));
            if ($name !== '') {
                $alerts[] = 'Allergy: ' . $name;
            }

            if (!empty($allergy['epipen_required'])) {
                $alerts[] = 'EpiPen required';
            }

            if (!empty($allergy['emergency_treatment_required'])) {
                $alerts[] = 'Emergency allergy treatment';
            }
        }

        if (empty($this->allergies) && $this->has_allergies) {
            $alerts[] = 'Allergies or sensitivities';
        }

        foreach ($this->medical_conditions ?? [] as $condition) {
            $name = trim((string) ($condition['name'] ?? ''));
            if ($name !== '') {
                $alerts[] = 'Condition: ' . $name;
            }

            if (!empty($condition['medication_required'])) {
                $alerts[] = 'Medication required';
            }
        }

        if (empty($this->medical_conditions) && $this->has_medical_conditions) {
            $alerts[] = 'Medical condition/additional need';
        }

        $dietaryTypes = (array) data_get($this->dietary_requirements ?? [], 'types', []);
        foreach ($dietaryTypes as $dietaryType) {
            $label = trim((string) $dietaryType);
            if ($label !== '') {
                $alerts[] = 'Dietary: ' . ucfirst(str_replace('_', ' ', $label));
            }
        }

        if (empty($dietaryTypes) && $this->has_dietary_restrictions) {
            $alerts[] = 'Dietary restrictions';
        }

        foreach ($this->medications ?? [] as $medication) {
            $name = trim((string) ($medication['name'] ?? ''));
            if ($name !== '') {
                $alerts[] = 'Medication: ' . $name;
            }
        }

        $customAlert = trim((string) data_get($this->medical_alerts ?? [], 'notes', ''));
        if ($customAlert !== '') {
            $alerts[] = $customAlert;
        }

        if (empty($alerts) && trim((string) $this->medical_notes) !== '') {
            $alerts[] = 'Medical notes on profile';
        }

        return collect($alerts)
            ->map(fn ($alert) => trim((string) $alert))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    public function outingCardDoctorName(): ?string
    {
        $legacyName = trim((string) $this->doctor_name);
        if ($legacyName !== '') {
            return $legacyName;
        }

        $doctor = $this->relationLoaded('doctors')
            ? $this->doctors->first()
            : $this->doctors()->orderBy('id')->first();

        $name = trim((string) ($doctor?->name ?? ''));

        return $name !== '' ? $name : null;
    }

    public function outingCardMissingFields(): array
    {
        $permissions = $this->consent_permissions ?? [];
        $missing = [];

        if (blank($this->name)) {
            $missing[] = "Child's name";
        }
        if (blank($this->parent_address)) {
            $missing[] = 'Address';
        }
        if (blank($this->parent_phone) && blank($this->emergency_contact_phone)) {
            $missing[] = 'Telephone number';
        }
        if (!$this->date_of_birth) {
            $missing[] = 'Date of birth';
        }
        if (blank($this->outingCardDoctorName())) {
            $missing[] = 'GP name';
        }
        if (empty($permissions['emergency_medical_treatment'])) {
            $missing[] = 'Emergency medical treatment permission';
        }
        if (blank(data_get($permissions, 'signed_by'))) {
            $missing[] = 'Parent signature / signed by';
        }
        if (blank(data_get($permissions, 'signed_at'))) {
            $missing[] = 'Permission date';
        }

        return $missing;
    }

    public function outingCardIsReady(): bool
    {
        return $this->outingCardMissingFields() === [];
    }
}
