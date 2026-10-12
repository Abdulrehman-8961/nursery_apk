<?php

namespace App\Http\Controllers;

use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\Child;
use App\Models\ChildRequiredItem;
use App\Models\Country;
use App\Models\Room;
use App\Models\StaffActionLog;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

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
                    'date_time' => $when ? $when->format('d M Y, g:i A') : '',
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
        $duration = $startAt && $endAt ? $this->formatDurationMinutes($startAt->diffInMinutes($endAt)) : null;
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
