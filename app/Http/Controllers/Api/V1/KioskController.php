<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Child;
use App\Models\Room;
use App\Support\Api\ApiResponse;
use App\Support\Api\CurrentNursery;
use App\Support\Api\PublicFile;
use App\Support\KioskStatus;
use Carbon\Carbon;

/**
 * The website's door kiosk (/kiosk/{room}) for the app: one room's children and who is in.
 * Arrive and Leave are saved with POST /logs/attendance, which runs the same SignController@store
 * as the website kiosk.
 */
class KioskController extends ApiController
{
    public function show(Room $room)
    {
        CurrentNursery::ensureOwns($room);
        $nursery = $this->nursery();
        $timezone = $nursery->timezone ?: config('app.timezone');

        $children = Child::where('nursery_id', $nursery->id)
            ->where('room_id', $room->id)
            ->orderBy('name')
            ->get(['id', 'name', 'photo_path']);

        return ApiResponse::success([
            'room' => ['id' => $room->id, 'name' => $room->name],
            'nursery_name' => $nursery->name,
            'timezone' => $timezone,
            // The nursery's own date and time, sent back with Arrive / Leave like the website does.
            'now' => Carbon::now($timezone)->format('Y-m-d H:i'),
            'children' => $children->map(fn (Child $child) => [
                'id' => $child->id,
                'name' => $child->name,
                'photo_url' => PublicFile::url($child->photo_path),
            ])->values(),
            'signed_in_child_ids' => KioskStatus::signedInChildIds($nursery->id, $room->id, $timezone),
        ]);
    }
}
