<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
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

    /** A child a parent registered through the nursery's registration link, waiting for staff approval. */
    public const REGISTRATION_PENDING = 'pending';

    /**
     * Children waiting for approval are hidden everywhere (registers, ratios, invoices, reports, the app)
     * until staff approve them. Use pendingRegistrations() / withoutGlobalScope('registered') to reach them.
     */
    protected static function booted(): void
    {
        static::addGlobalScope('registered', function (Builder $builder) {
            $builder->whereNull($builder->qualifyColumn('registration_status'));
        });
    }

    public static function pendingRegistrations(): Builder
    {
        return static::withoutGlobalScope('registered')->where('registration_status', self::REGISTRATION_PENDING);
    }

    public function isPendingRegistration(): bool
    {
        return $this->registration_status === self::REGISTRATION_PENDING;
    }

    protected $casts = [
    'registered_at' => 'datetime',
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

    /** Section 7: names are capitalised when saved ("moishi marelus" -> "Moishi Marelus"). */
    public function setNameAttribute($value): void
    {
        $this->attributes['name'] = \App\Support\PersonName::tidy($value);
    }

    public function setParentNameAttribute($value): void
    {
        $this->attributes['parent_name'] = \App\Support\PersonName::tidy($value);
    }

    public function setEmergencyContactNameAttribute($value): void
    {
        $this->attributes['emergency_contact_name'] = \App\Support\PersonName::tidy($value);
    }

    public function setCollectionNameAttribute($value): void
    {
        $this->attributes['collection_name'] = \App\Support\PersonName::tidy($value);
    }

    /** Section 7: two-letter initials for when there is no photo ("Moishi Marelus" -> "MM"). */
    public function getInitialsAttribute(): string
    {
        return \App\Support\PersonName::initials($this->name);
    }

    /**
     * Section 7: the photo address, or null when there is no proper photo (none saved, or the
     * saved file is missing), so the page shows the initials instead of a broken image.
     */
    public function photoUrl(): ?string
    {
        $path = trim((string) $this->photo_path);
        if ($path === '') {
            return null;
        }

        if (\App\Support\Uploads::normalize($path) !== null && \App\Support\Uploads::path($path) === null) {
            return null;
        }

        return \App\Support\Uploads::url($path);
    }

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

    /** Parent accounts (role "parent") that can see this child in the family area. */
    public function parents()
    {
        return $this->belongsToMany(User::class, 'child_parent')->withTimestamps();
    }

    /** Direct Debit mandates (GoCardless) the parents set up for this child's fees. */
    public function directDebitMandates()
    {
        return $this->hasMany(DirectDebitMandate::class);
    }

    public function activeMandate(): ?DirectDebitMandate
    {
        return $this->directDebitMandates()->whereIn('status', ['active', 'submitted', 'pending_submission'])->whereNotNull('mandate_id')->latest()->first();
    }

    public function parentInvitations()
    {
        return $this->hasMany(ParentInvitation::class);
    }

    public function parentMessages()
    {
        return $this->hasMany(ParentMessage::class);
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

    /** Mother / father / guardian mobiles: their "receives text messages" flag lives in parent_guardian_details. */
    public const GUARDIAN_TEXT_CONTACTS = ['mother' => 'Mother', 'father' => 'Father', 'guardian' => 'Guardian'];

    /** Whether a mother / father / guardian mobile receives texts. Not answered yet counts as yes. */
    public function guardianReceivesTexts(string $who): bool
    {
        return (string) data_get($this->parent_guardian_details ?? [], $who . '_receives_text_messages', '1') !== '0';
    }

    /**
     * Every parent / guardian contact with a phone number and whether it receives text messages:
     * [type, relationship, name, phone, receives_texts].
     */
    public function textContacts(): array
    {
        $guardians = $this->parent_guardian_details ?? [];
        $contacts = [
            ['type' => 'parent', 'relationship' => $this->parent_relationship ? ucfirst($this->parent_relationship) : 'Parent', 'name' => $this->parent_name, 'phone' => $this->parent_phone, 'receives_texts' => (bool) $this->parent_receives_text_messages],
        ];
        foreach (self::GUARDIAN_TEXT_CONTACTS as $who => $label) {
            $contacts[] = ['type' => $who, 'relationship' => $label, 'name' => data_get($guardians, $who . '_name'), 'phone' => data_get($guardians, $who . '_mobile'), 'receives_texts' => $this->guardianReceivesTexts($who)];
        }
        $contacts[] = ['type' => 'emergency', 'relationship' => 'Emergency contact', 'name' => $this->emergency_contact_name, 'phone' => $this->emergency_contact_phone, 'receives_texts' => (bool) $this->emergency_contact_receives_text_messages];

        return array_values(array_filter($contacts, fn ($contact) => filled($contact['phone'])));
    }

    /** Children with at least one contact (with a phone) marked as not receiving text messages. */
    public function scopeWithNoTextContact($query)
    {
        return $query->where(function ($contacts) {
            $contacts
                ->where(fn ($parent) => $parent->whereNotNull('parent_phone')->where('parent_phone', '<>', '')->where('parent_receives_text_messages', false))
                ->orWhere(fn ($emergency) => $emergency->whereNotNull('emergency_contact_phone')->where('emergency_contact_phone', '<>', '')->where('emergency_contact_receives_text_messages', false));
            foreach (array_keys(self::GUARDIAN_TEXT_CONTACTS) as $who) {
                $contacts->orWhere(fn ($guardian) => $guardian
                    ->where('parent_guardian_details->' . $who . '_receives_text_messages', '0')
                    ->whereNotNull('parent_guardian_details->' . $who . '_mobile')
                    ->where('parent_guardian_details->' . $who . '_mobile', '<>', ''));
            }
        });
    }

    /** The contacts above marked as not receiving text messages (to send to the printer instead). */
    public function noTextContacts(): array
    {
        return array_values(array_filter($this->textContacts(), fn ($contact) => !$contact['receives_texts']));
    }
}
