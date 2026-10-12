<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\Mood;
use App\Models\Room;
use App\Services\StaffActionLogService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MoodController extends Controller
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
            'mood_children' => ['required', 'array', 'min:1'],
            'mood_children.*' => ['integer', 'exists:children,id'],
            'mood_date' => ['nullable', 'date'],
            'mood_time' => ['nullable', 'date_format:H:i'],
            'mood_duration_hours' => ['nullable', 'integer', 'min:0'],
            'mood_duration_minutes' => ['nullable', 'integer', 'min:0', 'max:59'],
            'mood_type' => ['nullable', 'string', 'max:50'],
            'mood_reaction' => ['nullable', 'string', 'max:50'],
            'mood_note' => ['nullable', 'string', 'max:5000'],
            'mood_note_extra' => ['nullable', 'string', 'max:5000'],
            'mood_images' => ['nullable', 'array'],
            'mood_images.*' => ['image_or_heic', 'max:10240'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['mood_children'])
            ->pluck('id')
            ->toArray();

        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $recordedAt = null;
        if (!empty($validated['mood_date']) || !empty($validated['mood_time'])) {
            $datePart = $validated['mood_date'] ?? now()->toDateString();
            $timePart = $validated['mood_time'] ?? now()->format('H:i');
            $recordedAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $duration = (int) ($validated['mood_duration_hours'] ?? 0) * 60 + (int) ($validated['mood_duration_minutes'] ?? 0);

        $imagePaths = [];
        foreach ($request->file('mood_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'mood-images');
        }

        $mood = Mood::create([
            'nursery_id' => $nursery->id,
            'room_id' => $roomId,
            'user_id' => $user->id,
            'recorded_at' => $recordedAt,
            'duration_minutes' => $duration,
            'mood_type' => $validated['mood_type'] ?? null,
            'reaction' => $validated['mood_reaction'] ?? null,
            'note' => $validated['mood_note'] ?? null,
            'extra_note' => $validated['mood_note_extra'] ?? null,
            'image_paths' => $imagePaths,
        ]);

        $mood->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            $summary = collect([
                !empty($mood->mood_type) ? ('Type: ' . $mood->mood_type) : null,
                !empty($mood->reaction) ? ('Reaction: ' . $mood->reaction) : null,
                !empty($mood->duration_minutes) ? ('Duration: ' . (int) $mood->duration_minutes . 'm') : null,
                !empty($mood->note) ? ('Note: ' . $mood->note) : null,
                !empty($mood->extra_note) ? ('Extra Note: ' . $mood->extra_note) : null,
            ])->filter()->implode(' | ');

            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'created',
                'mood',
                $mood->id,
                $childIds,
                $mood->recorded_at ?? $mood->created_at,
                [
                    'summary' => $summary,
                    'type' => $mood->mood_type,
                    'reaction' => $mood->reaction,
                    'note' => $mood->note,
                    'extra_note' => $mood->extra_note,
                ]
            );
        }

        return response()->json([
            'id' => $mood->id,
            'message' => 'Mood saved.',
        ]);
    }

    public function update(Request $request, Mood $mood)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($mood->nursery_id !== $nursery->id) {
            abort(403);
        }

        $validated = $request->validate([
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'mood_children' => ['required', 'array', 'min:1'],
            'mood_children.*' => ['integer', 'exists:children,id'],
            'mood_date' => ['nullable', 'date'],
            'mood_time' => ['nullable', 'date_format:H:i'],
            'mood_duration_hours' => ['nullable', 'integer', 'min:0'],
            'mood_duration_minutes' => ['nullable', 'integer', 'min:0', 'max:59'],
            'mood_type' => ['nullable', 'string', 'max:50'],
            'mood_reaction' => ['nullable', 'string', 'max:50'],
            'mood_note' => ['nullable', 'string', 'max:5000'],
            'mood_note_extra' => ['nullable', 'string', 'max:5000'],
            'mood_images' => ['nullable', 'array'],
            'mood_images.*' => ['image_or_heic', 'max:10240'],
            'remove_mood_images' => ['nullable', 'array'],
            'remove_mood_images.*' => ['string'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['mood_children'])
            ->pluck('id')
            ->toArray();

        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $recordedAt = null;
        if (!empty($validated['mood_date']) || !empty($validated['mood_time'])) {
            $datePart = $validated['mood_date'] ?? now()->toDateString();
            $timePart = $validated['mood_time'] ?? now()->format('H:i');
            $recordedAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $duration = (int) ($validated['mood_duration_hours'] ?? 0) * 60 + (int) ($validated['mood_duration_minutes'] ?? 0);

        $imagePaths = $mood->image_paths ?? [];
        $removeImages = $request->input('remove_mood_images', []);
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
        foreach ($request->file('mood_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'mood-images');
        }

        $mood->update([
            'room_id' => $roomId,
            'recorded_at' => $recordedAt,
            'duration_minutes' => $duration,
            'mood_type' => $validated['mood_type'] ?? null,
            'reaction' => $validated['mood_reaction'] ?? null,
            'note' => $validated['mood_note'] ?? null,
            'extra_note' => $validated['mood_note_extra'] ?? null,
            'image_paths' => $imagePaths,
        ]);

        $mood->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            $summary = collect([
                !empty($mood->mood_type) ? ('Type: ' . $mood->mood_type) : null,
                !empty($mood->reaction) ? ('Reaction: ' . $mood->reaction) : null,
                !empty($mood->duration_minutes) ? ('Duration: ' . (int) $mood->duration_minutes . 'm') : null,
                !empty($mood->note) ? ('Note: ' . $mood->note) : null,
                !empty($mood->extra_note) ? ('Extra Note: ' . $mood->extra_note) : null,
            ])->filter()->implode(' | ');

            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'updated',
                'mood',
                $mood->id,
                $childIds,
                $mood->recorded_at ?? $mood->updated_at,
                [
                    'summary' => $summary,
                    'type' => $mood->mood_type,
                    'reaction' => $mood->reaction,
                    'note' => $mood->note,
                    'extra_note' => $mood->extra_note,
                ]
            );
        }

        return response()->json([
            'id' => $mood->id,
            'message' => 'Mood updated.',
        ]);
    }

    public function destroy(Mood $mood)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($mood->nursery_id !== $nursery->id) {
            abort(403);
        }

        foreach ($mood->image_paths ?? [] as $path) {
            if ($path) {
                $this->deleteUpload($path);
            }
        }

        $mood->delete();

        return response()->json(['message' => 'Mood deleted.']);
    }

    public function show(Mood $mood)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($mood->nursery_id !== $nursery->id) {
            abort(403);
        }

        $mood->load(['children', 'user', 'room']);

        return view('moods.show', compact('mood'));
    }

    private function storeUpload($file, string $folder): string
    {
        $destination = public_path('uploads/' . $folder);
        if (!is_dir($destination)) {
            mkdir($destination, 0755, true);
        }
        $filename = uniqid('mood_', true) . '.' . $file->getClientOriginalExtension();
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
