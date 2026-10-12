<?php

namespace App\Services;

use App\Models\ChildAttendanceSession;
use App\Models\StaffAttendanceSession;
use Carbon\Carbon;

class AttendanceLogService
{
    public function checkInChild(int $nurseryId, int $childId, ?int $roomId, ?int $recordedByUserId, Carbon $at, string $period, ?string $note = null): ChildAttendanceSession
    {
        $session = ChildAttendanceSession::updateOrCreate(
            [
                'child_id' => $childId,
                'session_date' => $at->toDateString(),
                'period' => $period,
            ],
            [
                'nursery_id' => $nurseryId,
                'room_id' => $roomId,
                'recorded_by_user_id' => $recordedByUserId,
                'checked_in_at' => $at,
                'note' => $note,
            ]
        );

        if (!$session->checked_out_at || $session->checked_out_at->lt($at)) {
            // Leave checked_out_at as-is; check-out is explicit.
        }

        return $session;
    }

    public function checkOutChild(int $nurseryId, int $childId, ?int $roomId, ?int $recordedByUserId, Carbon $at, string $period, ?string $note = null): ChildAttendanceSession
    {
        return ChildAttendanceSession::updateOrCreate(
            [
                'child_id' => $childId,
                'session_date' => $at->toDateString(),
                'period' => $period,
            ],
            [
                'nursery_id' => $nurseryId,
                'room_id' => $roomId,
                'recorded_by_user_id' => $recordedByUserId,
                'checked_out_at' => $at,
                'note' => $note,
            ]
        );
    }

    public function checkInStaff(int $nurseryId, int $staffUserId, ?int $roomId, ?int $recordedByUserId, Carbon $at, string $period, ?string $note = null): StaffAttendanceSession
    {
        return StaffAttendanceSession::updateOrCreate(
            [
                'staff_user_id' => $staffUserId,
                'session_date' => $at->toDateString(),
                'period' => $period,
            ],
            [
                'nursery_id' => $nurseryId,
                'room_id' => $roomId,
                'recorded_by_user_id' => $recordedByUserId,
                'checked_in_at' => $at,
                'note' => $note,
            ]
        );
    }

    public function checkOutStaff(int $nurseryId, int $staffUserId, ?int $roomId, ?int $recordedByUserId, Carbon $at, string $period, ?string $note = null): StaffAttendanceSession
    {
        return StaffAttendanceSession::updateOrCreate(
            [
                'staff_user_id' => $staffUserId,
                'session_date' => $at->toDateString(),
                'period' => $period,
            ],
            [
                'nursery_id' => $nurseryId,
                'room_id' => $roomId,
                'recorded_by_user_id' => $recordedByUserId,
                'checked_out_at' => $at,
                'note' => $note,
            ]
        );
    }
}

