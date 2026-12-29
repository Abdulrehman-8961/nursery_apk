<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\Room;
use App\Support\KioskStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Section 6: kiosk mode for the door tablet. Just the children of one room, with Arrive and Leave.
 * Saving goes through the normal SignController@store, so it works exactly like the dashboard sign in/out.
 */
class KioskController extends Controller
{
    public function index()
    {
        $nursery = $this->resolveNursery();
        $rooms = Room::where('nursery_id', $nursery->id)->withCount('children')->orderBy('name')->get();

        if ($rooms->count() === 1) {
            return redirect()->route('kiosk.show', $rooms->first());
        }

        return view('kiosk.index', compact('nursery', 'rooms'));
    }

    public function show(Room $room)
    {
        $nursery = $this->resolveNursery();
        abort_unless((int) $room->nursery_id === (int) $nursery->id, 404);

        $children = Child::where('nursery_id', $nursery->id)
            ->where('room_id', $room->id)
            ->orderBy('name')
            ->get();

        $timezone = $nursery->timezone ?: config('app.timezone');

        return view('kiosk.show', [
            'nursery' => $nursery,
            'room' => $room,
            'children' => $children,
            'signedInIds' => $this->signedInChildIds($nursery->id, $room->id, $timezone),
            'timezone' => $timezone,
        ]);
    }

    /** Who is in right now, so a kiosk stays in step with sign-ins made on other devices. */
    public function status(Room $room)
    {
        $nursery = $this->resolveNursery();
        abort_unless((int) $room->nursery_id === (int) $nursery->id, 404);

        return response()->json([
            'signed_in_child_ids' => $this->signedInChildIds($nursery->id, $room->id, $nursery->timezone ?: config('app.timezone')),
        ]);
    }

    private function signedInChildIds(int $nurseryId, int $roomId, string $timezone): array
    {
        return KioskStatus::signedInChildIds($nurseryId, $roomId, $timezone);
    }

    private function resolveNursery()
    {
        $user = Auth::user();
        if (!$user || !in_array($user->role, ['nursery', 'staff'], true)) {
            abort(403);
        }

        $nursery = $user->nursery ?? $user->ownedNursery;
        abort_unless($nursery, 404);

        return $nursery;
    }
}
