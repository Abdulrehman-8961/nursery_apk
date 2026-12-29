<?php

namespace App\Http\Controllers;

use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RoomController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function create()
    {
        $user = Auth::user();

        $nursery = $this->resolveNursery($user);

        if (!$nursery) {
            return redirect()->route('nurseries.create');
        }

        if (!$user->nursery_id) {
            $user->nursery_id = $nursery->id;
            $user->save();
        }

        $nursery->load(['rooms' => fn ($query) => $query->withoutGlobalScope('visible')->withCount('children')->orderBy('name')]);

        return view('rooms.create', compact('nursery'));
    }

    public function edit(Room $room)
    {
        $user = Auth::user();

        $nursery = $this->resolveNursery($user);

        if (!$nursery || $room->nursery_id !== $nursery->id) {
            abort(403);
        }

        return view('rooms.edit', compact('room'));
    }

    public function store(Request $request)
    {
        $user = Auth::user();

        $nursery = $this->resolveNursery($user);
        if (!$nursery) {
            return redirect()->route('nurseries.create');
        }

        $this->normalizeTimeInputs($request, ['ratio_time_from', 'ratio_time_to']);

        $validated = $request->validate([
            'name' => \App\Support\RoomName::rules($nursery->id),
            'is_visible' => ['nullable', 'boolean'],
            'short_description' => ['nullable', 'string', 'max:255'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:500'],
            'ratio_type' => ['nullable', 'string', 'in:by_time,without_time'],
            'ratio_teachers' => ['nullable', 'integer', 'min:1', 'max:200', 'required_if:ratio_type,without_time'],
            'ratio_children' => ['nullable', 'integer', 'min:1', 'max:500', 'required_if:ratio_type,without_time'],
            'ratio_time_from' => ['nullable', 'date_format:H:i', 'required_if:ratio_type,by_time'],
            'ratio_time_to' => ['nullable', 'date_format:H:i', 'required_if:ratio_type,by_time'],
            'ratio_time_teachers' => ['nullable', 'integer', 'min:1', 'max:200', 'required_if:ratio_type,by_time'],
            'ratio_time_children' => ['nullable', 'integer', 'min:1', 'max:500', 'required_if:ratio_type,by_time'],
            'age_group' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $room = Room::create([
            'nursery_id' => $nursery->id,
            'name' => $validated['name'],
            'is_visible' => $request->has('is_visible') ? $request->boolean('is_visible') : true,
            'short_description' => $validated['short_description'] ?? null,
            'capacity' => $validated['capacity'] ?? null,
            'ratio_type' => $validated['ratio_type'] ?? null,
            'ratio_teachers' => $validated['ratio_teachers'] ?? null,
            'ratio_children' => $validated['ratio_children'] ?? null,
            'ratio_time_from' => $validated['ratio_time_from'] ?? null,
            'ratio_time_to' => $validated['ratio_time_to'] ?? null,
            'ratio_time_teachers' => $validated['ratio_time_teachers'] ?? null,
            'ratio_time_children' => $validated['ratio_time_children'] ?? null,
            'age_group' => $validated['age_group'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Room added.',
                'room' => $room,
            ]);
        }

        return redirect()->route('rooms.create')->with('status', 'Room added.');
    }

    public function update(Request $request, Room $room)
    {
        $user = Auth::user();

        $nursery = $this->resolveNursery($user);

        if (!$nursery || $room->nursery_id !== $nursery->id) {
            abort(403);
        }

        $this->normalizeTimeInputs($request, ['ratio_time_from', 'ratio_time_to']);

        $validated = $request->validate([
            'name' => \App\Support\RoomName::rules($nursery->id, $room->id),
            'is_visible' => ['nullable', 'boolean'],
            'short_description' => ['nullable', 'string', 'max:255'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:500'],
            'ratio_type' => ['nullable', 'string', 'in:by_time,without_time'],
            'ratio_teachers' => ['nullable', 'integer', 'min:1', 'max:200', 'required_if:ratio_type,without_time'],
            'ratio_children' => ['nullable', 'integer', 'min:1', 'max:500', 'required_if:ratio_type,without_time'],
            'ratio_time_from' => ['nullable', 'date_format:H:i', 'required_if:ratio_type,by_time'],
            'ratio_time_to' => ['nullable', 'date_format:H:i', 'required_if:ratio_type,by_time'],
            'ratio_time_teachers' => ['nullable', 'integer', 'min:1', 'max:200', 'required_if:ratio_type,by_time'],
            'ratio_time_children' => ['nullable', 'integer', 'min:1', 'max:500', 'required_if:ratio_type,by_time'],
            'age_group' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $room->update([
            'name' => $validated['name'],
            'is_visible' => $request->has('is_visible') ? $request->boolean('is_visible') : $room->is_visible,
            'short_description' => $validated['short_description'] ?? null,
            'capacity' => $validated['capacity'] ?? null,
            'ratio_type' => $validated['ratio_type'] ?? null,
            'ratio_teachers' => $validated['ratio_teachers'] ?? null,
            'ratio_children' => $validated['ratio_children'] ?? null,
            'ratio_time_from' => $validated['ratio_time_from'] ?? null,
            'ratio_time_to' => $validated['ratio_time_to'] ?? null,
            'ratio_time_teachers' => $validated['ratio_time_teachers'] ?? null,
            'ratio_time_children' => $validated['ratio_time_children'] ?? null,
            'age_group' => $validated['age_group'] ?? null,
            'notes' => $validated['notes'] ?? null,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Room updated.',
                'room' => $room,
            ]);
        }

        return redirect()->route('rooms.edit', $room)->with('status', 'Room updated.');
    }

    /**
     * Deletes a room (owner only). Blocked while children are in it; logs keep their history
     * and simply lose the room link, and the room's dashboard layout is removed.
     */
    public function destroy(Room $room)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);
        if (!$nursery || $room->nursery_id !== $nursery->id || $user->role !== 'nursery') {
            abort(403);
        }

        $children = \App\Models\Child::where('room_id', $room->id)->count();
        if ($children > 0) {
            $message = "{$room->name} still has {$children} " . ($children === 1 ? 'child' : 'children') . '. Move them to another room before deleting it.';
            if (request()->expectsJson()) {
                return response()->json(['message' => $message, 'errors' => ['room' => [$message]]], 422);
            }

            return redirect()->route('rooms.create')->withErrors(['room' => $message]);
        }

        \App\Models\HomeCustomization::where('room_id', $room->id)->delete();
        $name = $room->name;
        $room->delete();

        if (request()->expectsJson()) {
            return response()->json(['message' => "{$name} deleted."]);
        }

        return redirect()->route('rooms.create')->with('status', "{$name} deleted.");
    }

    private function normalizeTimeInputs(Request $request, array $fields)
    {
        foreach ($fields as $field) {
            $value = $request->input($field);
            if (is_string($value) && preg_match('/^\d{2}:\d{2}:\d{2}$/', $value)) {
                $request->merge([$field => substr($value, 0, 5)]);
            }
        }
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
}
