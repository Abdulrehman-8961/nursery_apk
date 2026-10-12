<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\Lesson;
use App\Models\Room;
use App\Services\StaffActionLogService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LessonController extends Controller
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
            'lesson_children' => ['required', 'array', 'min:1'],
            'lesson_children.*' => ['integer', 'exists:children,id'],
            'lesson_date' => ['nullable', 'date'],
            'lesson_time' => ['nullable', 'date_format:H:i'],
            'lesson_until_time' => ['nullable', 'date_format:H:i'],
            'lesson_duration_hours' => ['nullable', 'integer', 'min:0'],
            'lesson_duration_minutes' => ['nullable', 'integer', 'min:0', 'max:59'],
            'lesson_title' => ['nullable', 'string', 'max:255'],
            'lesson_notes' => ['nullable', 'string', 'max:5000'],
            'lesson_staff_only' => ['nullable', 'boolean'],
            'lesson_file' => ['nullable', 'file', 'max:10240'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['lesson_children'])
            ->pluck('id')
            ->toArray();
        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        [$recordedAt, $untilAt, $durationMinutes] = $this->resolveTimes($validated);

        $upload = null;
        if ($request->hasFile('lesson_file')) {
            $upload = $this->storeUpload($request->file('lesson_file'), 'lesson-files');
        }

        $lesson = Lesson::create([
            'nursery_id' => $nursery->id,
            'room_id' => $roomId,
            'user_id' => $user->id,
            'recorded_at' => $recordedAt,
            'until_at' => $untilAt,
            'duration_minutes' => $durationMinutes,
            'title' => $validated['lesson_title'] ?? null,
            'notes' => $validated['lesson_notes'] ?? null,
            'staff_only' => $request->boolean('lesson_staff_only'),
            'file_path' => $upload['path'] ?? null,
            'original_name' => $upload['original_name'] ?? null,
            'mime_type' => $upload['mime_type'] ?? null,
            'file_size' => $upload['file_size'] ?? null,
        ]);

        $lesson->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            $summary = collect([
                !empty($lesson->title) ? ('Title: ' . $lesson->title) : null,
                $lesson->recorded_at ? ('Start: ' . $lesson->recorded_at->format('g:i A')) : null,
                $lesson->until_at ? ('End: ' . $lesson->until_at->format('g:i A')) : null,
                !empty($lesson->duration_minutes) ? ('Duration: ' . (int) $lesson->duration_minutes . 'm') : null,
                !empty($lesson->notes) ? ('Note: ' . $lesson->notes) : null,
            ])->filter()->implode(' | ');

            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'created',
                'lesson',
                $lesson->id,
                $childIds,
                $lesson->recorded_at ?? $lesson->created_at,
                [
                    'summary' => $summary,
                    'title' => $lesson->title,
                    'note' => $lesson->notes,
                    'start_time' => $lesson->recorded_at,
                    'end_time' => $lesson->until_at,
                ]
            );
        }

        return response()->json([
            'id' => $lesson->id,
            'message' => 'Lesson saved.',
        ]);
    }

    public function update(Request $request, Lesson $lesson)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($lesson->nursery_id !== $nursery->id) {
            abort(403);
        }

        $validated = $request->validate([
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'lesson_children' => ['required', 'array', 'min:1'],
            'lesson_children.*' => ['integer', 'exists:children,id'],
            'lesson_date' => ['nullable', 'date'],
            'lesson_time' => ['nullable', 'date_format:H:i'],
            'lesson_until_time' => ['nullable', 'date_format:H:i'],
            'lesson_duration_hours' => ['nullable', 'integer', 'min:0'],
            'lesson_duration_minutes' => ['nullable', 'integer', 'min:0', 'max:59'],
            'lesson_title' => ['nullable', 'string', 'max:255'],
            'lesson_notes' => ['nullable', 'string', 'max:5000'],
            'lesson_staff_only' => ['nullable', 'boolean'],
            'lesson_file' => ['nullable', 'file', 'max:10240'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['lesson_children'])
            ->pluck('id')
            ->toArray();
        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        [$recordedAt, $untilAt, $durationMinutes] = $this->resolveTimes($validated);

        $update = [
            'room_id' => $roomId,
            'recorded_at' => $recordedAt,
            'until_at' => $untilAt,
            'duration_minutes' => $durationMinutes,
            'title' => $validated['lesson_title'] ?? null,
            'notes' => $validated['lesson_notes'] ?? null,
            'staff_only' => $request->boolean('lesson_staff_only'),
        ];

        if ($request->hasFile('lesson_file')) {
            if ($lesson->file_path) {
                $this->deleteUpload($lesson->file_path);
            }
            $upload = $this->storeUpload($request->file('lesson_file'), 'lesson-files');
            $update['file_path'] = $upload['path'];
            $update['original_name'] = $upload['original_name'];
            $update['mime_type'] = $upload['mime_type'];
            $update['file_size'] = $upload['file_size'];
        }

        $lesson->update($update);
        $lesson->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            $summary = collect([
                !empty($lesson->title) ? ('Title: ' . $lesson->title) : null,
                $lesson->recorded_at ? ('Start: ' . $lesson->recorded_at->format('g:i A')) : null,
                $lesson->until_at ? ('End: ' . $lesson->until_at->format('g:i A')) : null,
                !empty($lesson->duration_minutes) ? ('Duration: ' . (int) $lesson->duration_minutes . 'm') : null,
                !empty($lesson->notes) ? ('Note: ' . $lesson->notes) : null,
            ])->filter()->implode(' | ');

            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'updated',
                'lesson',
                $lesson->id,
                $childIds,
                $lesson->recorded_at ?? $lesson->updated_at,
                [
                    'summary' => $summary,
                    'title' => $lesson->title,
                    'note' => $lesson->notes,
                    'start_time' => $lesson->recorded_at,
                    'end_time' => $lesson->until_at,
                ]
            );
        }

        return response()->json([
            'id' => $lesson->id,
            'message' => 'Lesson updated.',
        ]);
    }

    public function destroy(Lesson $lesson)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($lesson->nursery_id !== $nursery->id) {
            abort(403);
        }

        if ($lesson->file_path) {
            $this->deleteUpload($lesson->file_path);
        }

        $lesson->delete();

        return response()->json(['message' => 'Lesson deleted.']);
    }

    public function show(Lesson $lesson)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($lesson->nursery_id !== $nursery->id) {
            abort(403);
        }

        $lesson->load(['children', 'user', 'room']);

        return view('lessons.show', compact('lesson'));
    }

    private function resolveTimes(array $validated): array
    {
        $recordedAt = null;
        $untilAt = null;

        if (!empty($validated['lesson_date']) || !empty($validated['lesson_time'])) {
            $datePart = $validated['lesson_date'] ?? now()->toDateString();
            $timePart = $validated['lesson_time'] ?? now()->format('H:i');
            $recordedAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        if (!empty($validated['lesson_date']) && !empty($validated['lesson_until_time'])) {
            $untilAt = Carbon::createFromFormat('Y-m-d H:i', "{$validated['lesson_date']} {$validated['lesson_until_time']}");
            if ($recordedAt && $untilAt->lessThan($recordedAt)) {
                $untilAt->addDay();
            }
        }

        $durationMinutes = ((int) ($validated['lesson_duration_hours'] ?? 0) * 60)
            + (int) ($validated['lesson_duration_minutes'] ?? 0);

        if ($durationMinutes === 0 && $recordedAt && $untilAt) {
            $durationMinutes = $recordedAt->diffInMinutes($untilAt);
        }

        return [$recordedAt, $untilAt, $durationMinutes];
    }

    private function storeUpload($file, string $folder): array
    {
        $originalName = $file->getClientOriginalName();
        $mimeType = $file->getClientMimeType();
        $fileSize = $file->getSize();

        $destination = public_path('uploads/' . $folder);
        if (!is_dir($destination)) {
            mkdir($destination, 0755, true);
        }

        $extension = $file->getClientOriginalExtension() ?: 'bin';
        $filename = uniqid('lesson_', true) . '.' . $extension;
        $file->move($destination, $filename);
        $path = 'uploads/' . $folder . '/' . $filename;

        return [
            'path' => $path,
            'original_name' => $originalName,
            'mime_type' => $mimeType,
            'file_size' => $fileSize,
        ];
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
