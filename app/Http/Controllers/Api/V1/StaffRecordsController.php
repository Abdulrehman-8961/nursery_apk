<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\StaffEmploymentController;
use App\Http\Controllers\StaffRecordsController as WebStaffRecordsController;
use App\Models\StaffContract;
use App\Models\StaffReference;
use App\Models\User;
use App\Support\Api\ApiResponse;
use App\Support\Api\PublicFile;
use Illuminate\Http\Request;

/**
 * The website's Staff records: DBS Records, Training Certificates, References, Contracts and
 * Key Children (read from the website pages' own rows), plus the employment agreement and the
 * two references for one staff member (owner only, written through StaffEmploymentController).
 */
class StaffRecordsController extends ApiController
{
    private const SECTIONS = [
        'dbs-records' => 'dbsRecords',
        'training-certificates' => 'trainingCertificates',
        'references' => 'references',
        'contracts' => 'contracts',
        'key-children' => 'keyChildren',
    ];

    /**
     * Query: room_id (key-children only).
     */
    public function section(Request $request, string $section)
    {
        abort_unless(isset(self::SECTIONS[$section]), 404, 'Unknown staff records section.');
        $request->validate(['room_id' => ['nullable', 'integer']]);
        $data = $this->forwarder()->viewData(WebStaffRecordsController::class, self::SECTIONS[$section], $request->only('room_id'));
        abort_if($data === null, 404, 'Staff records are not available for this account.');

        return ApiResponse::success([
            'section' => $section,
            'title' => $data['meta']['title'] ?? null,
            'subtitle' => $data['meta']['subtitle'] ?? null,
            'can_manage_staff' => (bool) $data['canManageStaff'],
            'stats' => $data['stats'],
            'rooms' => collect($data['rooms'])->map(fn ($room) => ['id' => $room->id, 'name' => $room->name])->values(),
            'selected_room_id' => $data['selectedRoomId'] ?: null,
            'rows' => collect($data['rows'])->map(fn (array $row) => [
                'staff' => [
                    'id' => $row['member']->id,
                    'name' => $row['member']->name,
                    'email' => $row['member']->email,
                    'profile_image_url' => PublicFile::url($row['member']->profile_image_path),
                ],
                'status' => $row['status'],
                'tone' => $this->tone($row['badge_class'] ?? ''),
                'needs_review' => (bool) $row['needs_review'],
                'details' => array_values(array_filter($row['details'] ?? [], 'is_string')),
            ])->values(),
        ]);
    }

    public function contract(User $staff)
    {
        // The owner, or the staff member on their own agreement (as on the website).
        $data = $this->employmentView('contract', $staff, true);
        $self = (bool) ($data['selfService'] ?? false);

        return ApiResponse::success([
            'staff' => ['id' => $staff->id, 'name' => $staff->name],
            'contract' => $this->contractPayload($data['contract']),
            'working_days' => StaffContract::WORKING_DAYS,
            // Staff fill in only these fields and cannot complete the agreement.
            'self_service' => $self,
            'editable_fields' => $self ? StaffEmploymentController::EMPLOYEE_CONTRACT_FIELDS : null,
        ]);
    }

    public function updateContract(Request $request, User $staff)
    {
        $this->forwarder()->call(StaffEmploymentController::class, 'updateContract', $request->except('_method'), [], [$staff], [], 'PUT');

        return $this->contract($staff->fresh())->setStatusCode(200);
    }

    public function references(User $staff)
    {
        $data = $this->employmentView('references', $staff);

        return ApiResponse::success([
            'staff' => ['id' => $staff->id, 'name' => $staff->name],
            'references' => collect($data['references'])->map(fn (StaffReference $reference, $number) => $this->referencePayload($reference, (int) $number))->values(),
            'safeguarding_options' => StaffReference::SAFEGUARDING_OPTIONS,
            'recommendations' => StaffReference::RECOMMENDATIONS,
            'outcomes' => StaffReference::OUTCOMES,
        ]);
    }

    public function updateReference(Request $request, User $staff, int $number)
    {
        abort_unless(in_array($number, [1, 2], true), 404);
        $this->forwarder()->call(StaffEmploymentController::class, 'updateReference', $request->except('_method'), [], [$staff, 'number' => $number], [], 'PUT');

        return $this->references($staff->fresh());
    }

    private function employmentView(string $method, User $staff, bool $allowSelf = false): array
    {
        $user = request()->user();
        $self = $allowSelf && $user->role === 'staff' && (int) $user->id === (int) $staff->id;
        abort_unless($user->role === 'nursery' || $self, 403, 'Only the nursery owner can open staff employment records.');
        abort_unless($staff->role === 'staff' && (int) $staff->nursery_id === $this->nursery()->id, 404);

        return $this->forwarder()->viewData(StaffEmploymentController::class, $method, [], [$staff]) ?? abort(404);
    }

    private function contractPayload(StaffContract $contract): array
    {
        $data = $contract->only([
            'status', 'employee_address', 'mobile_number', 'emergency_contact_name', 'emergency_contact_number',
            'national_insurance_number', 'dbs_number', 'job_title', 'working_hours', 'total_hours_per_week',
            'payment_per_hour', 'weekly_total', 'monthly_wage', 'bank_account_holder', 'bank_address',
            'bank_account_number', 'bank_sort_code', 'payment_consent', 'holiday_terms_accepted',
            'key_worker_terms_accepted', 'own_child_clause_applies', 'custom_terms', 'employee_signature',
            'employer_name', 'employer_signature',
        ]);
        foreach (['employment_start_date', 'employee_signed_on', 'employer_signed_on'] as $date) {
            $value = $contract->{$date};
            $data[$date] = $value ? \Illuminate\Support\Carbon::parse($value)->toDateString() : null;
        }
        foreach (['payment_consent', 'holiday_terms_accepted', 'key_worker_terms_accepted', 'own_child_clause_applies'] as $flag) {
            $data[$flag] = (bool) $data[$flag];
        }
        $data['working_hours'] = (object) ($data['working_hours'] ?? []);
        $data['exists'] = $contract->exists;
        $data['completed_at'] = optional($contract->completed_at)->toIso8601String();

        return $data;
    }

    private function referencePayload(StaffReference $reference, int $number): array
    {
        $data = $reference->only([
            'status', 'candidate_position', 'referee_name', 'referee_job_organisation', 'relationship_to_candidate',
            'referee_email', 'referee_phone', 'known_duration', 'reliability_attendance', 'professionalism_attitude',
            'children_colleagues', 'suitability_role', 'safeguarding_concern', 'safeguarding_details',
            'recommendation', 'referee_signature', 'received', 'checked_by', 'outcome', 'office_notes',
        ]);
        foreach (['referee_signed_on', 'checked_on'] as $date) {
            $value = $reference->{$date};
            $data[$date] = $value ? \Illuminate\Support\Carbon::parse($value)->toDateString() : null;
        }
        $data['received'] = (bool) $data['received'];
        $data['number'] = $number;
        $data['exists'] = $reference->exists;
        $data['completed_at'] = optional($reference->completed_at)->toIso8601String();

        return $data;
    }

    private function tone(string $badgeClass): string
    {
        return match (true) {
            str_contains($badgeClass, 'success') => 'green',
            str_contains($badgeClass, 'danger') => 'red',
            str_contains($badgeClass, 'warning') => 'amber',
            str_contains($badgeClass, 'info') => 'blue',
            default => 'slate',
        };
    }
}
