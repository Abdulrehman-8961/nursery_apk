<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\StaffController as WebStaffController;
use App\Http\Requests\Api\V1\ListRequest;
use App\Http\Requests\Api\V1\StaffInviteRequest;
use App\Http\Requests\Api\V1\StaffStoreRequest;
use App\Http\Requests\Api\V1\StaffUpdateRequest;
use App\Http\Resources\V1\StaffInvitationResource;
use App\Http\Resources\V1\StaffResource;
use App\Models\StaffInvitation;
use App\Models\User;
use App\Support\Api\ApiResponse;

/**
 * Staff directory is readable by all nursery users (needed for schedules and attendance).
 * Creating, inviting, editing and removing staff is nursery-owner only, as on the web.
 */
class StaffController extends ApiController
{
    public function index(ListRequest $request)
    {
        $nursery = $this->nursery();
        $filters = $request->validated();

        $staff = User::query()
            ->with('rooms:id,name')
            ->where(fn ($query) => $query->where('nursery_id', $nursery->id)->orWhere('id', $nursery->user_id))
            ->whereIn('role', ['nursery', 'staff'])
            ->when($filters['search'] ?? null, fn ($query, $search) => $query->where('name', 'like', '%' . trim($search) . '%'))
            ->when($filters['room_id'] ?? null, fn ($query, $roomId) => $query->whereHas('rooms', fn ($rooms) => $rooms->where('rooms.id', $roomId)))
            ->orderByRaw("CASE WHEN role = 'nursery' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->paginate($request->perPage(50));

        return ApiResponse::list($staff, StaffResource::class);
    }

    public function show(User $staff)
    {
        $this->ensureNurseryMember($staff);

        return ApiResponse::success(new StaffResource($staff->load('rooms:id,name')));
    }

    public function store(StaffStoreRequest $request)
    {
        $input = $request->validated() + ['password_confirmation' => $request->input('password_confirmation')];
        $result = $this->forwarder()->call(WebStaffController::class, 'store', $input);
        $staffId = $this->redirectedId($result, 'staff');

        $staff = $staffId
            ? User::findOrFail($staffId)
            : User::where('email', $request->validated()['email'])->firstOrFail();

        return ApiResponse::created(new StaffResource($staff->load('rooms:id,name')), 'Staff member created.');
    }

    public function update(StaffUpdateRequest $request, User $staff)
    {
        $this->ensureStaff($staff);

        $current = [
            'name' => $staff->name,
            'dbs_expiry_date' => optional($staff->dbs_expiry_date)->toDateString(),
            'training_certificate_expiry_date' => optional($staff->training_certificate_expiry_date)->toDateString(),
            'staff_profile_details' => $staff->staff_profile_details ?? [],
            'rooms' => $staff->rooms()->pluck('rooms.id')->all(),
        ];
        $validated = $request->validated();
        if (isset($validated['staff_profile_details'])) {
            $validated['staff_profile_details'] = array_merge($current['staff_profile_details'], $validated['staff_profile_details']);
        }

        $this->forwarder()->call(WebStaffController::class, 'update', array_merge($current, $validated), [], [$staff]);

        return ApiResponse::success(new StaffResource($staff->fresh()->load('rooms:id,name')), 'Staff member updated.');
    }

    public function destroy(User $staff)
    {
        $this->ensureStaff($staff);

        $this->forwarder()->call(WebStaffController::class, 'destroy', [], [], [$staff], [], 'DELETE');

        return ApiResponse::success(null, 'Staff member removed.');
    }

    public function invitations()
    {
        $invitations = StaffInvitation::query()
            ->where('nursery_id', $this->nursery()->id)
            ->whereNull('accepted_at')
            ->latest()
            ->get();

        return ApiResponse::list($invitations, StaffInvitationResource::class);
    }

    /**
     * Emails an invitation link (same flow as the web "Invite staff").
     */
    public function invite(StaffInviteRequest $request)
    {
        $this->forwarder()->call(WebStaffController::class, 'invite', $request->validated());

        $invitation = StaffInvitation::where('nursery_id', $this->nursery()->id)
            ->where('email', $request->validated()['email'])
            ->latest('id')
            ->first();

        return ApiResponse::created($invitation ? new StaffInvitationResource($invitation) : null, 'Invitation sent.');
    }

    public function destroyInvitation(StaffInvitation $invitation)
    {
        abort_unless((int) $invitation->nursery_id === $this->nursery()->id, 404);

        $this->forwarder()->call(WebStaffController::class, 'destroyInvitation', [], [], [$invitation], [], 'DELETE');

        return ApiResponse::success(null, 'Invitation cancelled.');
    }

    private function ensureNurseryMember(User $user): void
    {
        $nursery = $this->nursery();
        abort_unless((int) $user->nursery_id === (int) $nursery->id || (int) $user->id === (int) $nursery->user_id, 404);
    }

    public function documents(User $staff)
    {
        $data = $this->forwarder()->viewData(\App\Http\Controllers\StaffDocumentController::class, 'index', [], [$staff]);
        return ApiResponse::success([
            'categories' => $data['categories'], 'can_manage' => $data['canManageStaff'],
            'documents' => $data['documents']->flatten(1)->map(fn ($document) => $document->only(['id', 'category', 'title', 'document_date', 'expires_at', 'original_name']))->values(),
        ]);
    }

    public function storeDocument(\Illuminate\Http\Request $request, User $staff)
    {
        $this->forwarder()->call(\App\Http\Controllers\StaffDocumentController::class, 'store', $request->except('_method'), $request->allFiles(), [$staff]);
        return ApiResponse::success(null, 'Document uploaded.');
    }

    public function destroyDocument(\App\Models\StaffDocument $document)
    {
        $this->forwarder()->call(\App\Http\Controllers\StaffDocumentController::class, 'destroy', [], [], [$document], [], 'DELETE');
        return ApiResponse::success(null, 'Document removed.');
    }

    private function ensureStaff(User $user): void
    {
        abort_unless($user->role === 'staff' && (int) $user->nursery_id === $this->nursery()->id, 404);
    }
}
