<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\ChildController as WebChildController;
use App\Http\Requests\Api\V1\ChildRequest;
use App\Http\Requests\Api\V1\ListRequest;
use App\Http\Resources\V1\ChildDetailResource;
use App\Http\Resources\V1\ChildResource;
use App\Models\Child;
use App\Models\ChildRequiredItemFile;
use App\Support\Api\ApiResponse;
use App\Support\Api\CurrentNursery;

class ChildController extends ApiController
{
    public function form(\Illuminate\Http\Request $request)
    {
        $request->validate(['id' => ['nullable', 'integer']]);
        $child = $request->integer('id') ? Child::where('nursery_id', $this->nursery()->id)->findOrFail($request->integer('id')) : null;
        // A new child opens the website's short "Add child" form (contacts receive texts by default).
        $values = $child ? $this->formDefaults($child) : [
            'parent_receives_text_messages' => true, 'emergency_contact_receives_text_messages' => true,
            'parent_phone_prefix' => '+44', 'emergency_contact_phone_prefix' => '+44',
        ];
        // Mother / father / guardian "receives text messages": not answered yet shows as Yes.
        $values['parent_guardian_details'] = (array) ($values['parent_guardian_details'] ?? []);
        foreach (array_keys(Child::GUARDIAN_TEXT_CONTACTS) as $who) {
            $values['parent_guardian_details'][$who . '_receives_text_messages'] = $child ? $child->guardianReceivesTexts($who) : true;
        }
        if ($child) {
            // Files already uploaded, shown with View / Download like the website's attachment boxes.
            $storedFiles = fn ($item) => collect($item->file_path ? [['id' => null, 'name' => basename($item->file_path), 'url' => \App\Support\Api\PublicFile::url($item->file_path)]] : [])
                ->merge($item->files->map(fn ($file) => ['id' => $file->id, 'name' => $file->original_name ?: basename($file->file_path), 'url' => null]))
                ->values()->all();
            $requiredItems = $child->requiredItems()->with('files')->get();
            $primary = $requiredItems->firstWhere('is_primary', true);
            $values['required_primary_files'] = $primary ? $storedFiles($primary) : [];
            $values['required_items'] = $requiredItems->where('is_primary', false)->values()
                ->map(fn ($item) => ['id' => $item->id, 'name' => $item->name, 'stored_files' => $storedFiles($item)])->all();
            $values['collection_photo_url'] = \App\Support\Api\PublicFile::url($child->collection_photo_path);
            $values['immunisation_record_url'] = \App\Support\Api\PublicFile::url($child->immunisation_record_path);
            foreach (['allergies' => 'action_plan', 'medical_conditions' => 'emergency_care_plan'] as $section => $fileKey) {
                $values[$section] = array_map(fn ($row) => $row + [$fileKey . '_url' => \App\Support\Api\PublicFile::url($row[$fileKey . '_path'] ?? null)], $values[$section] ?? []);
            }
        }
        return ApiResponse::success([
            'title' => 'Child profile',
            'fields' => $child ? \App\Support\Api\ChildProfileForm::fields($this->nursery()) : \App\Support\Api\ChildProfileForm::createFields($this->nursery()),
            'values' => $values, 'can_create' => true, 'photo_url' => $child ? \App\Support\Api\PublicFile::url($child->photo_path) : null,
        ]);
    }

    /**
     * The website's Children > "Contacts not receiving texts": one row per parent / guardian
     * contact marked No. PDF / CSV: GET /exports/no-text-contacts.pdf|.csv
     */
    public function noTextContacts()
    {
        return ApiResponse::success([
            'contacts' => app(WebChildController::class)->noTextContactRows($this->nursery()),
        ]);
    }

    /** Web form fields stored in a column of the same name. */
    private const SCALAR_FIELDS = [
        'room_id', 'name', 'date_of_birth', 'country_of_birth', 'gender', 'first_language', 'second_language',
        'parent_title', 'parent_relationship', 'invite_parent_app', 'allow_parent_edit', 'parent_is_emergency_contact',
        'collection_name', 'collection_relationship', 'collection_phone', 'collection_address', 'collection_use_weekdays',
        'collection_weekdays', 'collection_from_date', 'collection_to_date', 'collection_notes', 'child_toilet_trained',
        'child_fears', 'child_enjoys', 'child_questions', 'child_additional_info', 'is_immunised',
        'immunisation_record_by_staff', 'anaphylaxis_risk', 'has_allergies', 'has_medical_conditions',
        'has_dietary_restrictions', 'medical_notes', 'parent_name', 'parent_email', 'parent_receives_text_messages',
        'emergency_contact_name', 'emergency_contact_receives_text_messages', 'parent_address', 'booking_full_day',
        'booking_full_day_days', 'booking_morning', 'booking_morning_days', 'booking_afternoon', 'booking_afternoon_days',
        'booking_period_from', 'booking_period_to', 'age', 'about_child_details', 'parent_guardian_details',
        'getting_to_know', 'consent_permissions', 'immunisation_dates', 'allergies', 'medical_conditions',
        'dietary_requirements', 'medications', 'healthcare_professionals', 'medical_alerts',
    ];

