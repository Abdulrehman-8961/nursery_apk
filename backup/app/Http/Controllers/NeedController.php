<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\Need;
use App\Models\Room;
use App\Services\StaffActionLogService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NeedController extends Controller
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
            'need_children' => ['required', 'array', 'min:1'],
            'need_children.*' => ['integer', 'exists:children,id'],
            'need_date' => ['nullable', 'date'],
            'need_time' => ['nullable', 'date_format:H:i'],
            'need_items' => ['nullable', 'array'],
            'need_items.*' => ['string', 'max:50'],
            'need_note' => ['nullable', 'string', 'max:255'],
            'need_note_extra' => ['nullable', 'string', 'max:5000'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['need_children'])
            ->pluck('id')
            ->toArray();

        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $recordedAt = null;
        if (!empty($validated['need_date']) || !empty($validated['need_time'])) {
            $datePart = $validated['need_date'] ?? now()->toDateString();
            $timePart = $validated['need_time'] ?? now()->format('H:i');
            $recordedAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $items = array_values(array_filter($validated['need_items'] ?? [], fn ($value) => trim((string) $value) !== ''));

        $need = Need::create([
            'nursery_id' => $nursery->id,
            'room_id' => $roomId,
            'user_id' => $user->id,
            'recorded_at' => $recordedAt,
            'need_items' => $items,
            'note' => $validated['need_note'] ?? null,
            'extra_note' => $validated['need_note_extra'] ?? null,
        ]);

        $need->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            $itemsSummary = implode(', ', array_values(array_filter((array) ($need->need_items ?? []))));
            $summary = collect([
                $itemsSummary !== '' ? ('Body: Items: ' . $itemsSummary) : null,
                !empty($need->note) ? ('Note: ' . $need->note) : null,
                !empty($need->extra_note) ? ('Extra Note: ' . $need->extra_note) : null,
            ])->filter()->implode(' | ');

            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'created',
                'need',
                $need->id,
                $childIds,
                $need->recorded_at ?? $need->created_at,
                [
                    'summary' => $summary,
                    'note' => $need->note,
                    'extra_note' => $need->extra_note,
                ]
            );
        }

        return response()->json([
            'id' => $need->id,
            'message' => 'Need saved.',
        ]);
    }

    public function update(Request $request, Need $need)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($need->nursery_id !== $nursery->id) {
            abort(403);
        }

        $validated = $request->validate([
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'need_children' => ['required', 'array', 'min:1'],
            'need_children.*' => ['integer', 'exists:children,id'],
            'need_date' => ['nullable', 'date'],
            'need_time' => ['nullable', 'date_format:H:i'],
            'need_items' => ['nullable', 'array'],
            'need_items.*' => ['string', 'max:50'],
            'need_note' => ['nullable', 'string', 'max:255'],
            'need_note_extra' => ['nullable', 'string', 'max:5000'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['need_children'])
            ->pluck('id')
            ->toArray();

        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $recordedAt = null;
        if (!empty($validated['need_date']) || !empty($validated['need_time'])) {
            $datePart = $validated['need_date'] ?? now()->toDateString();
            $timePart = $validated['need_time'] ?? now()->format('H:i');
            $recordedAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $items = array_values(array_filter($validated['need_items'] ?? [], fn ($value) => trim((string) $value) !== ''));

        $need->update([
            'room_id' => $roomId,
            'recorded_at' => $recordedAt,
            'need_items' => $items,
            'note' => $validated['need_note'] ?? null,
            'extra_note' => $validated['need_note_extra'] ?? null,
        ]);

        $need->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            $itemsSummary = implode(', ', array_values(array_filter((array) ($need->need_items ?? []))));
            $summary = collect([
                $itemsSummary !== '' ? ('Body: Items: ' . $itemsSummary) : null,
                !empty($need->note) ? ('Note: ' . $need->note) : null,
                !empty($need->extra_note) ? ('Extra Note: ' . $need->extra_note) : null,
            ])->filter()->implode(' | ');

            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'updated',
                'need',
                $need->id,
                $childIds,
                $need->recorded_at ?? $need->updated_at,
                [
                    'summary' => $summary,
                    'note' => $need->note,
                    'extra_note' => $need->extra_note,
                ]
            );
        }

        return response()->json([
            'id' => $need->id,
            'message' => 'Need updated.',
        ]);
    }

    public function destroy(Need $need)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($need->nursery_id !== $nursery->id) {
            abort(403);
        }

        $need->delete();

        return response()->json(['message' => 'Need deleted.']);
    }

    public function show(Need $need)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($need->nursery_id !== $nursery->id) {
            abort(403);
        }

        $need->load(['children', 'user', 'room']);

        return view('needs.show', compact('need'));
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
