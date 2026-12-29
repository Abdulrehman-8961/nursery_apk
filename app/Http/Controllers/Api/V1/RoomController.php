<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\RoomController as WebRoomController;
use App\Http\Requests\Api\V1\RoomRequest;
use App\Http\Resources\V1\RoomResource;
use App\Models\Room;
use App\Support\Api\ApiResponse;
use App\Support\Api\CurrentNursery;
use Illuminate\Http\Request;

/**
 * Rooms. Create, update and delete run through the web RoomController (delete: owner only,
 * refused with 422 while children are in the room).
 */
class RoomController extends ApiController
{
    private const FIELDS = [
        'name', 'is_visible', 'short_description', 'capacity', 'age_group', 'notes', 'ratio_type', 'ratio_teachers',
        'ratio_children', 'ratio_time_from', 'ratio_time_to', 'ratio_time_teachers', 'ratio_time_children',
    ];

    /**
     * Query: include_hidden=1 to include rooms hidden from the dashboard.
     */
    public function index(Request $request)
    {
        $rooms = Room::query()
            ->when($request->boolean('include_hidden'), fn ($query) => $query->withoutGlobalScope('visible'))
            ->where('nursery_id', $this->nursery()->id)
            ->withCount(['children', 'staff'])
            ->orderBy('name')
            ->get();

        return ApiResponse::list($rooms, RoomResource::class);
    }

    public function show(Room $room)
    {
        CurrentNursery::ensureOwns($room);

        return ApiResponse::success(new RoomResource($room->loadCount(['children', 'staff'])));
    }

    public function store(RoomRequest $request)
    {
        $result = $this->forwarder()->call(WebRoomController::class, 'store', $request->validated());
        if (!$result->ok()) {
            return $result->errorResponse();
        }

        $room = Room::withoutGlobalScope('visible')->findOrFail($result->data['room']['id']);

        return ApiResponse::created(new RoomResource($room->loadCount(['children', 'staff'])), 'Room added.');
    }

    public function update(RoomRequest $request, Room $room)
    {
        CurrentNursery::ensureOwns($room);

        $current = collect($room->only(self::FIELDS))
            ->map(fn ($value, $key) => $key === 'is_visible' ? (int) $value : $value)
            ->map(fn ($value) => is_string($value) && preg_match('/^\d{2}:\d{2}:\d{2}$/', $value) ? substr($value, 0, 5) : $value)
            ->all();

        $result = $this->forwarder()->call(WebRoomController::class, 'update', array_merge($current, $request->validated()), [], [$room]);
        if (!$result->ok()) {
            return $result->errorResponse();
        }

        $room = Room::withoutGlobalScope('visible')->findOrFail($room->id);

        return ApiResponse::success(new RoomResource($room->loadCount(['children', 'staff'])), 'Room updated.');
    }

    public function destroy(Room $room)
    {
        CurrentNursery::ensureOwns($room);

        $result = $this->forwarder()->call(WebRoomController::class, 'destroy', [], [], [$room], [], 'DELETE');
        if (!$result->ok()) {
            return $result->errorResponse();
        }

        return ApiResponse::success(null, $result->message ?: 'Room deleted.');
    }
}
