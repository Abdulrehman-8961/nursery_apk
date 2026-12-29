<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\StaffRecordsController;
use App\Http\Requests\Api\V1\StaffAttendanceRequest;
use App\Http\Resources\V1\StaffAttendanceSessionResource;
use App\Models\StaffAttendanceSession;
use App\Models\User;
use App\Support\Api\ApiResponse;
use App\Support\Api\PublicFile;
use Illuminate\Http\Request;

class StaffAttendanceController extends ApiController
{
    /**
     * Query: date (Y-m-d, default today), staff_user_id. Staff users only see their own sessions.
     */
    public function index(Request $request)
    {
        $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'staff_user_id' => ['nullable', 'integer'],
        ]);

        $user = $request->user();
        $nursery = $this->nursery();
        $date = $request->input('date', now()->toDateString());
        $staffId = $user->role === 'staff' ? $user->id : $request->input('staff_user_id');

        $sessions = StaffAttendanceSession::query()
            ->with('room:id,name')
            ->where('nursery_id', $nursery->id)
            ->whereDate('session_date', $date)
            ->when($staffId, fn ($query) => $query->where('staff_user_id', $staffId))
            ->orderBy('checked_in_at')
            ->orderBy('id')
            ->get();

        $names = User::whereIn('id', $sessions->pluck('staff_user_id')->unique())->pluck('name', 'id');
        $sessions->each(fn ($session) => $session->setAttribute('staff_name', $names[$session->staff_user_id] ?? null));

        return ApiResponse::list($sessions, StaffAttendanceSessionResource::class, 'OK', [
            'date' => $date,
            'signed_in_now' => $sessions->filter(fn ($session) => $session->checked_in_at && !$session->checked_out_at)
                ->pluck('staff_user_id')->unique()->values(),
        ]);
    }

    /**
     * The website's Sign In / Out register: stats, every staff row with rooms, DBS/training
     * expiry and the latest AM / PM session. Query: date (Y-m-d, default today).
     */
    public function register(Request $request)
    {
        $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);
        $data = $this->forwarder()->viewData(StaffRecordsController::class, 'signInOut', $request->only('date'));
        abort_if($data === null, 404, 'Sign in / out is not available for this account.');

        $session = function (?StaffAttendanceSession $session, int $cycles) {
            return $session ? [
                'id' => $session->id,
                'room_id' => $session->room_id,
                'room_name' => $session->room?->name,
                'checked_in_at' => optional($session->checked_in_at)->toIso8601String(),
                'checked_out_at' => optional($session->checked_out_at)->toIso8601String(),
                'is_open' => $session->checked_in_at && !$session->checked_out_at,
                'cycles' => $cycles,
            ] : null;
        };

        return ApiResponse::success([
            'date' => $data['selectedDate'],
            'can_manage_staff' => (bool) $data['canManageStaff'],
            'stats' => $data['stats'],
            'rooms' => collect($data['rooms'])->map(fn ($room) => ['id' => $room->id, 'name' => $room->name])->values(),
            'staff' => collect($data['staff'])->map(fn (User $member) => [
                'id' => $member->id,
                'name' => $member->name,
                'email' => $member->email,
                'profile_image_url' => PublicFile::url($member->profile_image_path),
                'rooms' => $member->rooms->map(fn ($room) => ['id' => $room->id, 'name' => $room->name])->values(),
                'dbs_expiry_date' => optional($member->dbs_expiry_date)->toDateString(),
                'training_expiry_date' => optional($member->training_certificate_expiry_date)->toDateString(),
                'sessions' => collect(['am', 'pm'])->mapWithKeys(fn (string $period) => [
                    $period => $session(
                        $data['sessions']->get($member->id . ':' . $period),
                        (int) ($data['sessionCounts']->get($member->id . ':' . $period) ?? 0),
                    ),
                ]),
            ])->values(),
        ]);
    }

    /**
     * Sign a staff member in or out (AttendanceLogService via the web action).
     */
    public function store(StaffAttendanceRequest $request)
    {
        $result = $this->forwarder()->call(StaffRecordsController::class, 'storeAttendance', $request->validated());

        $session = StaffAttendanceSession::query()
            ->with('room:id,name')
            ->where('nursery_id', $this->nursery()->id)
            ->where('staff_user_id', $request->validated()['staff_user_id'])
            ->latest('updated_at')
            ->latest('id')
            ->first();
        $session?->setAttribute('staff_name', User::whereKey($request->validated()['staff_user_id'])->value('name'));

        return ApiResponse::success($session ? new StaffAttendanceSessionResource($session) : null, $result->message ?: 'Attendance saved.');
    }
}
