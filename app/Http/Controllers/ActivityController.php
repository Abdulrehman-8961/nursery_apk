<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Child;
use App\Models\Room;
use App\Services\StaffActionLogService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ActivityController extends Controller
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
            'activity_children' => ['required', 'array', 'min:1'],
            'activity_children.*' => ['integer', 'exists:children,id'],
            'activity_date' => ['nullable', 'date'],
            'activity_start_time' => ['nullable', 'date_format:H:i'],
            'activity_end_time' => ['nullable', 'date_format:H:i'],
            'activity_duration_hours' => ['nullable', 'integer', 'min:0'],
            'activity_duration_minutes' => ['nullable', 'integer', 'min:0', 'max:59'],
            'activity_type' => ['nullable', 'string', 'max:100'],
            'activity_reaction' => ['nullable', 'string', 'max:20'],
            'activity_note' => ['nullable', 'string', 'max:5000'],
            'activity_note_extra' => ['nullable', 'string', 'max:5000'],
            'activity_portfolio' => ['nullable'],
            'activity_images' => ['nullable', 'array'],
            'activity_images.*' => ['image_or_heic', 'max:10240'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['activity_children'])
            ->pluck('id')
            ->toArray();

        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $activityDate = null;
        if (!empty($validated['activity_date'])) {
            $activityDate = Carbon::parse($validated['activity_date']);
        }

        $startAt = null;
        if (!empty($validated['activity_date']) || !empty($validated['activity_start_time'])) {
            $datePart = $validated['activity_date'] ?? now()->toDateString();
            $timePart = $validated['activity_start_time'] ?? now()->format('H:i');
            $startAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $endAt = null;
        if (!empty($validated['activity_date']) || !empty($validated['activity_end_time'])) {
            $datePart = $validated['activity_date'] ?? now()->toDateString();
            $timePart = $validated['activity_end_time'] ?? now()->format('H:i');
            $endAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $duration = (int) ($validated['activity_duration_hours'] ?? 0) * 60 + (int) ($validated['activity_duration_minutes'] ?? 0);

        $imagePaths = [];
        foreach ($request->file('activity_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'activity-images');
        }

        $activity = Activity::create([
            'nursery_id' => $nursery->id,
            'room_id' => $roomId,
            'user_id' => $user->id,
            'activity_date' => $activityDate,
            'start_time' => $startAt,
            'end_time' => $endAt,
            'duration_minutes' => $duration,
            'activity_type' => $validated['activity_type'] ?? null,
            'reaction' => $validated['activity_reaction'] ?? null,
            'note' => $validated['activity_note'] ?? null,
            'extra_note' => $validated['activity_note_extra'] ?? null,
            'add_to_portfolio' => $request->boolean('activity_portfolio'),
            'image_paths' => $imagePaths,
        ]);

        $activity->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'created',
                'activity',
                $activity->id,
                $childIds,
                $activity->start_time ?? $activity->activity_date ?? $activity->created_at,
                [
                    'type' => $activity->activity_type,
                    'note' => $activity->note,
                    'extra_note' => $activity->extra_note,
                    'start_time' => $activity->start_time,
                    'end_time' => $activity->end_time,
                ]
            );
        }

        return response()->json([
            'id' => $activity->id,
            'message' => 'Activity saved.',
        ]);
    }

    public function update(Request $request, Activity $activity)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($activity->nursery_id !== $nursery->id) {
            abort(403);
        }

        $validated = $request->validate([
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'activity_children' => ['required', 'array', 'min:1'],
            'activity_children.*' => ['integer', 'exists:children,id'],
            'activity_date' => ['nullable', 'date'],
            'activity_start_time' => ['nullable', 'date_format:H:i'],
            'activity_end_time' => ['nullable', 'date_format:H:i'],
            'activity_duration_hours' => ['nullable', 'integer', 'min:0'],
            'activity_duration_minutes' => ['nullable', 'integer', 'min:0', 'max:59'],
            'activity_type' => ['nullable', 'string', 'max:100'],
            'activity_reaction' => ['nullable', 'string', 'max:20'],
            'activity_note' => ['nullable', 'string', 'max:5000'],
            'activity_note_extra' => ['nullable', 'string', 'max:5000'],
            'activity_portfolio' => ['nullable'],
            'activity_images' => ['nullable', 'array'],
            'activity_images.*' => ['image_or_heic', 'max:10240'],
            'remove_activity_images' => ['nullable', 'array'],
            'remove_activity_images.*' => ['string'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['activity_children'])
            ->pluck('id')
            ->toArray();

        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $activityDate = null;
        if (!empty($validated['activity_date'])) {
            $activityDate = Carbon::parse($validated['activity_date']);
        }

        $startAt = null;
        if (!empty($validated['activity_date']) || !empty($validated['activity_start_time'])) {
            $datePart = $validated['activity_date'] ?? now()->toDateString();
            $timePart = $validated['activity_start_time'] ?? now()->format('H:i');
            $startAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $endAt = null;
        if (!empty($validated['activity_date']) || !empty($validated['activity_end_time'])) {
            $datePart = $validated['activity_date'] ?? now()->toDateString();
            $timePart = $validated['activity_end_time'] ?? now()->format('H:i');
            $endAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $duration = (int) ($validated['activity_duration_hours'] ?? 0) * 60 + (int) ($validated['activity_duration_minutes'] ?? 0);

        $imagePaths = $activity->image_paths ?? [];
        $removeImages = $request->input('remove_activity_images', []);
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
        foreach ($request->file('activity_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'activity-images');
        }

        $activity->update([
            'room_id' => $roomId,
            'activity_date' => $activityDate,
            'start_time' => $startAt,
            'end_time' => $endAt,
            'duration_minutes' => $duration,
            'activity_type' => $validated['activity_type'] ?? null,
            'reaction' => $validated['activity_reaction'] ?? null,
            'note' => $validated['activity_note'] ?? null,
            'extra_note' => $validated['activity_note_extra'] ?? null,
            'add_to_portfolio' => $request->boolean('activity_portfolio'),
            'image_paths' => $imagePaths,
        ]);

        $activity->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'updated',
                'activity',
                $activity->id,
                $childIds,
                $activity->start_time ?? $activity->activity_date ?? $activity->updated_at,
                [
                    'type' => $activity->activity_type,
                    'note' => $activity->note,
                    'extra_note' => $activity->extra_note,
                    'start_time' => $activity->start_time,
                    'end_time' => $activity->end_time,
                ]
            );
        }

        return response()->json([
            'id' => $activity->id,
            'message' => 'Activity updated.',
        ]);
    }

    public function show(Activity $activity)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($activity->nursery_id !== $nursery->id) {
            abort(403);
        }

        $activity->load(['children', 'user', 'room']);

        return view('activities.show', compact('activity'));
    }

    public function destroy(Activity $activity)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($activity->nursery_id !== $nursery->id) {
            abort(403);
        }

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            $childIds = $activity->children()->pluck('children.id')->toArray();
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $activity->room_id,
                'deleted',
                'activity',
                $activity->id,
                $childIds,
                $activity->start_time ?? $activity->activity_date ?? $activity->created_at,
                [
                    'type' => $activity->activity_type,
                    'note' => $activity->note,
                    'extra_note' => $activity->extra_note,
                    'start_time' => $activity->start_time,
                    'end_time' => $activity->end_time,
                ]
            );
        }

        foreach ($activity->image_paths ?? [] as $path) {
            $this->deleteUpload($path);
        }

        $activity->delete();

        return response()->json(['message' => 'Activity deleted.']);
    }

    private function storeUpload($file, string $folder): string
    {
        $destination = public_path('uploads/' . $folder);
        if (!is_dir($destination)) {
            mkdir($destination, 0755, true);
        }
        $filename = uniqid('activity_', true) . '.' . $file->getClientOriginalExtension();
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
