<?php

namespace App\Http\Controllers;

use App\Models\Behavior;
use App\Models\Child;
use App\Models\Room;
use App\Services\StaffActionLogService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BehaviorController extends Controller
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
            'behavior_children' => ['required', 'array', 'min:1'],
            'behavior_children.*' => ['integer', 'exists:children,id'],
            'behavior_date' => ['nullable', 'date'],
            'behavior_time' => ['nullable', 'date_format:H:i'],
            'behavior_all_day' => ['nullable', 'boolean'],
            'behavior_type' => ['required', 'string', 'max:50'],
            'behavior_note' => ['nullable', 'string', 'max:255'],
            'behavior_note_extra' => ['nullable', 'string', 'max:5000'],
            'behavior_staff_only' => ['nullable', 'boolean'],
            'behavior_private_notes' => ['nullable', 'string', 'max:5000'],
            'behavior_images' => ['nullable', 'array'],
            'behavior_images.*' => ['image_or_heic', 'max:10240'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['behavior_children'])
            ->pluck('id')
            ->toArray();

        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $allDay = $request->boolean('behavior_all_day');

        $recordedAt = null;
        if (!empty($validated['behavior_date']) || !empty($validated['behavior_time'])) {
            $datePart = $validated['behavior_date'] ?? now()->toDateString();
            if ($allDay) {
                $recordedAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} 00:00");
            } else {
                $timePart = $validated['behavior_time'] ?? now()->format('H:i');
                $recordedAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
            }
        }

        $imagePaths = [];
        foreach ($request->file('behavior_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'behavior-images');
        }

        $behavior = Behavior::create([
            'nursery_id' => $nursery->id,
            'room_id' => $roomId,
            'user_id' => $user->id,
            'recorded_at' => $recordedAt,
            'all_day' => $allDay,
            'behavior_type' => $validated['behavior_type'],
            'note' => $validated['behavior_note'] ?? null,
            'extra_note' => $validated['behavior_note_extra'] ?? null,
            'staff_only' => $request->boolean('behavior_staff_only'),
            'private_notes' => $validated['behavior_private_notes'] ?? null,
            'image_paths' => $imagePaths,
        ]);

        $behavior->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            $summary = collect([
                !empty($behavior->behavior_type) ? ('Type: ' . $behavior->behavior_type) : null,
                $behavior->all_day ? 'Body: All day event' : null,
                !empty($behavior->note) ? ('Note: ' . $behavior->note) : null,
                !empty($behavior->extra_note) ? ('Extra Note: ' . $behavior->extra_note) : null,
            ])->filter()->implode(' | ');

            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'created',
                'behavior',
                $behavior->id,
                $childIds,
                $behavior->recorded_at ?? $behavior->created_at,
                [
                    'summary' => $summary,
                    'type' => $behavior->behavior_type,
                    'note' => $behavior->note,
                    'extra_note' => $behavior->extra_note,
                ]
            );
        }

        return response()->json([
            'id' => $behavior->id,
            'message' => 'Behavior saved.',
        ]);
    }

    public function update(Request $request, Behavior $behavior)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($behavior->nursery_id !== $nursery->id) {
            abort(403);
        }

        $validated = $request->validate([
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'behavior_children' => ['required', 'array', 'min:1'],
            'behavior_children.*' => ['integer', 'exists:children,id'],
            'behavior_date' => ['nullable', 'date'],
            'behavior_time' => ['nullable', 'date_format:H:i'],
            'behavior_all_day' => ['nullable', 'boolean'],
            'behavior_type' => ['required', 'string', 'max:50'],
            'behavior_note' => ['nullable', 'string', 'max:255'],
            'behavior_note_extra' => ['nullable', 'string', 'max:5000'],
            'behavior_staff_only' => ['nullable', 'boolean'],
            'behavior_private_notes' => ['nullable', 'string', 'max:5000'],
            'behavior_images' => ['nullable', 'array'],
            'behavior_images.*' => ['image_or_heic', 'max:10240'],
            'remove_behavior_images' => ['nullable', 'array'],
            'remove_behavior_images.*' => ['string'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['behavior_children'])
            ->pluck('id')
            ->toArray();

        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $allDay = $request->boolean('behavior_all_day');

        $recordedAt = null;
        if (!empty($validated['behavior_date']) || !empty($validated['behavior_time'])) {
            $datePart = $validated['behavior_date'] ?? now()->toDateString();
            if ($allDay) {
                $recordedAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} 00:00");
            } else {
                $timePart = $validated['behavior_time'] ?? now()->format('H:i');
                $recordedAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
            }
        }

        $imagePaths = $behavior->image_paths ?? [];
        $removeImages = $request->input('remove_behavior_images', []);
        if (!empty($removeImages)) {
            $imagePaths = array_values(array_filter($imagePaths, function ($path) use ($removeImages) {
                return !in_array($path, $removeImages, true);
            }));
            foreach ($removeImages as $path) {
                if ($path) {
                    $this->deleteUpload($path);
                }
            }
        }
        foreach ($request->file('behavior_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'behavior-images');
        }

        $behavior->update([
            'room_id' => $roomId,
            'recorded_at' => $recordedAt,
            'all_day' => $allDay,
            'behavior_type' => $validated['behavior_type'],
            'note' => $validated['behavior_note'] ?? null,
            'extra_note' => $validated['behavior_note_extra'] ?? null,
            'staff_only' => $request->boolean('behavior_staff_only'),
            'private_notes' => $validated['behavior_private_notes'] ?? null,
            'image_paths' => $imagePaths,
        ]);

        $behavior->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            $summary = collect([
                !empty($behavior->behavior_type) ? ('Type: ' . $behavior->behavior_type) : null,
                $behavior->all_day ? 'Body: All day event' : null,
                !empty($behavior->note) ? ('Note: ' . $behavior->note) : null,
                !empty($behavior->extra_note) ? ('Extra Note: ' . $behavior->extra_note) : null,
            ])->filter()->implode(' | ');

            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'updated',
                'behavior',
                $behavior->id,
                $childIds,
                $behavior->recorded_at ?? $behavior->updated_at,
                [
                    'summary' => $summary,
                    'type' => $behavior->behavior_type,
                    'note' => $behavior->note,
                    'extra_note' => $behavior->extra_note,
                ]
            );
        }

        return response()->json([
            'id' => $behavior->id,
            'message' => 'Behavior updated.',
        ]);
    }

    public function destroy(Behavior $behavior)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($behavior->nursery_id !== $nursery->id) {
            abort(403);
        }

        foreach ($behavior->image_paths ?? [] as $path) {
            if ($path) {
                $this->deleteUpload($path);
            }
        }

        $behavior->delete();

        return response()->json(['message' => 'Behavior deleted.']);
    }

    public function show(Behavior $behavior)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($behavior->nursery_id !== $nursery->id) {
            abort(403);
        }

        $behavior->load(['children', 'user', 'room']);

        return view('behaviors.show', compact('behavior'));
    }

    private function storeUpload($file, string $folder): string
    {
        $destination = public_path('uploads/' . $folder);
        if (!is_dir($destination)) {
            mkdir($destination, 0755, true);
        }
        $filename = uniqid('behavior_', true) . '.' . $file->getClientOriginalExtension();
        $file->move($destination, $filename);
        return 'uploads/' . $folder . '/' . $filename;
    }

    private function deleteUpload(string $path): void
    {
        $fullPath = public_path($path);
        if (is_file($fullPath)) {
            @unlink($fullPath);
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
