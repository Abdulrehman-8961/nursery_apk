<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\NameToFace;
use App\Models\Room;
use App\Services\StaffActionLogService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NameToFaceController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        $validated = $request->validate([
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'name_to_face_children' => ['required', 'array', 'min:1'],
            'name_to_face_children.*' => ['integer', 'exists:children,id'],
            'name_to_face_date' => ['nullable', 'date'],
            'name_to_face_time' => ['nullable', 'date_format:H:i'],
            'name_to_face_target_room' => ['nullable', 'boolean'],
            'name_to_face_target_playground' => ['nullable', 'boolean'],
            'name_to_face_scope' => ['nullable', 'in:in,all'],
            'name_to_face_note' => ['nullable', 'string', 'max:5000'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['name_to_face_children'])
            ->pluck('id')
            ->toArray();
        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $targetRoom = $request->boolean('name_to_face_target_room');
        $targetPlayground = $request->boolean('name_to_face_target_playground');
        if (!$targetRoom && !$targetPlayground) {
            return response()->json(['message' => 'Select at least one location (Room or Playground).'], 422);
        }

        $recordedAt = null;
        if (!empty($validated['name_to_face_date']) || !empty($validated['name_to_face_time'])) {
            $datePart = $validated['name_to_face_date'] ?? now()->toDateString();
            $timePart = $validated['name_to_face_time'] ?? now()->format('H:i');
            $recordedAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $entry = NameToFace::create([
            'nursery_id' => $nursery->id,
            'room_id' => $roomId,
            'user_id' => $user->id,
            'recorded_at' => $recordedAt,
            'target_room' => $targetRoom,
            'target_playground' => $targetPlayground,
            'selected_scope' => $validated['name_to_face_scope'] ?? 'all',
            'selected_count' => count($childIds),
            'note' => $validated['name_to_face_note'] ?? null,
        ]);

        $entry->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            $locations = collect([
                $entry->target_room ? 'Room' : null,
                $entry->target_playground ? 'Playground' : null,
            ])->filter()->implode(', ');

            $summary = collect([
                !empty($entry->selected_scope) ? ('Type: ' . ($entry->selected_scope === 'in' ? 'In room children' : 'All children')) : null,
                $locations !== '' ? ('Body: Locations: ' . $locations) : null,
                !empty($entry->note) ? ('Note: ' . $entry->note) : null,
            ])->filter()->implode(' | ');

            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'created',
                'name_to_face',
                $entry->id,
                $childIds,
                $entry->recorded_at ?? $entry->created_at,
                [
                    'summary' => $summary,
                    'type' => $entry->selected_scope === 'in' ? 'In room children' : 'All children',
                    'note' => $entry->note,
                ]
            );
        }

        return response()->json([
            'id' => $entry->id,
            'message' => 'Name to Face saved.',
        ]);
    }

    public function update(Request $request, NameToFace $nameToFace)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($nameToFace->nursery_id !== $nursery->id) {
            abort(403);
        }

        $validated = $request->validate([
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'name_to_face_children' => ['required', 'array', 'min:1'],
            'name_to_face_children.*' => ['integer', 'exists:children,id'],
            'name_to_face_date' => ['nullable', 'date'],
            'name_to_face_time' => ['nullable', 'date_format:H:i'],
            'name_to_face_target_room' => ['nullable', 'boolean'],
            'name_to_face_target_playground' => ['nullable', 'boolean'],
            'name_to_face_scope' => ['nullable', 'in:in,all'],
            'name_to_face_note' => ['nullable', 'string', 'max:5000'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['name_to_face_children'])
            ->pluck('id')
            ->toArray();
        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $targetRoom = $request->boolean('name_to_face_target_room');
        $targetPlayground = $request->boolean('name_to_face_target_playground');
        if (!$targetRoom && !$targetPlayground) {
            return response()->json(['message' => 'Select at least one location (Room or Playground).'], 422);
        }

        $recordedAt = null;
        if (!empty($validated['name_to_face_date']) || !empty($validated['name_to_face_time'])) {
            $datePart = $validated['name_to_face_date'] ?? now()->toDateString();
            $timePart = $validated['name_to_face_time'] ?? now()->format('H:i');
            $recordedAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $nameToFace->update([
            'room_id' => $roomId,
            'recorded_at' => $recordedAt,
            'target_room' => $targetRoom,
            'target_playground' => $targetPlayground,
            'selected_scope' => $validated['name_to_face_scope'] ?? 'all',
            'selected_count' => count($childIds),
            'note' => $validated['name_to_face_note'] ?? null,
        ]);

        $nameToFace->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            $locations = collect([
                $nameToFace->target_room ? 'Room' : null,
                $nameToFace->target_playground ? 'Playground' : null,
            ])->filter()->implode(', ');

            $summary = collect([
                !empty($nameToFace->selected_scope) ? ('Type: ' . ($nameToFace->selected_scope === 'in' ? 'In room children' : 'All children')) : null,
                $locations !== '' ? ('Body: Locations: ' . $locations) : null,
                !empty($nameToFace->note) ? ('Note: ' . $nameToFace->note) : null,
            ])->filter()->implode(' | ');

            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'updated',
                'name_to_face',
                $nameToFace->id,
                $childIds,
                $nameToFace->recorded_at ?? $nameToFace->updated_at,
                [
                    'summary' => $summary,
                    'type' => $nameToFace->selected_scope === 'in' ? 'In room children' : 'All children',
                    'note' => $nameToFace->note,
                ]
            );
        }

        return response()->json([
            'id' => $nameToFace->id,
            'message' => 'Name to Face updated.',
        ]);
    }

    public function destroy(NameToFace $nameToFace)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($nameToFace->nursery_id !== $nursery->id) {
            abort(403);
        }

        $nameToFace->delete();

        return response()->json(['message' => 'Name to Face deleted.']);
    }

    public function show(NameToFace $nameToFace)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($nameToFace->nursery_id !== $nursery->id) {
            abort(403);
        }

        $nameToFace->load(['children', 'user', 'room']);

        return view('name_to_faces.show', ['entry' => $nameToFace]);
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
