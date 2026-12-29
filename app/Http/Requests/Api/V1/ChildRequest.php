<?php

namespace App\Http\Requests\Api\V1;

/**
 * API contract for creating/updating a child. The complete profile rules (medical, consent,
 * booking, collection, required documents ...) are enforced by ChildController, which the
 * API forwards to, so they are not repeated here. Field names are the web form names; see
 * GET /api/v1/children/{id} "profile" for the full list.
 *
 * On update every field is optional: omitted fields keep their stored value.
 */
class ChildRequest extends ApiRequest
{
    public const BOOLEAN_FIELDS = [
        'invite_parent_app', 'allow_parent_edit', 'parent_is_emergency_contact', 'collection_use_weekdays',
        'child_toilet_trained', 'is_immunised', 'immunisation_record_by_staff', 'anaphylaxis_risk', 'has_allergies',
        'has_medical_conditions', 'has_dietary_restrictions', 'parent_receives_text_messages',
        'emergency_contact_receives_text_messages', 'booking_full_day', 'booking_morning', 'booking_afternoon',
    ];

    protected function prepareForValidation(): void
    {
        $this->normaliseBooleans(self::BOOLEAN_FIELDS);
    }

    public function rules(): array
    {
        $required = $this->isMethod('POST') ? 'required' : 'sometimes';

        return [
            'room_id' => [$required, 'integer', $this->roomRule()],
            'name' => [$required, 'string', 'max:255'],
            // Section 7: date of birth is required, as on the website.
            'date_of_birth' => [$required, 'date', 'before_or_equal:today'],
            'parent_email' => ['nullable', 'email', 'max:255'],
            'parent_receives_text_messages' => ['nullable', 'boolean'],
            'emergency_contact_receives_text_messages' => ['nullable', 'boolean'],
            'photo' => ['nullable', 'file', 'max:10240'],
            'collection_photo' => ['nullable', 'file', 'max:10240'],
            'immunisation_record_upload' => ['nullable', 'file', 'max:10240'],
            'doctors' => ['nullable', 'array'],
            'required_items' => ['nullable', 'array'],
            'required_primary' => ['nullable', 'array'],
        ];
    }
}
