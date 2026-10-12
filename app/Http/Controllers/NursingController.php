<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\Nursing;
use App\Models\Room;
use App\Services\StaffActionLogService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NursingController extends Controller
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
            'nursing_children' => ['required', 'array', 'min:1'],
            'nursing_children.*' => ['integer', 'exists:children,id'],
            'nursing_date' => ['nullable', 'date'],
            'nursing_time' => ['nullable', 'date_format:H:i'],
            'nursing_duration_hours' => ['nullable', 'integer', 'min:0'],
            'nursing_duration_minutes' => ['nullable', 'integer', 'min:0', 'max:59'],
            'nursing_left_minutes' => ['nullable', 'integer', 'min:0', 'max:1440'],
            'nursing_right_minutes' => ['nullable', 'integer', 'min:0', 'max:1440'],
            'nursing_last_side' => ['nullable', 'in:left,right'],
            'nursing_reaction' => ['nullable', 'string', 'max:50'],
            'nursing_note' => ['nullable', 'string', 'max:5000'],
            'nursing_note_extra' => ['nullable', 'string', 'max:5000'],
            'nursing_images' => ['nullable', 'array'],
            'nursing_images.*' => ['image_or_heic', 'max:10240'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['nursing_children'])
            ->pluck('id')
            ->toArray();

        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $recordedAt = null;
        if (!empty($validated['nursing_date']) || !empty($validated['nursing_time'])) {
            $datePart = $validated['nursing_date'] ?? now()->toDateString();
            $timePart = $validated['nursing_time'] ?? now()->format('H:i');
            $recordedAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $duration = (int) ($validated['nursing_duration_hours'] ?? 0) * 60 + (int) ($validated['nursing_duration_minutes'] ?? 0);

        $imagePaths = [];
        foreach ($request->file('nursing_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'nursing-images');
        }

        $nursing = Nursing::create([
            'nursery_id' => $nursery->id,
            'room_id' => $roomId,
            'user_id' => $user->id,
            'recorded_at' => $recordedAt,
            'duration_minutes' => $duration,
            'left_minutes' => $validated['nursing_left_minutes'] ?? null,
            'right_minutes' => $validated['nursing_right_minutes'] ?? null,
            'last_side' => $validated['nursing_last_side'] ?? null,
            'reaction' => $validated['nursing_reaction'] ?? null,
            'note' => $validated['nursing_note'] ?? null,
            'extra_note' => $validated['nursing_note_extra'] ?? null,
            'image_paths' => $imagePaths,
        ]);

        $nursing->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            $details = collect([
                !is_null($nursing->left_minutes) ? ('Left: ' . (int) $nursing->left_minutes . ' min') : null,
                !is_null($nursing->right_minutes) ? ('Right: ' . (int) $nursing->right_minutes . ' min') : null,
                !empty($nursing->last_side) ? ('Last side: ' . ucfirst((string) $nursing->last_side)) : null,
            ])->filter()->implode(', ');

            $summary = collect([
                !empty($nursing->duration_minutes) ? ('Duration: ' . (int) $nursing->duration_minutes . 'm') : null,
                !empty($nursing->reaction) ? ('Reaction: ' . $nursing->reaction) : null,
                $details !== '' ? ('Body: ' . $details) : null,
                !empty($nursing->note) ? ('Note: ' . $nursing->note) : null,
                !empty($nursing->extra_note) ? ('Extra Note: ' . $nursing->extra_note) : null,
            ])->filter()->implode(' | ');

            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'created',
                'nursing',
                $nursing->id,
                $childIds,
                $nursing->recorded_at ?? $nursing->created_at,
                [
                    'summary' => $summary,
                    'reaction' => $nursing->reaction,
                    'note' => $nursing->note,
                    'extra_note' => $nursing->extra_note,
                ]
            );
        }

        return response()->json([
            'id' => $nursing->id,
            'message' => 'Nursing saved.',
        ]);
    }

    public function update(Request $request, Nursing $nursing)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($nursing->nursery_id !== $nursery->id) {
            abort(403);
        }

        $validated = $request->validate([
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'nursing_children' => ['required', 'array', 'min:1'],
            'nursing_children.*' => ['integer', 'exists:children,id'],
            'nursing_date' => ['nullable', 'date'],
            'nursing_time' => ['nullable', 'date_format:H:i'],
            'nursing_duration_hours' => ['nullable', 'integer', 'min:0'],
            'nursing_duration_minutes' => ['nullable', 'integer', 'min:0', 'max:59'],
            'nursing_left_minutes' => ['nullable', 'integer', 'min:0', 'max:1440'],
            'nursing_right_minutes' => ['nullable', 'integer', 'min:0', 'max:1440'],
            'nursing_last_side' => ['nullable', 'in:left,right'],
            'nursing_reaction' => ['nullable', 'string', 'max:50'],
            'nursing_note' => ['nullable', 'string', 'max:5000'],
            'nursing_note_extra' => ['nullable', 'string', 'max:5000'],
            'nursing_images' => ['nullable', 'array'],
            'nursing_images.*' => ['image_or_heic', 'max:10240'],
            'remove_nursing_images' => ['nullable', 'array'],
            'remove_nursing_images.*' => ['string'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['nursing_children'])
            ->pluck('id')
            ->toArray();

        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $recordedAt = null;
        if (!empty($validated['nursing_date']) || !empty($validated['nursing_time'])) {
            $datePart = $validated['nursing_date'] ?? now()->toDateString();
            $timePart = $validated['nursing_time'] ?? now()->format('H:i');
            $recordedAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $duration = (int) ($validated['nursing_duration_hours'] ?? 0) * 60 + (int) ($validated['nursing_duration_minutes'] ?? 0);

        $imagePaths = $nursing->image_paths ?? [];
        $removeImages = $request->input('remove_nursing_images', []);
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
        foreach ($request->file('nursing_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'nursing-images');
        }

        $nursing->update([
            'room_id' => $roomId,
            'recorded_at' => $recordedAt,
            'duration_minutes' => $duration,
            'left_minutes' => $validated['nursing_left_minutes'] ?? null,
            'right_minutes' => $validated['nursing_right_minutes'] ?? null,
            'last_side' => $validated['nursing_last_side'] ?? null,
            'reaction' => $validated['nursing_reaction'] ?? null,
            'note' => $validated['nursing_note'] ?? null,
            'extra_note' => $validated['nursing_note_extra'] ?? null,
            'image_paths' => $imagePaths,
        ]);

        $nursing->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            $details = collect([
                !is_null($nursing->left_minutes) ? ('Left: ' . (int) $nursing->left_minutes . ' min') : null,
                !is_null($nursing->right_minutes) ? ('Right: ' . (int) $nursing->right_minutes . ' min') : null,
                !empty($nursing->last_side) ? ('Last side: ' . ucfirst((string) $nursing->last_side)) : null,
            ])->filter()->implode(', ');

            $summary = collect([
                !empty($nursing->duration_minutes) ? ('Duration: ' . (int) $nursing->duration_minutes . 'm') : null,
                !empty($nursing->reaction) ? ('Reaction: ' . $nursing->reaction) : null,
                $details !== '' ? ('Body: ' . $details) : null,
                !empty($nursing->note) ? ('Note: ' . $nursing->note) : null,
                !empty($nursing->extra_note) ? ('Extra Note: ' . $nursing->extra_note) : null,
            ])->filter()->implode(' | ');

            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'updated',
                'nursing',
                $nursing->id,
                $childIds,
                $nursing->recorded_at ?? $nursing->updated_at,
                [
                    'summary' => $summary,
                    'reaction' => $nursing->reaction,
                    'note' => $nursing->note,
                    'extra_note' => $nursing->extra_note,
                ]
            );
        }

        return response()->json([
            'id' => $nursing->id,
            'message' => 'Nursing updated.',
        ]);
    }

    public function destroy(Nursing $nursing)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($nursing->nursery_id !== $nursery->id) {
            abort(403);
        }

        foreach ($nursing->image_paths ?? [] as $path) {
            if ($path) {
                $this->deleteUpload($path);
            }
        }

        $nursing->delete();

        return response()->json(['message' => 'Nursing deleted.']);
    }

    public function show(Nursing $nursing)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($nursing->nursery_id !== $nursery->id) {
            abort(403);
        }

        $nursing->load(['children', 'user', 'room']);

        return view('nursings.show', compact('nursing'));
    }

    private function storeUpload($file, string $folder): string
    {
        $destination = public_path('uploads/' . $folder);
        if (!is_dir($destination)) {
            mkdir($destination, 0755, true);
        }
        $filename = uniqid('nursing_', true) . '.' . $file->getClientOriginalExtension();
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
