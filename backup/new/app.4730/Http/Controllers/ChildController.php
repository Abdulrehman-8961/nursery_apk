<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\ChildRequiredItem;
use App\Models\Country;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ChildController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if (!$nursery) {
            return redirect()->route('nurseries.create');
        }

        $children = Child::where('nursery_id', $nursery->id)
            ->with('room')
            ->orderBy('name')
            ->get();

        return view('children.index', compact('nursery', 'children'));
    }

    public function create()
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if (!$nursery) {
            return redirect()->route('nurseries.create');
        }

        $rooms = Room::where('nursery_id', $nursery->id)->orderBy('name')->get();

        // ✅ Sirf name aur phonecode
    $countries = Country::orderBy('nicename')->get(['nicename', 'phonecode']);

        return view('children.create', compact('nursery', 'rooms','countries'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if (!$nursery) {
            return redirect()->route('nurseries.create');
        }

        $validated = $request->validate([
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'name' => ['required', 'string', 'max:255'],
            'photo' => ['nullable', 'image_or_heic', 'max:10240'],
            'date_of_birth' => ['nullable', 'date'],
            'country_of_birth' => ['nullable', 'string', 'max:255'],
            'gender' => ['nullable', 'string', 'max:20'],
            'chick_other_id' => ['nullable', 'string', 'max:255'],
            'chick_other_id_start' => ['nullable', 'date'],
            'chick_other_id_end' => ['nullable', 'date', 'after_or_equal:chick_other_id_start'],
            'remind_chick_expiry' => ['nullable', 'boolean'],
            'first_language' => ['nullable', 'string', 'max:255'],
            'second_language' => ['nullable', 'string', 'max:255'],
            'parent_title' => ['nullable', 'string', 'max:100'],
            'parent_relationship' => ['nullable', 'string', 'max:100'],
            'invite_parent_app' => ['nullable', 'boolean'],
            'allow_parent_edit' => ['nullable', 'boolean'],
            'parent_is_emergency_contact' => ['nullable', 'boolean'],
            'collection_name' => ['nullable', 'string', 'max:255'],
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
            'parent_name' => ['nullable', 'string', 'max:255'],
            'parent_email' => ['nullable', 'email', 'max:255'],
            'parent_phone' => ['nullable', 'string', 'max:50'],
            'emergency_contact_name' => ['nullable', 'string', 'max:255'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:50'],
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
        ]);

        $room = Room::where('id', $validated['room_id'])
            ->where('nursery_id', $nursery->id)
            ->first();

        if (!$room) {
            return redirect()->back()->withErrors(['room_id' => 'Please select a valid room.'])->withInput();
        }

        $photoPath = null;
        if ($request->hasFile('photo')) {
            $photoPath = $this->storeUpload($request->file('photo'), 'child-photos');
        }

        $collectionPhotoPath = null;
        if ($request->hasFile('collection_photo')) {
            $collectionPhotoPath = $this->storeUpload($request->file('collection_photo'), 'collection-photos');
        }

        $collectionOtherDates = $this->normalizeSingleDate($validated['collection_other_date'] ?? null);

        $childQuestions = $this->normalizeQuestions($validated['child_questions'] ?? []);

         // ✅ Combine prefix and phone number for saving
    $fullParentPhone = null;
    if ($request->parent_phone) {
        $prefix = $request->parent_phone_prefix ?? '+92';
        $number = ltrim($request->parent_phone, '+ '); // Remove any extra + or spaces
        // Remove prefix from number if it exists
        if (strpos($number, ltrim($prefix, '+')) === 0) {
            $number = substr($number, strlen(ltrim($prefix, '+')));
        }
        $fullParentPhone = $prefix . $number;
    }
    
 // In store() method - replace the emergency phone combine part
$fullEmergencyPhone = null;
if ($request->emergency_contact_phone) {
    $prefix = $request->emergency_contact_phone_prefix ?? '+92';
    // Remove any spaces first
    $number = preg_replace('/\s/', '', $request->emergency_contact_phone);
    // Remove any + sign
    $number = ltrim($number, '+');
    // Remove prefix from number if it exists
    if (strpos($number, ltrim($prefix, '+')) === 0) {
        $number = substr($number, strlen(ltrim($prefix, '+')));
    }
    $fullEmergencyPhone = $prefix . $number;  // No space
}

        $child = Child::create([
            'nursery_id' => $nursery->id,
            'room_id' => $room->id,
            'name' => $validated['name'],
            'photo_path' => $photoPath,
            'date_of_birth' => $validated['date_of_birth'] ?? null,
            'country_of_birth' => $validated['country_of_birth'] ?? null,
            'gender' => $validated['gender'] ?? null,
            'chick_other_id' => $validated['chick_other_id'] ?? null,
            'chick_other_id_start' => $validated['chick_other_id_start'] ?? null,
            'chick_other_id_end' => $validated['chick_other_id_end'] ?? null,
            'remind_chick_expiry' => !empty($validated['remind_chick_expiry']),
            'first_language' => $validated['first_language'] ?? null,
            'second_language' => $validated['second_language'] ?? null,
            'parent_title' => $validated['parent_title'] ?? null,
            'parent_relationship' => $validated['parent_relationship'] ?? null,
            'invite_parent_app' => !empty($validated['invite_parent_app']),
            'allow_parent_edit' => !empty($validated['allow_parent_edit']),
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
            'child_fears' => $validated['child_fears'] ?? [],
            'child_enjoys' => $validated['child_enjoys'] ?? [],
            'child_questions' => $childQuestions,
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
            'parent_phone' => $fullParentPhone,
            'emergency_contact_name' => $validated['emergency_contact_name'] ?? null,
            'emergency_contact_phone' => $fullEmergencyPhone,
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
        ]);

        $this->syncRequiredItems($child, $request, $validated);

        $this->syncDoctors($child, $validated['doctors'] ?? []);

        return redirect()->route('children.index')->with('status', 'Child added.');
    }

    public function edit(Child $child)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if (!$nursery) {
            return redirect()->route('nurseries.create');
        }

        if ($child->nursery_id !== $nursery->id) {
            abort(403);
        }

        $rooms = Room::where('nursery_id', $nursery->id)->orderBy('name')->get();
        $child->load('doctors', 'requiredItems.files');

         
    $countries = Country::orderBy('nicename')->get(['nicename', 'phonecode']);

        return view('children.edit', compact('nursery', 'rooms', 'child','countries'));
    }

    public function update(Request $request, Child $child)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if (!$nursery) {
            return redirect()->route('nurseries.create');
        }

        if ($child->nursery_id !== $nursery->id) {
            abort(403);
        }

        $validated = $request->validate([
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'name' => ['required', 'string', 'max:255'],
            'photo' => ['nullable', 'image_or_heic', 'max:10240'],
            'date_of_birth' => ['nullable', 'date'],
            'country_of_birth' => ['nullable', 'string', 'max:255'],
            'gender' => ['nullable', 'string', 'max:20'],
            'chick_other_id' => ['nullable', 'string', 'max:255'],
            'chick_other_id_start' => ['nullable', 'date'],
            'chick_other_id_end' => ['nullable', 'date', 'after_or_equal:chick_other_id_start'],
            'remind_chick_expiry' => ['nullable', 'boolean'],
            'first_language' => ['nullable', 'string', 'max:255'],
            'second_language' => ['nullable', 'string', 'max:255'],
            'parent_title' => ['nullable', 'string', 'max:100'],
            'parent_relationship' => ['nullable', 'string', 'max:100'],
            'invite_parent_app' => ['nullable', 'boolean'],
            'allow_parent_edit' => ['nullable', 'boolean'],
            'parent_is_emergency_contact' => ['nullable', 'boolean'],
            'collection_name' => ['nullable', 'string', 'max:255'],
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
            'parent_name' => ['nullable', 'string', 'max:255'],
            'parent_email' => ['nullable', 'email', 'max:255'],
            'parent_phone' => ['nullable', 'string', 'max:50'],
            'emergency_contact_name' => ['nullable', 'string', 'max:255'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:50'],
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
           
        ]);

        $room = Room::where('id', $validated['room_id'])
            ->where('nursery_id', $nursery->id)
            ->first();

        if (!$room) {
            return redirect()->back()->withErrors(['room_id' => 'Please select a valid room.'])->withInput();
        }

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

   // ✅ FIX: Phone number combine WITHOUT space
    $parentPhone = null;
    if ($request->parent_phone_prefix && $request->parent_phone) {
        // Sirf digits lein (prefix already separate hai)
        $cleanNumber = preg_replace('/[^\d]/', '', $request->parent_phone);
        $parentPhone = $request->parent_phone_prefix . $cleanNumber;  // +923106898261
    } elseif ($request->parent_phone) {
        // Agar sirf number aya ho to pehle se saved value use karo
        $parentPhone = $request->parent_phone;
    }
    
    // ✅ FIX: Emergency phone combine WITHOUT space
    $emergencyPhone = null;
    if ($request->emergency_contact_phone_prefix && $request->emergency_contact_phone) {
        // Sirf digits lein
        $cleanNumber = preg_replace('/[^\d]/', '', $request->emergency_contact_phone);
        $emergencyPhone = $request->emergency_contact_phone_prefix . $cleanNumber; 
    } elseif ($request->emergency_contact_phone) {
        // Agar sirf number aya ho to pehle se saved value use karo
        $emergencyPhone = $request->emergency_contact_phone;
    }

        $child->update([
            'room_id' => $room->id,
            'name' => $validated['name'],
            'photo_path' => $photoPath,
            'date_of_birth' => $validated['date_of_birth'] ?? null,
            'country_of_birth' => $validated['country_of_birth'] ?? null,
            'gender' => $validated['gender'] ?? null,
            'chick_other_id' => $validated['chick_other_id'] ?? null,
            'chick_other_id_start' => $validated['chick_other_id_start'] ?? null,
            'chick_other_id_end' => $validated['chick_other_id_end'] ?? null,
            'remind_chick_expiry' => !empty($validated['remind_chick_expiry']),
            'first_language' => $validated['first_language'] ?? null,
            'second_language' => $validated['second_language'] ?? null,
            'parent_title' => $validated['parent_title'] ?? null,
            'parent_relationship' => $validated['parent_relationship'] ?? null,
            'invite_parent_app' => !empty($validated['invite_parent_app']),
            'allow_parent_edit' => !empty($validated['allow_parent_edit']),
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
            'child_fears' => $validated['child_fears'] ?? [],
            'child_enjoys' => $validated['child_enjoys'] ?? [],
            'child_questions' => $childQuestions,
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
            'parent_phone' => $parentPhone,
            'emergency_contact_name' => $validated['emergency_contact_name'] ?? null,
            'emergency_contact_phone' => $emergencyPhone,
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
            'parent_phone_prefix' => $request->parent_phone_prefix,
            'emergency_contact_phone_prefix' => $request->emergency_contact_phone_prefix,
        ]);

        $this->syncRequiredItems($child, $request, $validated);

        $this->syncDoctors($child, $validated['doctors'] ?? []);

        return redirect()->route('children.index')->with('status', 'Child updated.');
    }

    public function destroy(Child $child)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if (!$nursery) {
            return redirect()->route('nurseries.create');
        }

        if ($child->nursery_id !== $nursery->id) {
            abort(403);
        }

        if ($child->photo_path) {
            $this->deleteUpload($child->photo_path);
        }

        if ($child->collection_photo_path) {
            $this->deleteUpload($child->collection_photo_path);
        }

        $child->requiredItems()->get()->each(function ($item) {
            $item->files()->get()->each(function ($file) {
                if ($file->file_path) {
                    $this->deleteUpload($file->file_path);
                }
            });
            $item->files()->delete();
        });
        $child->requiredItems()->delete();

        $child->doctors()->delete();

        $child->delete();

        return redirect()->route('children.index')->with('status', 'Child removed.');
    }

    private function resolveNursery($user)
    {
        if (!$user || !in_array($user->role, ['nursery', 'staff'], true)) {
            abort(403);
        }

        $nursery = $user->nursery ?? $user->ownedNursery;

        if ($nursery && !$user->nursery_id) {
            $user->nursery_id = $nursery->id;
            $user->save();
        }

        return $nursery;
    }

    private function normalizeSingleDate(?string $value): array
    {
        if (!$value) {
            return [];
        }

        return [$value];
    }

    private function normalizeQuestions(array $questions): array
    {
        $normalized = [];
        foreach ($questions as $question) {
            $label = trim((string) ($question['label'] ?? ''));
            $answer = trim((string) ($question['answer'] ?? ''));
            if ($label === '' && $answer === '') {
                continue;
            }
            $normalized[] = [
                'label' => $label,
                'answer' => $answer,
            ];
        }

        return $normalized;
    }

    private function syncDoctors(Child $child, array $doctors): void
    {
        $child->doctors()->delete();

        $records = [];
        foreach ($doctors as $doctor) {
            $name = trim((string) ($doctor['name'] ?? ''));
            $phone = trim((string) ($doctor['phone'] ?? ''));
            $address = trim((string) ($doctor['address'] ?? ''));

            if ($name === '' && $phone === '' && $address === '') {
                continue;
            }

            $records[] = [
                'name' => $name,
                'phone' => $phone,
                'address' => $address,
            ];
        }

        if (!empty($records)) {
            $child->doctors()->createMany($records);
        }
    }

    private function syncRequiredItems(Child $child, Request $request, array $validated): void
    {
        $primaryFiles = $request->file('required_primary', []);
        if (!empty($primaryFiles)) {
            $primaryItem = $child->requiredItems()->firstOrCreate(
                ['is_primary' => true],
                ['name' => "Child's passport or birth certificate"]
            );

            foreach ($primaryFiles as $file) {
                $path = $this->storeUpload($file, 'required-items');
                $primaryItem->files()->create([
                    'file_path' => $path,
                    'original_name' => $file->getClientOriginalName(),
                ]);
            }
        }

        $items = $validated['required_items'] ?? [];
        foreach ($items as $index => $item) {
            $name = trim((string) ($item['name'] ?? ''));
            $files = $request->file("required_items.$index.files", []);
            $itemId = $item['id'] ?? null;

            if ($name === '' && empty($files) && !$itemId) {
                continue;
            }

            if ($itemId) {
                $requiredItem = $child->requiredItems()->where('id', $itemId)->first();
                if (!$requiredItem) {
                    continue;
                }
                if ($name !== '') {
                    $requiredItem->update(['name' => $name]);
                }
            } else {
                $requiredItem = $child->requiredItems()->create([
                    'name' => $name,
                    'is_primary' => false,
                ]);
            }

            foreach ($files as $file) {
                $path = $this->storeUpload($file, 'required-items');
                $requiredItem->files()->create([
                    'file_path' => $path,
                    'original_name' => $file->getClientOriginalName(),
                ]);
            }
        }
    }

    private function storeUpload($file, string $folder): string
    {
        $destination = public_path('uploads/' . $folder);
        if (!is_dir($destination)) {
            mkdir($destination, 0755, true);
        }
        $filename = uniqid('child_', true) . '.' . $file->getClientOriginalExtension();
        $file->move($destination, $filename);
        return 'uploads/' . $folder . '/' . $filename;
    }

    private function deleteUpload(?string $path): void
    {
        if (!$path) {
            return;
        }
        $fullPath = public_path($path);
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }
}
