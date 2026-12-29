<?php

namespace App\Http\Controllers;

use App\Models\StaffContract;
use App\Models\StaffReference;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class StaffEmploymentController extends Controller
{
    /**
     * The employment agreement fields a staff member fills in on their own file ("My Profile"):
     * their details, bank details, the terms they agree to and their signature. Hours, pay,
     * job title, start date, extra terms and the employer's part stay with the owner.
     */
    public const EMPLOYEE_CONTRACT_FIELDS = [
        'employee_address', 'mobile_number', 'emergency_contact_name', 'emergency_contact_number',
        'national_insurance_number', 'dbs_number', 'bank_account_holder', 'bank_address',
        'bank_account_number', 'bank_sort_code', 'payment_consent', 'holiday_terms_accepted',
        'key_worker_terms_accepted', 'employee_signature', 'employee_signed_on',
    ];

    public function __construct()
    {
        $this->middleware(['auth', 'verified', 'nursery.subscription']);
    }

    public function contract(User $staff)
    {
        $nursery = $this->authorizeStaff($staff, true);
        $contract = $this->contractFor($staff, $nursery);

        return view('staff.contract', [
            'nursery' => $nursery,
            'staff' => $staff,
            'contract' => $contract,
            'selfService' => $this->isSelf($staff),
            'employeeFields' => self::EMPLOYEE_CONTRACT_FIELDS,
            'workingDays' => StaffContract::WORKING_DAYS,
            'paymentTerms' => StaffContract::PAYMENT_TERMS,
            'keyWorkerResponsibilities' => StaffContract::KEY_WORKER_RESPONSIBILITIES,
            'settingResponsibilities' => StaffContract::SETTING_RESPONSIBILITIES,
            'attendanceTerms' => StaffContract::ATTENDANCE_TERMS,
            'ownChildTerm' => StaffContract::OWN_CHILD_TERM,
        ]);
    }

    public function updateContract(Request $request, User $staff)
    {
        $nursery = $this->authorizeStaff($staff, true);
        if ($this->isSelf($staff)) {
            return $this->updateOwnContract($request, $staff, $nursery);
        }
        $validated = $request->validate([
            'status' => ['required', Rule::in(['draft', 'completed'])],
            'employee_address' => ['nullable', 'string', 'max:2000'],
            'mobile_number' => ['nullable', 'string', 'max:50'],
            'emergency_contact_name' => ['nullable', 'string', 'max:255'],
            'emergency_contact_number' => ['nullable', 'string', 'max:50'],
            'national_insurance_number' => ['nullable', 'string', 'max:50'],
            'dbs_number' => ['nullable', 'string', 'max:100'],
            'employment_start_date' => ['nullable', 'date'],
            'job_title' => ['nullable', 'string', 'max:255'],
            'working_hours' => ['nullable', 'array'],
            'working_hours.*' => ['nullable', 'string', 'max:255'],
            'total_hours_per_week' => ['nullable', 'numeric', 'min:0', 'max:9999.99'],
            'payment_per_hour' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'weekly_total' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'monthly_wage' => ['nullable', 'numeric', 'min:0', 'max:999999.99'],
            'bank_account_holder' => ['nullable', 'string', 'max:255'],
            'bank_address' => ['nullable', 'string', 'max:2000'],
            'bank_account_number' => ['nullable', 'string', 'max:50'],
            'bank_sort_code' => ['nullable', 'string', 'max:50'],
            'payment_consent' => ['nullable', 'boolean'],
            'holiday_terms_accepted' => ['nullable', 'boolean'],
            'key_worker_terms_accepted' => ['nullable', 'boolean'],
            'own_child_clause_applies' => ['nullable', 'boolean'],
            'custom_terms' => ['nullable', 'string', 'max:5000'],
            'employee_signature' => ['nullable', 'string', 'max:255'],
            'employee_signed_on' => ['nullable', 'date'],
            'employer_name' => ['nullable', 'string', 'max:255'],
            'employer_signature' => ['nullable', 'string', 'max:255'],
            'employer_signed_on' => ['nullable', 'date'],
        ]);

        $validated['working_hours'] = collect(StaffContract::WORKING_DAYS)->mapWithKeys(fn ($label, $day) => [$day => trim((string) data_get($validated, 'working_hours.' . $day, ''))])->all();
        foreach (['payment_consent', 'holiday_terms_accepted', 'key_worker_terms_accepted', 'own_child_clause_applies'] as $field) {
            $validated[$field] = (bool) ($validated[$field] ?? false);
        }
        if ($validated['status'] === 'completed') {
            $this->requireCompleteContract($validated);
        }
        $validated['completed_at'] = $validated['status'] === 'completed' ? now() : null;
        $validated['nursery_id'] = $nursery->id;
        $validated['created_by'] = Auth::id();

        StaffContract::updateOrCreate(['staff_id' => $staff->id], $validated);

        return redirect()->route('staff.contract', $staff)->with('status', $validated['status'] === 'completed' ? 'Employment agreement completed.' : 'Employment agreement draft saved.');
    }

    public function downloadContract(User $staff)
    {
        $nursery = $this->authorizeStaff($staff, true);
        $contract = $this->contractFor($staff, $nursery);

        return Pdf::loadView('pdf.staff_contract', [
            'nursery' => $nursery,
            'staff' => $staff,
            'contract' => $contract,
            'workingDays' => StaffContract::WORKING_DAYS,
            'paymentTerms' => StaffContract::PAYMENT_TERMS,
            'keyWorkerResponsibilities' => StaffContract::KEY_WORKER_RESPONSIBILITIES,
            'settingResponsibilities' => StaffContract::SETTING_RESPONSIBILITIES,
            'attendanceTerms' => StaffContract::ATTENDANCE_TERMS,
            'ownChildTerm' => StaffContract::OWN_CHILD_TERM,
        ])->setPaper('a4', 'portrait')->download((Str::slug($staff->name) ?: 'staff') . '-employment-agreement.pdf');
    }

    public function references(User $staff)
    {
        $nursery = $this->authorizeStaff($staff);
        $activeNumber = in_array((int) request()->query('reference'), [1, 2], true) ? (int) request()->query('reference') : (int) old('reference_number', 1);

        return view('staff.references', [
            'nursery' => $nursery,
            'staff' => $staff,
            'references' => $this->referencesFor($staff, $nursery),
            'safeguardingOptions' => StaffReference::SAFEGUARDING_OPTIONS,
            'recommendations' => StaffReference::RECOMMENDATIONS,
            'outcomes' => StaffReference::OUTCOMES,
            'activeNumber' => $activeNumber,
        ]);
    }

    public function updateReference(Request $request, User $staff, int $number)
    {
        abort_unless(in_array($number, [1, 2], true), 404);
        $nursery = $this->authorizeStaff($staff);
        $validated = $request->validate([
            'status' => ['required', Rule::in(['draft', 'completed'])],
            'candidate_position' => ['nullable', 'string', 'max:255'],
            'referee_name' => ['nullable', 'string', 'max:255'],
            'referee_job_organisation' => ['nullable', 'string', 'max:255'],
            'relationship_to_candidate' => ['nullable', 'string', 'max:255'],
            'referee_email' => ['nullable', 'email', 'max:255'],
            'referee_phone' => ['nullable', 'string', 'max:50'],
            'known_duration' => ['nullable', 'string', 'max:255'],
            'reliability_attendance' => ['nullable', 'string', 'max:3000'],
            'professionalism_attitude' => ['nullable', 'string', 'max:3000'],
            'children_colleagues' => ['nullable', 'string', 'max:3000'],
            'suitability_role' => ['nullable', 'string', 'max:3000'],
            'safeguarding_concern' => ['nullable', Rule::in(array_keys(StaffReference::SAFEGUARDING_OPTIONS))],
            'safeguarding_details' => ['nullable', 'string', 'max:3000'],
            'recommendation' => ['nullable', Rule::in(array_keys(StaffReference::RECOMMENDATIONS))],
            'referee_signature' => ['nullable', 'string', 'max:255'],
            'referee_signed_on' => ['nullable', 'date'],
            'received' => ['nullable', 'boolean'],
            'checked_by' => ['nullable', 'string', 'max:255'],
            'checked_on' => ['nullable', 'date'],
            'outcome' => ['nullable', Rule::in(array_keys(StaffReference::OUTCOMES))],
            'office_notes' => ['nullable', 'string', 'max:5000'],
        ]);
        $validated['received'] = (bool) ($validated['received'] ?? false);
        if ($validated['status'] === 'completed') {
            $this->requireCompleteReference($validated, $number);
        }
        $validated['completed_at'] = $validated['status'] === 'completed' ? now() : null;
        $validated['nursery_id'] = $nursery->id;
        $validated['created_by'] = Auth::id();

        StaffReference::updateOrCreate(['staff_id' => $staff->id, 'reference_number' => $number], $validated);

        return redirect()->route('staff.references', $staff)->with('status', 'Reference ' . $number . ($validated['status'] === 'completed' ? ' completed.' : ' draft saved.'));
    }

    public function downloadReferences(User $staff)
    {
        $nursery = $this->authorizeStaff($staff);

        return Pdf::loadView('pdf.staff_references', [
            'nursery' => $nursery,
            'staff' => $staff,
            'references' => $this->referencesFor($staff, $nursery),
            'recommendations' => StaffReference::RECOMMENDATIONS,
            'outcomes' => StaffReference::OUTCOMES,
        ])->setPaper('a4', 'portrait')->download((Str::slug($staff->name) ?: 'staff') . '-reference-pack.pdf');
    }

    /** A staff member saves their own part of the agreement; the owner completes it. */
    private function updateOwnContract(Request $request, User $staff, $nursery)
    {
        $contract = $this->contractFor($staff, $nursery);
        if ($contract->status === 'completed') {
            return redirect()->route('staff.contract', $staff)
                ->withErrors(['status' => 'This agreement is completed. Ask your manager if something needs to change.']);
        }

        $validated = $request->validate([
            'employee_address' => ['nullable', 'string', 'max:2000'],
            'mobile_number' => ['nullable', 'string', 'max:50'],
            'emergency_contact_name' => ['nullable', 'string', 'max:255'],
            'emergency_contact_number' => ['nullable', 'string', 'max:50'],
            'national_insurance_number' => ['nullable', 'string', 'max:50'],
            'dbs_number' => ['nullable', 'string', 'max:100'],
            'bank_account_holder' => ['nullable', 'string', 'max:255'],
            'bank_address' => ['nullable', 'string', 'max:2000'],
            'bank_account_number' => ['nullable', 'string', 'max:50'],
            'bank_sort_code' => ['nullable', 'string', 'max:50'],
            'payment_consent' => ['nullable', 'boolean'],
            'holiday_terms_accepted' => ['nullable', 'boolean'],
            'key_worker_terms_accepted' => ['nullable', 'boolean'],
            'employee_signature' => ['nullable', 'string', 'max:255'],
            'employee_signed_on' => ['nullable', 'date'],
        ]);
        foreach (['payment_consent', 'holiday_terms_accepted', 'key_worker_terms_accepted'] as $field) {
            $validated[$field] = (bool) ($validated[$field] ?? false);
        }

        $contract->fill(collect($validated)->only(self::EMPLOYEE_CONTRACT_FIELDS)->all());
        $contract->nursery_id = $nursery->id;
        $contract->staff_id = $staff->id;
        $contract->status = 'draft';
        $contract->created_by = $contract->created_by ?: Auth::id();
        $contract->save();

        return redirect()->route('staff.contract', $staff)->with('status', 'Your part of the agreement has been saved. Your manager will complete it.');
    }

    private function contractFor(User $staff, $nursery): StaffContract
    {
        $contract = $staff->staffContract ?: new StaffContract(['nursery_id' => $nursery->id, 'staff_id' => $staff->id, 'status' => 'draft']);
        if (!$contract->exists) {
            $profile = $staff->staff_profile_details ?? [];
            $contract->fill([
                'employee_address' => data_get($profile, 'address'),
                'mobile_number' => data_get($profile, 'phone'),
                'emergency_contact_name' => data_get($profile, 'emergency_contact_name'),
                'emergency_contact_number' => data_get($profile, 'emergency_contact_phone'),
                'national_insurance_number' => data_get($profile, 'national_insurance_number'),
                'dbs_number' => data_get($profile, 'dbs_number'),
                'employment_start_date' => data_get($profile, 'start_date'),
                'job_title' => data_get($profile, 'job_title'),
                'employer_name' => $nursery->owner?->name ?: ($this->isSelf($staff) ? null : Auth::user()->name),
            ]);
        }
        return $contract;
    }

    private function referencesFor(User $staff, $nursery)
    {
        $saved = $staff->staffReferences()->get()->keyBy('reference_number');
        return collect([1, 2])->mapWithKeys(function ($number) use ($saved, $staff, $nursery) {
            $reference = $saved->get($number) ?: new StaffReference([
                'nursery_id' => $nursery->id, 'staff_id' => $staff->id, 'reference_number' => $number,
                'status' => 'draft', 'candidate_position' => data_get($staff->staff_profile_details, 'job_title'),
                'checked_by' => Auth::user()->name,
            ]);
            return [$number => $reference];
        });
    }

    private function requireCompleteContract(array $data): void
    {
        $labels = [
            'employee_address' => 'employee address', 'mobile_number' => 'mobile number',
            'emergency_contact_name' => 'emergency contact name', 'emergency_contact_number' => 'emergency contact number',
            'national_insurance_number' => 'National Insurance number', 'dbs_number' => 'DBS number',
            'employment_start_date' => 'employment start date', 'job_title' => 'job title',
            'total_hours_per_week' => 'total weekly hours', 'payment_per_hour' => 'hourly pay',
            'weekly_total' => 'weekly total', 'monthly_wage' => 'monthly wage',
            'bank_account_holder' => 'account holder name', 'bank_address' => 'bank account address',
            'bank_account_number' => 'account number', 'bank_sort_code' => 'sort code',
            'employee_signature' => 'employee signature', 'employee_signed_on' => 'employee signature date',
            'employer_name' => 'employer/childminder name', 'employer_signature' => 'employer signature',
            'employer_signed_on' => 'employer signature date',
        ];
        foreach ($labels as $field => $label) {
            if (blank($data[$field] ?? null)) {
                throw ValidationException::withMessages([$field => 'Enter the ' . $label . ' before completing the agreement.']);
            }
        }
        if (!collect($data['working_hours'] ?? [])->filter(fn ($value) => filled($value))->count()) {
            throw ValidationException::withMessages(['working_hours.monday' => 'Enter working hours for at least one weekday.']);
        }
        foreach (['payment_consent' => 'Confirm monthly wage payment consent.', 'holiday_terms_accepted' => 'Confirm the holiday terms.', 'key_worker_terms_accepted' => 'Confirm the responsibilities and employment terms.'] as $field => $message) {
            if (empty($data[$field])) throw ValidationException::withMessages([$field => $message]);
        }
    }

    private function requireCompleteReference(array $data, int $number): void
    {
        $labels = [
            'candidate_position' => 'position applied for', 'referee_name' => 'referee name',
            'referee_job_organisation' => 'referee job title/organisation', 'relationship_to_candidate' => 'relationship to candidate',
            'referee_email' => 'referee email', 'referee_phone' => 'referee telephone', 'known_duration' => 'known duration',
            'reliability_attendance' => 'reliability and attendance comment', 'professionalism_attitude' => 'professionalism and attitude comment',
            'children_colleagues' => 'children and colleagues comment', 'suitability_role' => 'role suitability comment',
            'safeguarding_concern' => 'safeguarding answer', 'recommendation' => 'recommendation',
            'referee_signature' => 'referee signature', 'referee_signed_on' => 'referee signature date',
            'checked_by' => 'checked by name', 'checked_on' => 'office check date', 'outcome' => 'office outcome',
        ];
        foreach ($labels as $field => $label) {
            if (blank($data[$field] ?? null)) {
                throw ValidationException::withMessages([$field => 'Complete the ' . $label . ' for Reference ' . $number . '.']);
            }
        }
        if (($data['safeguarding_concern'] ?? null) === 'yes' && blank($data['safeguarding_details'] ?? null)) {
            throw ValidationException::withMessages(['safeguarding_details' => 'Provide safeguarding details when Yes is selected.']);
        }
        if (empty($data['received'])) {
            throw ValidationException::withMessages(['received' => 'Confirm that Reference ' . $number . ' has been received.']);
        }
    }

    /** The owner, or (when $allowSelf) the staff member opening their own agreement. */
    private function authorizeStaff(User $staff, bool $allowSelf = false)
    {
        $user = Auth::user();
        abort_unless($user && ($user->role === 'nursery' || ($allowSelf && $this->isSelf($staff))), 403);
        $nursery = $user->nursery ?? $user->ownedNursery;
        abort_unless($nursery && $staff->role === 'staff' && (int) $staff->nursery_id === (int) $nursery->id, 403);
        return $nursery;
    }

    private function isSelf(User $staff): bool
    {
        $user = Auth::user();

        return $user && $user->role === 'staff' && (int) $user->id === (int) $staff->id;
    }
}