    /**
     * Query: search, room_id, page, per_page.
     */
    public function index(ListRequest $request)
    {
        $filters = $request->validated() + $request->validate(['text_message_status' => ['nullable', 'in:all,opted_out']]);

        // The website's "Not receiving text messages" filter: a contact with a phone who opted out.
        $optedOut = fn ($query) => $query->withNoTextContact();

        $children = Child::query()
            ->with('room:id,name')
            ->where('nursery_id', $this->nursery()->id)
            ->when($filters['room_id'] ?? null, fn ($query, $roomId) => $query->where('room_id', $roomId))
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where('name', 'like', '%' . trim($search) . '%'))
            ->when(($filters['text_message_status'] ?? null) === 'opted_out', $optedOut)
            ->orderBy('name')
            ->paginate($request->perPage(50));

        // The count on the website's "Text-message flags (N)" button.
        $flagged = $optedOut(Child::query()->where('nursery_id', $this->nursery()->id))->count();

        return ApiResponse::list($children, ChildResource::class, extra: ['flagged_text_message_contacts' => $flagged]);
    }

    public function show(Child $child)
    {
        CurrentNursery::ensureOwns($child);

        return ApiResponse::success(new ChildDetailResource($this->loadDetail($child)));
    }

    /**
     * Accepts every ChildController form field (JSON or multipart: photo, collection_photo,
     * immunisation_record_upload, required_primary[], required_items[n][files][]).
     */
    public function store(ChildRequest $request)
    {
        $input = array_merge([
            'parent_receives_text_messages' => 0,
            'emergency_contact_receives_text_messages' => 0,
        ], $request->except('_method'));
        $input = $this->guardianTextFlags($input);

        $result = $this->forwarder()->call(WebChildController::class, 'store', $input, $request->allFiles());
        $childId = $this->redirectedId($result, 'children');

        $child = $childId
            ? Child::findOrFail($childId)
            : Child::where('nursery_id', $this->nursery()->id)->latest('id')->firstOrFail();

        return ApiResponse::created(new ChildDetailResource($this->loadDetail($child)), 'Child added.');
    }

    /**
     * Partial update: omitted fields keep their stored values. Send multipart as POST with _method=PUT.
     */
    public function update(ChildRequest $request, Child $child)
    {
        CurrentNursery::ensureOwns($child);

        $input = $this->guardianTextFlags(array_merge($this->formDefaults($child), $request->except('_method')));

        $this->forwarder()->call(WebChildController::class, 'update', $input, $request->allFiles(), [$child]);

        return ApiResponse::success(new ChildDetailResource($this->loadDetail($child->fresh())), 'Child updated.');
    }

    public function destroy(Child $child)
    {
        CurrentNursery::ensureOwns($child);

        $this->forwarder()->call(WebChildController::class, 'destroy', [], [], [$child], [], 'DELETE');

        return ApiResponse::success(null, 'Child deleted.');
    }

    /**
     * Streams a required document (ID, birth certificate ...). Not wrapped in the JSON envelope.
     */
    public function downloadRequiredFile(ChildRequiredItemFile $file)
    {
        $file->loadMissing('requiredItem.child');
        abort_unless($file->requiredItem?->child && (int) $file->requiredItem->child->nursery_id === $this->nursery()->id, 404);

        return $this->forwarder()->call(WebChildController::class, 'downloadRequiredFile', [], [], [$file], [], 'GET')->response;
    }

    /** The app's Yes / No switches for mother / father / guardian texts, in the website's "1" / "0" form. */
    private function guardianTextFlags(array $input): array
    {
        foreach (array_keys(Child::GUARDIAN_TEXT_CONTACTS) as $who) {
            $key = $who . '_receives_text_messages';
            if (is_array($input['parent_guardian_details'] ?? null) && array_key_exists($key, $input['parent_guardian_details'])) {
                $value = $input['parent_guardian_details'][$key];
                $input['parent_guardian_details'][$key] = filter_var($value, FILTER_VALIDATE_BOOLEAN) || $value === 1 ? '1' : '0';
            }
        }

        return $input;
    }

    private function loadDetail(Child $child): Child
    {
        return $child->load(['room:id,name', 'doctors', 'requiredItems.files']);
    }

    /**
     * The stored profile in ChildController form-field format, so a partial API update does not
     * blank fields the web form would otherwise treat as cleared.
     */
    private function formDefaults(Child $child): array
    {
        $defaults = collect($child->only(self::SCALAR_FIELDS))
            ->map(function ($value) {
                if ($value instanceof \DateTimeInterface) {
                    return $value->format('Y-m-d');
                }

                return is_bool($value) ? (int) $value : $value;
            })
            ->all();

        $defaults['collection_other_date'] = collect($child->collection_other_dates ?? [])->first();
        $defaults['doctors'] = $child->doctors()->get(['name', 'phone', 'address'])->toArray();

        // Phones are stored with the prefix already applied; split them again so the web
        // controller's "prefix + digits" logic reproduces the same value.
        foreach (['parent_phone' => 'parent_phone_prefix', 'emergency_contact_phone' => 'emergency_contact_phone_prefix'] as $phoneKey => $prefixKey) {
            $phone = (string) $child->{$phoneKey};
            $prefix = (string) $child->{$prefixKey};
            $defaults[$prefixKey] = $prefix !== '' ? $prefix : null;
            $defaults[$phoneKey] = $prefix !== '' && str_starts_with($phone, $prefix) ? substr($phone, strlen($prefix)) : ($phone ?: null);
        }

        return $defaults;
    }
}
