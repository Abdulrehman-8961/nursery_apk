<?php

namespace App\Http\Controllers;

use App\Support\Uploads;
use App\Support\HandlesUploads;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\Child;
use App\Models\ChildRequiredItem;
use App\Models\ChildRequiredItemFile;
use App\Models\Country;
use App\Models\Room;
use App\Models\StaffActionLog;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ChildController extends Controller
{
    use HandlesUploads;

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if (!$nursery) {
            return redirect()->route('nurseries.create');
        }

        $baseQuery = Child::where('nursery_id', $nursery->id);
        $flaggedTextMessageContactsCount = $this->applyChildListFilters(
            clone $baseQuery,
            'opted_out'
        )->count();
        $textMessageStatus = $this->textMessageStatus($request);
        $noTextContactsCount = count($this->noTextContactRows($nursery));

        $children = $this->applyChildListFilters($baseQuery, $textMessageStatus)
            ->with('room')
            ->orderBy('name')
            ->get();

        $availableColumns = $this->childListColumns();
        $selectedColumns = $this->selectedChildListColumns($request);
        $blankColumns = $this->blankChildListColumns($request);

        return view('children.index', compact(
            'nursery',
            'children',
            'availableColumns',
            'selectedColumns',
            'blankColumns',
            'textMessageStatus',
            'flaggedTextMessageContactsCount',
            'noTextContactsCount'
        ));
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

        $child = new Child([
            'parent_phone_prefix' => '+44',
            'emergency_contact_phone_prefix' => '+44',
            'parent_receives_text_messages' => true,
            'emergency_contact_receives_text_messages' => true,
        ]);

        return view('children.create', compact('nursery', 'rooms', 'countries', 'child'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if (!$nursery) {
            return redirect()->route('nurseries.create');
        }

        $validated = $request->validate(array_merge([
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'name' => ['required', 'string', 'max:255'],
            'photo' => ['nullable', 'image_or_heic', 'max:10240'],
            // Section 7: required, so checks such as the 27-month check can run.
            'date_of_birth' => ['required', 'date', 'before_or_equal:today'],
            'country_of_birth' => ['nullable', 'string', 'max:255'],
            'gender' => ['nullable', 'string', 'max:20'],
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
            'parent_receives_text_messages' => ['required', 'boolean'],
            'emergency_contact_name' => ['nullable', 'string', 'max:255'],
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
        $phaseTwoProfile = $this->phaseTwoChildProfileData($request, $validated);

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
            'parent_receives_text_messages' => (bool) $validated['parent_receives_text_messages'],
            'emergency_contact_name' => $validated['emergency_contact_name'] ?? null,
            'emergency_contact_phone' => $fullEmergencyPhone,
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
            ...$phaseTwoProfile,
        ]);

        $this->syncRequiredItems($child, $request, $validated);

        $this->syncDoctors($child, $validated['doctors'] ?? []);

        if ($child->allow_parent_edit) {
            $this->ensureParentFormToken($child);
        }

        return redirect()->route('children.edit', $child)->with('status', 'Child added. Complete the full profile or share the parent enrolment link.');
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

        $validated = $request->validate(array_merge([
            'room_id' => ['required', 'integer', 'exists:rooms,id'],
            'name' => ['required', 'string', 'max:255'],
            'photo' => ['nullable', 'image_or_heic', 'max:10240'],
            // Section 7: required, so checks such as the 27-month check can run.
            'date_of_birth' => ['required', 'date', 'before_or_equal:today'],
            'country_of_birth' => ['nullable', 'string', 'max:255'],
            'gender' => ['nullable', 'string', 'max:20'],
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
            'parent_receives_text_messages' => ['required', 'boolean'],
            'emergency_contact_name' => ['nullable', 'string', 'max:255'],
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
        $phaseTwoProfile = $this->phaseTwoChildProfileData($request, $validated, $child);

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
            'child_fears' => $request->has('child_fears') ? ($validated['child_fears'] ?? []) : ($child->child_fears ?? []),
            'child_enjoys' => $request->has('child_enjoys') ? ($validated['child_enjoys'] ?? []) : ($child->child_enjoys ?? []),
            'child_questions' => $request->has('child_questions') ? $childQuestions : ($child->child_questions ?? []),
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
            'parent_receives_text_messages' => (bool) $validated['parent_receives_text_messages'],
            'emergency_contact_name' => $validated['emergency_contact_name'] ?? null,
            'emergency_contact_phone' => $emergencyPhone,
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
            'parent_phone_prefix' => $request->parent_phone_prefix,
            'emergency_contact_phone_prefix' => $request->emergency_contact_phone_prefix,
            ...$phaseTwoProfile,
        ]);

        $this->syncRequiredItems($child, $request, $validated);

        $this->syncDoctors($child, $validated['doctors'] ?? []);

        if ($child->allow_parent_edit) {
            $this->ensureParentFormToken($child);
        }

        return redirect()->route('children.edit', $child)->with('status', 'Child updated.');
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if (!$nursery) {
            abort(404);
        }

        $children = $this->applyChildListFilters(
            Child::where('nursery_id', $nursery->id),
            $this->textMessageStatus($request)
        )
            ->with('room')
            ->orderBy('name')
            ->get();

        $selectedColumns = $this->selectedChildListColumns($request);
        $blankColumns = $this->blankChildListColumns($request);
        $filename = Str::slug($nursery->name ?: 'nursery') . '-list-of-children.csv';

        return response()->streamDownload(function () use ($children, $selectedColumns, $blankColumns) {
            $out = fopen('php://output', 'w');
            fputcsv($out, array_merge(
                collect($selectedColumns)->map(fn ($key) => $this->childListColumns()[$key] ?? Str::headline($key))->all(),
                $blankColumns
            ));

            foreach ($children as $child) {
                $row = [];
                foreach ($selectedColumns as $key) {
                    $row[] = $this->childListColumnValue($child, $key);
                }
                foreach ($blankColumns as $unused) {
                    $row[] = '';
                }
                fputcsv($out, $row);
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function exportPdf(Request $request)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if (!$nursery) {
            abort(404);
        }

        $textMessageStatus = $this->textMessageStatus($request);
        $children = $this->applyChildListFilters(
            Child::where('nursery_id', $nursery->id),
            $textMessageStatus
        )
            ->with('room')
            ->orderBy('name')
            ->get();

        $selectedColumns = $this->selectedChildListColumns($request);
        $blankColumns = $this->blankChildListColumns($request);

        $pdf = Pdf::loadView('pdf.children_list', [
            'nursery' => $nursery,
            'children' => $children,
            'columns' => $selectedColumns,
            'columnLabels' => $this->childListColumns(),
            'blankColumns' => $blankColumns,
            'valueFor' => fn (Child $child, string $key) => $this->childListColumnValue($child, $key),
            'listTitle' => $textMessageStatus === 'opted_out'
                ? 'Contacts not receiving text messages'
                : 'List of children',
        ])->setPaper('a4', 'landscape');

        return $pdf->download(Str::slug($nursery->name ?: 'nursery') . '-list-of-children.pdf');
    }

    public function downloadProfile(Child $child)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if (!$nursery) {
            abort(404);
        }

        if ($child->nursery_id !== $nursery->id) {
            abort(403);
        }

        $child->load(['room', 'doctors', 'requiredItems.files']);

        $pdf = Pdf::loadView('pdf.child_profile', [
            'nursery' => $nursery,
            'child' => $child,
            'generatedAt' => now($nursery->timezone ?: config('app.timezone')),
        ])->setPaper('a4', 'portrait');

        $childSlug = Str::slug($child->name) ?: 'child-' . $child->id;

        return $pdf->download($childSlug . '-profile-form.pdf');
    }

    /** About the child and Getting to know your child as a printable form. */
    public function downloadAbout(Child $child)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if (!$nursery) {
            abort(404);
        }

        if ($child->nursery_id !== $nursery->id) {
            abort(403);
        }

        $child->load('room');

        $pdf = Pdf::loadView('pdf.child_about', [
            'nursery' => $nursery,
            'child' => $child,
            'sections' => \App\Support\Api\ChildProfileForm::gettingToKnowSections(),
            'generatedAt' => now($nursery->timezone ?: config('app.timezone')),
        ])->setPaper('a4', 'portrait');

        $childSlug = Str::slug($child->name) ?: 'child-' . $child->id;

        return $pdf->download($childSlug . '-about-the-child.pdf');
    }

    /** Shows the file in the browser (PDF viewer / image) instead of downloading it. */
    public function openRequiredFile(ChildRequiredItemFile $file)
    {
        $fullPath = $this->requiredFilePath($file);
        $name = $file->original_name ?: basename($fullPath);

        $headers = ['X-Content-Type-Options' => 'nosniff'];
        if (\Illuminate\Support\Facades\File::mimeType($fullPath) !== 'application/pdf') {
            $headers['Content-Security-Policy'] = "default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox";
        }

        return response()->file($fullPath, $headers + [
            'Content-Disposition' => \Symfony\Component\HttpFoundation\HeaderUtils::makeDisposition(
                'inline', $name, preg_replace('#[/\\\\%"]#', '', Str::ascii($name)) ?: basename($fullPath)
            ),
        ]);
    }

    public function downloadRequiredFile(ChildRequiredItemFile $file)
    {
        $fullPath = $this->requiredFilePath($file);

        return response()->download($fullPath, $file->original_name ?: basename($fullPath));
    }

    private function requiredFilePath(ChildRequiredItemFile $file): string
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        $file->loadMissing('requiredItem.child');
        $child = $file->requiredItem?->child;

        if (!$nursery || !$child || $child->nursery_id !== $nursery->id) {
            abort(403);
        }

        $fullPath = Uploads::path($file->file_path);
        if (!$fullPath) {
            abort(404);
        }

        return $fullPath;
    }

    public function downloadTodayLogs(Child $child)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if (!$nursery) {
            return redirect()->route('nurseries.create');
        }

        if ($child->nursery_id !== $nursery->id) {
            abort(403);
        }

        $timezone = $nursery->timezone ?: config('app.timezone');
        $today = Carbon::now($timezone);
        $from = $today->copy()->startOfDay();
        $to = $today->copy()->endOfDay();

        $nursery->loadMissing('owner:id,email');
        $child->loadMissing('room:id,name');

        $logs = $this->loadPrintableTodayLogs((int) $nursery->id, (int) $child->id, $from, $to);
        $rows = $this->preparePrintableLogRows($logs, $child, $timezone);
        $sections = collect($rows)
            ->groupBy('type')
            ->map(function ($items, $type) {
                return [
                    'type' => (string) $type,
                    'title' => Str::headline((string) $type ?: 'activity'),
                    'rows' => $items->values()->all(),
                ];
            })
            ->values()
            ->all();

        $data = [
            'nursery' => $nursery,
            'child' => $child,
            'today' => $today,
            'generatedAt' => Carbon::now($timezone),
            'timezone' => $timezone,
            'rows' => $rows,
            'sections' => $sections,
        ];

        $childSlug = Str::slug($child->name) ?: 'child-' . $child->id;
        $filename = $childSlug . '-daily-log-' . $today->toDateString() . '.pdf';
        $pdf = Pdf::loadView('pdf.child_today_logs', $data)->setPaper('a4', 'portrait');

        return $pdf->download($filename);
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

        $this->removeChildWithFiles($child);

        return redirect()->route('children.index')->with('status', 'Child removed.');
    }

    /** Deletes a child with its photos, documents, medical files and doctors. */
    public function removeChildWithFiles(Child $child): void
    {
        if ($child->photo_path) {
            $this->deleteUpload($child->photo_path);
        }

        if ($child->collection_photo_path) {
            $this->deleteUpload($child->collection_photo_path);
        }

        $this->deletePhaseTwoMedicalUploads($child);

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
    }

    private function loadPrintableTodayLogs(int $nurseryId, int $childId, Carbon $from, Carbon $to)
    {
        $updatedMetaByEntityKey = StaffActionLog::query()
            ->where('nursery_id', $nurseryId)
            ->where('action', 'updated')
            ->whereJsonContains('child_ids', $childId)
            ->whereRaw('COALESCE(occurred_at, created_at) >= ?', [$from->toDateTimeString()])
            ->whereRaw('COALESCE(occurred_at, created_at) <= ?', [$to->toDateTimeString()])
            ->orderByDesc('created_at')
            ->get(['entity_type', 'entity_id', 'meta'])
            ->filter(fn (StaffActionLog $log) => !empty($log->entity_id))
            ->reject(fn (StaffActionLog $log) => $this->isPrivateParentActivity($log))
            ->groupBy(fn (StaffActionLog $log) => $this->activityEntityKey((string) $log->entity_type, $log->entity_id) ?? '')
            ->map(fn ($items) => (array) ($items->first()->meta ?? []))
            ->all();

        return StaffActionLog::query()
            ->where('nursery_id', $nurseryId)
            ->where('action', 'created')
            ->whereJsonContains('child_ids', $childId)
            ->with(['user:id,name,email,role', 'room:id,name'])
            ->whereRaw('COALESCE(occurred_at, created_at) >= ?', [$from->toDateTimeString()])
            ->whereRaw('COALESCE(occurred_at, created_at) <= ?', [$to->toDateTimeString()])
            ->orderByRaw('COALESCE(occurred_at, created_at) asc')
            ->orderBy('id', 'asc')
            ->get()
            ->reject(fn (StaffActionLog $log) => $this->isPrivateParentActivity($log))
            ->map(function (StaffActionLog $log) use ($updatedMetaByEntityKey) {
                $entityKey = $this->activityEntityKey((string) $log->entity_type, $log->entity_id);
                if ($entityKey !== null && isset($updatedMetaByEntityKey[$entityKey])) {
                    $log->meta = array_replace((array) ($log->meta ?? []), (array) $updatedMetaByEntityKey[$entityKey]);
                }

                return $log;
            })
            ->values();
    }

    private function preparePrintableLogRows($logs, Child $child, string $timezone): array
    {
        return $logs
            ->map(function (StaffActionLog $log) use ($child, $timezone) {
                $when = $this->copyDateTime($log->occurred_at ?? $log->created_at);
                $type = trim((string) ($log->entity_type ?? '')) ?: 'activity';
                $summary = $this->summarizePrintableLog($type, (array) ($log->meta ?? []), $child, $timezone);

                return [
                    'time' => $when ? $when->format('g:i A') : '',
                    'date_time' => $when ? $when->format('d/m/Y g:i A') : '',
                    'type' => $type,
                    'type_label' => Str::headline($type),
                    'summary' => $summary !== '' ? $summary : Str::headline($type),
                    'staff' => $log->user?->name ?? '',
                    'room' => $log->room?->name ?? '',
                ];
            })
            ->values()
            ->all();
    }

    private function summarizePrintableLog(string $entityType, array $meta, Child $child, string $timezone): string
    {
        $childName = trim((string) ($child->name ?? 'Child'));
        $summary = trim((string) ($meta['summary'] ?? ''));
        if ($summary !== '') {
            return $this->filterTextByChild(str_replace('<name>', $childName, $summary), $childName);
        }

        $startAt = $this->resolveMetaDateTime($meta['start_time'] ?? null, $timezone);
        $endAt = $this->resolveMetaDateTime($meta['end_time'] ?? null, $timezone);
        $duration = $startAt && $endAt ? $this->formatDurationMinutes((int) abs($startAt->diffInMinutes($endAt))) : null;
        $typeLabel = $entityType === 'solid'
            ? $this->normalizeSolidType($meta['type'] ?? null)
            : ($meta['type'] ?? null);

        $parts = [];

        if ($entityType === 'sign') {
            $parts[] = 'Sign: ' . (!empty($meta['sign_type']) ? Str::headline((string) $meta['sign_type']) : 'Sign update');
        }

        if (!empty($meta['title'])) {
            $parts[] = 'Title: ' . $meta['title'];
        }

        if (!empty($meta['body'])) {
            $parts[] = 'Message: ' . $meta['body'];
        }

        if (!empty($typeLabel)) {
            $parts[] = 'Type: ' . $typeLabel;
        }

        if (!empty($meta['menu_type'])) {
            $parts[] = 'Menu: ' . $meta['menu_type'];
        }

        if (!empty($meta['reaction'])) {
            $parts[] = 'Reaction: ' . $meta['reaction'];
        }

        if (!empty($meta['quantity'])) {
            $quantity = 'Qty: ' . $meta['quantity'];
            if (!empty($meta['unit'])) {
                $quantity .= ' ' . $meta['unit'];
            }
            $parts[] = $quantity;
        }

        if ($startAt) {
            $parts[] = 'Start: ' . $startAt->format('g:i A');
        }

        if ($endAt) {
            $parts[] = 'End: ' . $endAt->format('g:i A');
        }

        if ($duration) {
            $parts[] = 'Duration: ' . $duration;
        }

        if (!empty($meta['note'])) {
            $parts[] = 'Note: ' . $meta['note'];
        }

        if (!empty($meta['extra_note'])) {
            $parts[] = 'Extra note: ' . $meta['extra_note'];
        }

        return collect($parts)
            ->map(fn ($part) => trim(str_replace('<name>', $childName, (string) $part)))
            ->map(fn ($part) => $this->filterTextByChild($part, $childName))
            ->filter()
            ->implode(' | ');
    }

    private function resolveMetaDateTime($value, ?string $timezone = null): ?Carbon
    {
        if ($value instanceof \DateTimeInterface) {
            $resolved = Carbon::instance($value);

            return $timezone ? $resolved->copy()->setTimezone($timezone) : $resolved;
        }

        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        $hasExplicitTimezone = (bool) preg_match('/(?:Z|[+\-]\d{2}:?\d{2})$/i', $value);

        try {
            $resolved = $hasExplicitTimezone
                ? Carbon::parse($value)
                : Carbon::parse($value, $timezone ?? config('app.timezone'));
        } catch (\Throwable $exception) {
            return null;
        }

        return $timezone ? $resolved->copy()->setTimezone($timezone) : $resolved;
    }

    private function copyDateTime($value): ?Carbon
    {
        if ($value instanceof \DateTimeInterface) {
            return Carbon::instance($value)->copy();
        }

        if (empty($value)) {
            return null;
        }

        try {
            return Carbon::parse($value);
        } catch (\Throwable $exception) {
            return null;
        }
    }

    private function formatDurationMinutes(int $minutes): string
    {
        $hours = intdiv($minutes, 60);
        $remainingMinutes = $minutes % 60;

        return collect([
            $hours > 0 ? $hours . 'h' : null,
            $remainingMinutes > 0 ? $remainingMinutes . 'm' : null,
            $hours === 0 && $remainingMinutes === 0 ? '0m' : null,
        ])->filter()->implode(' ');
    }

    private function normalizeSolidType(?string $type): ?string
    {
        $value = trim((string) $type);
        if ($value === '') {
            return null;
        }

        $normalized = strtolower(str_replace(['-', ' '], '_', $value));

        $labels = [
            'ate_food' => 'Ate Food',
            'ate_snack' => 'Ate Snack',
            'refused_food' => 'Refused food',
            'cereal' => 'Cereal',
            'fruit' => 'Fruit',
            'dessert' => 'Dessert',
            'veggie' => 'Veggie',
            'meat' => 'Meat',
        ];

        return $labels[$normalized] ?? $value;
    }

    private function activityEntityKey(string $entityType, $entityId): ?string
    {
        $entityType = trim($entityType);
        if ($entityType === '' || empty($entityId)) {
            return null;
        }

        return $entityType . ':' . (int) $entityId;
    }

    private function isPrivateParentActivity(StaffActionLog $log): bool
    {
        $meta = (array) ($log->meta ?? []);
        if (array_key_exists('staff_only', $meta)) {
            return filter_var($meta['staff_only'], FILTER_VALIDATE_BOOLEAN);
        }

        $entityType = trim((string) $log->entity_type);
        if ($entityType === '' || empty($log->entity_id)) {
            return false;
        }

        $modelClass = '\\App\\Models\\' . Str::studly($entityType);
        if (!class_exists($modelClass)) {
            return false;
        }

        $model = $modelClass::query()->find($log->entity_id);
        if (!$model || !method_exists($model, 'getAttributes')) {
            return false;
        }

        return array_key_exists('staff_only', $model->getAttributes()) && (bool) $model->staff_only;
    }

    private function filterTextByChild(?string $text, string $childName): string
    {
        $text = trim((string) $text);
        if ($text === '' || $childName === '') {
            return $text;
        }

        if (stripos($text, $childName) === false) {
            return $text;
        }

        if (preg_match('/^(.+?)\s*:\s*(.+)$/u', $text, $matches) && stripos($matches[1], $childName) !== false) {
            return trim($childName . ': ' . $matches[2]);
        }

        if (
            preg_match('/^(.+?)\s+(drank|had|ate|went|did|is|are|slept|sleep started|sleep ended)\b(.*)$/iu', $text, $matches)
            && stripos($matches[1], $childName) !== false
            && str_contains($matches[1], ',')
        ) {
            return trim($childName . ' ' . $matches[2] . $matches[3]);
        }

        $childPosition = stripos($text, $childName);
        if ($childPosition !== false) {
            $prefix = substr($text, 0, $childPosition);
            $suffix = substr($text, $childPosition + strlen($childName));

            if (str_contains($prefix, ',')) {
                return trim($childName . ' ' . ltrim($suffix, " ,"));
            }
        }

        return $text;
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

    protected function normalizeSingleDate(?string $value): array
    {
        if (!$value) {
            return [];
        }

        return [$value];
    }

    protected function normalizeQuestions(array $questions): array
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

    protected function phaseTwoValidationRules(): array
    {
        $uploadRules = ['nullable', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,gif,webp,heic,heif'];

        return [
            'about_child_details' => ['nullable', 'array'],
            'about_child_details.*' => ['nullable', 'string', 'max:1000'],
            'parent_guardian_details' => ['nullable', 'array'],
            'parent_guardian_details.*' => ['nullable', 'string', 'max:1000'],
            'getting_to_know' => ['nullable', 'array'],
            'getting_to_know.*' => ['nullable', 'array'],
            'getting_to_know.*.*' => ['nullable', 'string', 'max:2000'],
            'consent_permissions' => ['nullable', 'array'],
            'consent_permissions.local_outings' => ['nullable', 'boolean'],
            'consent_permissions.wider_outings_transport' => ['nullable', 'boolean'],
            'consent_permissions.photos_internal' => ['nullable', 'boolean'],
            'consent_permissions.photos_external' => ['nullable', 'boolean'],
            'consent_permissions.observation_sharing' => ['nullable', 'boolean'],
            'consent_permissions.emergency_medical_treatment' => ['nullable', 'boolean'],
            'consent_permissions.first_aid' => ['nullable', 'boolean'],
            'consent_permissions.medication' => ['nullable', 'boolean'],
            'consent_permissions.sunscreen' => ['nullable', 'boolean'],
            'consent_permissions.nappy_cream' => ['nullable', 'boolean'],
            'consent_permissions.food_tasting' => ['nullable', 'boolean'],
            'consent_permissions.face_paint' => ['nullable', 'boolean'],
            'consent_permissions.signed_by' => ['nullable', 'string', 'max:255'],
            'consent_permissions.signed_at' => ['nullable', 'date'],
            'consent_permissions.notes' => ['nullable', 'string', 'max:2000'],
            'immunisation_record_upload' => $uploadRules,
            'immunisation_dates' => ['nullable', 'array'],
            'immunisation_dates.*' => ['nullable', 'date'],
            'allergies' => ['nullable', 'array'],
            'allergies.*.name' => ['nullable', 'string', 'max:255'],
            'allergies.*.type' => ['nullable', 'string', 'max:100'],
            'allergies.*.severity' => ['nullable', 'string', 'max:100'],
            'allergies.*.symptoms' => ['nullable', 'string', 'max:2000'],
            'allergies.*.emergency_treatment_required' => ['nullable', 'boolean'],
            'allergies.*.epipen_required' => ['nullable', 'boolean'],
            'allergies.*.action_plan_path' => ['nullable', 'string', 'max:1000'],
            'allergies.*.action_plan_upload' => $uploadRules,
            'medical_conditions' => ['nullable', 'array'],
            'medical_conditions.*.name' => ['nullable', 'string', 'max:255'],
            'medical_conditions.*.date_diagnosed' => ['nullable', 'date'],
            'medical_conditions.*.medication_required' => ['nullable', 'boolean'],
            'medical_conditions.*.medication_details' => ['nullable', 'string', 'max:2000'],
            'medical_conditions.*.emergency_care_plan_path' => ['nullable', 'string', 'max:1000'],
            'medical_conditions.*.emergency_care_plan_upload' => $uploadRules,
            'dietary_requirements' => ['nullable', 'array'],
            'dietary_requirements.types' => ['nullable', 'array'],
            'dietary_requirements.types.*' => ['string', 'max:100'],
            'dietary_requirements.notes' => ['nullable', 'string', 'max:2000'],
            'medications' => ['nullable', 'array'],
            'medications.*.name' => ['nullable', 'string', 'max:255'],
            'medications.*.dosage' => ['nullable', 'string', 'max:255'],
            'medications.*.frequency' => ['nullable', 'string', 'max:255'],
            'medications.*.instructions' => ['nullable', 'string', 'max:2000'],
            'healthcare_professionals' => ['nullable', 'array'],
            'healthcare_professionals.*.role' => ['nullable', 'string', 'max:255'],
            'healthcare_professionals.*.name' => ['nullable', 'string', 'max:255'],
            'healthcare_professionals.*.phone' => ['nullable', 'string', 'max:50'],
            'healthcare_professionals.*.email' => ['nullable', 'email', 'max:255'],
            'healthcare_professionals.*.notes' => ['nullable', 'string', 'max:2000'],
            'medical_alerts' => ['nullable', 'array'],
            'medical_alerts.locations' => ['nullable', 'array'],
            'medical_alerts.locations.*' => ['string', 'in:child_profile,attendance,meals,outings,emergency_contact_sheet'],
            'medical_alerts.notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    protected function phaseTwoChildProfileData(Request $request, array $validated, ?Child $child = null): array
    {
        $allergies = $this->normalizeAllergies($request, $validated['allergies'] ?? []);
        $medicalConditions = $this->normalizeMedicalConditions($request, $validated['medical_conditions'] ?? []);
        $dietaryRequirements = $this->cleanProfileArray($validated['dietary_requirements'] ?? []);
        $medications = $this->normalizeSimpleRows($validated['medications'] ?? [], ['name', 'dosage', 'frequency', 'instructions']);
        $healthcareProfessionals = $this->normalizeSimpleRows($validated['healthcare_professionals'] ?? [], ['role', 'name', 'phone', 'email', 'notes']);
        $medicalAlerts = $this->cleanProfileArray($validated['medical_alerts'] ?? []);

        $immunisationRecordPath = $child?->immunisation_record_path;
        if ($request->hasFile('immunisation_record_upload')) {
            if ($immunisationRecordPath) {
                $this->deleteUpload($immunisationRecordPath);
            }
            $immunisationRecordPath = $this->storeUpload($request->file('immunisation_record_upload'), 'child-medical');
        }

        $immunisationDates = collect($validated['immunisation_dates'] ?? [])
            ->map(fn ($value) => trim((string) $value))
            ->filter()
            ->all();

        return [
            'about_child_details' => $this->cleanProfileArray($validated['about_child_details'] ?? []),
            'parent_guardian_details' => $this->cleanProfileArray($validated['parent_guardian_details'] ?? []),
            'getting_to_know' => $this->cleanProfileArray($validated['getting_to_know'] ?? []),
            'consent_permissions' => $this->normalizeConsentPermissions($validated['consent_permissions'] ?? []),
            'is_immunised' => !empty($validated['is_immunised']) || !empty($immunisationRecordPath) || !empty($immunisationDates),
            'immunisation_record_path' => $immunisationRecordPath,
            'immunisation_dates' => $immunisationDates,
            'has_allergies' => !empty($validated['has_allergies']) || !empty($allergies),
            'allergies' => $allergies,
            'has_medical_conditions' => !empty($validated['has_medical_conditions']) || !empty($medicalConditions),
            'medical_conditions' => $medicalConditions,
            'has_dietary_restrictions' => !empty($validated['has_dietary_restrictions']) || !empty($dietaryRequirements),
            'dietary_requirements' => $dietaryRequirements,
            'medications' => $medications,
            'healthcare_professionals' => $healthcareProfessionals,
            'medical_alerts' => $medicalAlerts ?: [
                'locations' => ['child_profile', 'attendance', 'meals', 'outings', 'emergency_contact_sheet'],
                'notes' => '',
            ],
        ];
    }

    private function cleanProfileArray($value)
    {
        if (!is_array($value)) {
            $value = trim((string) $value);

            return $value === '' ? null : $value;
        }

        $cleaned = [];
        foreach ($value as $key => $item) {
            $cleanedValue = $this->cleanProfileArray($item);
            if ($cleanedValue === null || $cleanedValue === []) {
                continue;
            }
            $cleaned[$key] = $cleanedValue;
        }

        return $cleaned;
    }

    private function normalizeConsentPermissions(array $values): array
    {
        $normalized = [];

        foreach ($this->consentPermissionKeys() as $key) {
            $normalized[$key] = !empty($values[$key]);
        }

        $normalized['signed_by'] = trim((string) ($values['signed_by'] ?? ''));
        $normalized['signed_at'] = trim((string) ($values['signed_at'] ?? ''));
        $normalized['notes'] = trim((string) ($values['notes'] ?? ''));

        if ($normalized['signed_by'] === '') {
            $normalized['signed_by'] = null;
        }

        if ($normalized['signed_at'] === '') {
            $normalized['signed_at'] = null;
        }

        if ($normalized['notes'] === '') {
            $normalized['notes'] = null;
        }

        return $normalized;
    }

    private function consentPermissionKeys(): array
    {
        return [
            'local_outings',
            'wider_outings_transport',
            'photos_internal',
            'photos_external',
            'observation_sharing',
            'emergency_medical_treatment',
            'first_aid',
            'medication',
            'sunscreen',
            'nappy_cream',
            'food_tasting',
            'face_paint',
        ];
    }

    private function normalizeSimpleRows(array $rows, array $keys): array
    {
        $normalized = [];
        foreach ($rows as $row) {
            $record = [];
            foreach ($keys as $key) {
                $record[$key] = trim((string) ($row[$key] ?? ''));
            }

            if (collect($record)->filter(fn ($value) => $value !== '')->isEmpty()) {
                continue;
            }

            $normalized[] = $record;
        }

        return $normalized;
    }

    private function normalizeAllergies(Request $request, array $rows): array
    {
        $normalized = [];
        foreach ($rows as $index => $row) {
            $record = [
                'name' => trim((string) ($row['name'] ?? '')),
                'type' => trim((string) ($row['type'] ?? '')),
                'severity' => trim((string) ($row['severity'] ?? '')),
                'symptoms' => trim((string) ($row['symptoms'] ?? '')),
                'emergency_treatment_required' => !empty($row['emergency_treatment_required']),
                'epipen_required' => !empty($row['epipen_required']),
                'action_plan_path' => trim((string) ($row['action_plan_path'] ?? '')),
            ];

            $file = $request->file("allergies.$index.action_plan_upload");
            if ($file) {
                if ($record['action_plan_path'] !== '') {
                    $this->deleteUpload($record['action_plan_path']);
                }
                $record['action_plan_path'] = $this->storeUpload($file, 'child-medical');
            }

            $hasContent = collect($record)
                ->reject(fn ($value, $key) => in_array($key, ['emergency_treatment_required', 'epipen_required'], true))
                ->filter(fn ($value) => trim((string) $value) !== '')
                ->isNotEmpty()
                || $record['emergency_treatment_required']
                || $record['epipen_required'];

            if ($hasContent) {
                $normalized[] = $record;
            }
        }

        return $normalized;
    }

    private function normalizeMedicalConditions(Request $request, array $rows): array
    {
        $normalized = [];
        foreach ($rows as $index => $row) {
            $record = [
                'name' => trim((string) ($row['name'] ?? '')),
                'date_diagnosed' => trim((string) ($row['date_diagnosed'] ?? '')),
                'medication_required' => !empty($row['medication_required']),
                'medication_details' => trim((string) ($row['medication_details'] ?? '')),
                'emergency_care_plan_path' => trim((string) ($row['emergency_care_plan_path'] ?? '')),
            ];

            $file = $request->file("medical_conditions.$index.emergency_care_plan_upload");
            if ($file) {
                if ($record['emergency_care_plan_path'] !== '') {
                    $this->deleteUpload($record['emergency_care_plan_path']);
                }
                $record['emergency_care_plan_path'] = $this->storeUpload($file, 'child-medical');
            }

            $hasContent = collect($record)
                ->reject(fn ($value, $key) => $key === 'medication_required')
                ->filter(fn ($value) => trim((string) $value) !== '')
                ->isNotEmpty()
                || $record['medication_required'];

            if ($hasContent) {
                $normalized[] = $record;
            }
        }

        return $normalized;
    }

    private function deletePhaseTwoMedicalUploads(Child $child): void
    {
        if ($child->immunisation_record_path) {
            $this->deleteUpload($child->immunisation_record_path);
        }

        foreach ($child->allergies ?? [] as $allergy) {
            $this->deleteUpload($allergy['action_plan_path'] ?? null);
        }

        foreach ($child->medical_conditions ?? [] as $condition) {
            $this->deleteUpload($condition['emergency_care_plan_path'] ?? null);
        }
    }

    protected function syncDoctors(Child $child, array $doctors): void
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

    protected function syncRequiredItems(Child $child, Request $request, array $validated): void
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

    protected function ensureParentFormToken(Child $child): void
    {
        if ($child->parent_form_token) {
            return;
        }

        $child->forceFill([
            'parent_form_token' => $this->generateParentFormToken(),
        ])->save();
    }

    protected function generateParentFormToken(): string
    {
        do {
            $token = Str::random(48);
        } while (Child::where('parent_form_token', $token)->exists());

        return $token;
    }

    protected function storeUpload($file, string $folder): string
    {
        $path = Uploads::store($file, $folder);
        $this->normalizeUploadedImageOrientation(Uploads::path($path));

        return $path;
    }

    protected function normalizeUploadedImageOrientation(string $path): void
    {
        if (!is_file($path) || !function_exists('imagecreatefromjpeg')) {
            return;
        }

        $imageInfo = @getimagesize($path);
        if (($imageInfo['mime'] ?? null) !== 'image/jpeg') {
            return;
        }

        $orientation = $this->readJpegOrientation($path);
        if (!in_array($orientation, [2, 3, 4, 5, 6, 7, 8], true)) {
            return;
        }

        $image = @imagecreatefromjpeg($path);
        if (!$image) {
            return;
        }

        $image = $this->applyJpegOrientation($image, $orientation);
        imageinterlace($image, true);
        @imagejpeg($image, $path, 90);
        imagedestroy($image);
    }

    private function readJpegOrientation(string $path): ?int
    {
        if (!function_exists('exif_read_data')) {
            return null;
        }

        $exif = @exif_read_data($path);
        if (!is_array($exif) || empty($exif['Orientation'])) {
            return null;
        }

        return (int) $exif['Orientation'];
    }

    private function applyJpegOrientation($image, int $orientation)
    {
        if (in_array($orientation, [2, 4, 5, 7], true) && function_exists('imageflip')) {
            imageflip($image, in_array($orientation, [2, 5], true) ? IMG_FLIP_HORIZONTAL : IMG_FLIP_VERTICAL);
        }

        $angle = match ($orientation) {
            3 => 180,
            5, 8 => 90,
            6, 7 => -90,
            default => 0,
        };

        if ($angle === 0 || !function_exists('imagerotate')) {
            return $image;
        }

        $rotated = @imagerotate($image, $angle, 0);
        if (!$rotated) {
            return $image;
        }

        imagedestroy($image);

        return $rotated;
    }

    private function childListColumns(): array
    {
        return [
            'child' => 'Child',
            'surname' => 'Surname',
            'hebrew_name' => 'Hebrew name',
            'room' => 'Room',
            'date_of_birth' => 'Date of birth',
            'age' => 'Age',
            'parent_name' => 'Primary parent',
            'parent_email' => 'Email',
            'parent_phone' => 'Primary phone',
            'parent_text_messages' => 'Primary contact text messages',
            'mother_name' => "Mother's name",
            'mother_ni_number' => "Mother's NI number",
            'mother_mobile' => "Mother's mobile",
            'father_name' => "Father's name",
            'father_ni_number' => "Father's NI number",
            'father_mobile' => "Father's mobile",
            'guardian_name' => 'Guardian name',
            'guardian_mobile' => 'Guardian mobile',
            'emergency_contact_name' => 'Emergency contact',
            'emergency_contact_phone' => 'Emergency phone',
            'emergency_text_messages' => 'Emergency contact text messages',
        ];
    }

    private function defaultChildListColumns(): array
    {
        return [
            'child',
            'surname',
            'room',
            'date_of_birth',
            'parent_name',
            'parent_phone',
            'emergency_contact_name',
            'emergency_contact_phone',
        ];
    }

    private function selectedChildListColumns(Request $request): array
    {
        $available = array_keys($this->childListColumns());
        $selected = $request->input('columns', []);

        if (is_string($selected)) {
            $selected = explode(',', $selected);
        }

        $selected = collect((array) $selected)
            ->map(fn ($key) => trim((string) $key))
            ->filter(fn ($key) => in_array($key, $available, true))
            ->unique()
            ->values()
            ->all();

        if ($selected) {
            return $selected;
        }

        $defaults = $this->defaultChildListColumns();
        if ($this->textMessageStatus($request) === 'opted_out') {
            $defaults[] = 'parent_text_messages';
            $defaults[] = 'emergency_text_messages';
        }

        return $defaults;
    }

    private function blankChildListColumns(Request $request): array
    {
        $value = $request->input('blank_columns', []);
        if (is_string($value)) {
            $value = preg_split('/[\r\n,]+/', $value) ?: [];
        }

        return collect((array) $value)
            ->map(fn ($item) => trim((string) $item))
            ->filter()
            ->unique()
            ->take(6)
            ->values()
            ->all();
    }

    private function childListColumnValue(Child $child, string $key): string
    {
        $about = $child->about_child_details ?? [];
        $guardians = $child->parent_guardian_details ?? [];

        return match ($key) {
            'child' => (string) $child->name,
            'surname' => (string) data_get($about, 'surname', ''),
            'hebrew_name' => (string) data_get($about, 'hebrew_name', ''),
            'room' => (string) ($child->room?->name ?? 'Unassigned'),
            'date_of_birth' => $child->date_of_birth?->format('d/m/Y') ?? '',
            'age' => (string) ($child->age ?? ''),
            'parent_name' => (string) ($child->parent_name ?? ''),
            'parent_email' => (string) ($child->parent_email ?? ''),
            'parent_phone' => (string) ($child->parent_phone ?? ''),
            'parent_text_messages' => filled($child->parent_phone)
                ? ($child->parent_receives_text_messages ? 'Yes' : 'No - flagged')
                : 'No phone recorded',
            'mother_name' => (string) data_get($guardians, 'mother_name', ''),
            'mother_ni_number' => (string) data_get($guardians, 'mother_ni_number', ''),
            'mother_mobile', 'father_mobile', 'guardian_mobile' => $this->guardianPhoneValue($child, Str::before($key, '_mobile')),
            'father_name' => (string) data_get($guardians, 'father_name', ''),
            'father_ni_number' => (string) data_get($guardians, 'father_ni_number', ''),
            'guardian_name' => (string) data_get($guardians, 'guardian_name', ''),
            'emergency_contact_name' => (string) ($child->emergency_contact_name ?? ''),
            'emergency_contact_phone' => (string) ($child->emergency_contact_phone ?? ''),
            'emergency_text_messages' => filled($child->emergency_contact_phone)
                ? ($child->emergency_contact_receives_text_messages ? 'Yes' : 'No - flagged')
                : 'No phone recorded',
            default => '',
        };
    }

    private function guardianPhoneValue(Child $child, string $who): string
    {
        $phone = (string) data_get($child->parent_guardian_details ?? [], $who . '_mobile', '');

        return $phone !== '' && !$child->guardianReceivesTexts($who) ? $phone . ' (does not receive texts)' : $phone;
    }

    private function textMessageStatus(Request $request): string
    {
        return $request->query('text_message_status') === 'opted_out' ? 'opted_out' : 'all';
    }

    private function applyChildListFilters($query, string $textMessageStatus)
    {
        if ($textMessageStatus !== 'opted_out') {
            return $query;
        }

        return $query->withNoTextContact();
    }

    /** Children > "Contacts not receiving texts": one row per contact, to view, print or download. */
    public function noTextContacts(Request $request)
    {
        $nursery = $this->resolveNursery(Auth::user());
        abort_if(!$nursery, 404);

        return view('children.no_text_contacts', [
            'nursery' => $nursery,
            'contacts' => $this->noTextContactRows($nursery),
        ]);
    }

    public function noTextContactsPdf()
    {
        $nursery = $this->resolveNursery(Auth::user());
        abort_if(!$nursery, 404);

        return Pdf::loadView('pdf.no_text_contacts', [
            'nursery' => $nursery,
            'contacts' => $this->noTextContactRows($nursery),
            'generatedAt' => now($nursery->timezone ?: config('app.timezone')),
        ])->setPaper('a4', 'portrait')->download(Str::slug($nursery->name ?: 'nursery') . '-contacts-not-receiving-texts.pdf');
    }

    public function noTextContactsCsv(): StreamedResponse
    {
        $nursery = $this->resolveNursery(Auth::user());
        abort_if(!$nursery, 404);
        $rows = $this->noTextContactRows($nursery);

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Child', 'Room', 'Contact', 'Name', 'Phone']);
            foreach ($rows as $row) {
                fputcsv($out, [$row['child_name'], $row['room'], $row['relationship'], $row['name'], $row['phone']]);
            }
            fclose($out);
        }, Str::slug($nursery->name ?: 'nursery') . '-contacts-not-receiving-texts.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** @return array<int, array{child_id: int, child_name: string, room: string, relationship: string, name: ?string, phone: string}> */
    public function noTextContactRows($nursery): array
    {
        return $this->applyChildListFilters(Child::where('nursery_id', $nursery->id), 'opted_out')
            ->with('room')
            ->orderBy('name')
            ->get()
            ->flatMap(fn (Child $child) => collect($child->noTextContacts())->map(fn ($contact) => [
                'child_id' => $child->id,
                'child_name' => $child->name,
                'room' => $child->room?->name ?? 'Unassigned',
                'relationship' => $contact['relationship'],
                'name' => $contact['name'],
                'phone' => $contact['phone'],
            ]))
            ->values()
            ->all();
    }
}
