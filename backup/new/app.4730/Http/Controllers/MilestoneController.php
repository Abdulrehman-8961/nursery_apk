<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\Milestone;
use App\Models\Room;
use App\Services\StaffActionLogService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MilestoneController extends Controller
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
            'milestone_children' => ['required', 'array', 'min:1'],
            'milestone_children.*' => ['integer', 'exists:children,id'],
            'milestone_date' => ['nullable', 'date'],
            'milestone_time' => ['nullable', 'date_format:H:i'],
            'milestone_duration_hours' => ['nullable', 'integer', 'min:0'],
            'milestone_duration_minutes' => ['nullable', 'integer', 'min:0', 'max:59'],
            'milestone_type' => ['nullable', 'string', 'max:100'],
            'milestone_note' => ['nullable', 'string', 'max:5000'],
            'milestone_note_extra' => ['nullable', 'string', 'max:5000'],
            'milestone_add_to_portfolio' => ['nullable', 'boolean'],
            'milestone_images' => ['nullable', 'array'],
            'milestone_images.*' => ['image_or_heic', 'max:10240'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['milestone_children'])
            ->pluck('id')
            ->toArray();

        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $recordedAt = null;
        if (!empty($validated['milestone_date']) || !empty($validated['milestone_time'])) {
            $datePart = $validated['milestone_date'] ?? now()->toDateString();
            $timePart = $validated['milestone_time'] ?? now()->format('H:i');
            $recordedAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $duration = (int) ($validated['milestone_duration_hours'] ?? 0) * 60 + (int) ($validated['milestone_duration_minutes'] ?? 0);

        $imagePaths = [];
        foreach ($request->file('milestone_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'milestone-images');
        }

        $milestone = Milestone::create([
            'nursery_id' => $nursery->id,
            'room_id' => $roomId,
            'user_id' => $user->id,
            'recorded_at' => $recordedAt,
            'duration_minutes' => $duration,
            'milestone_type' => $validated['milestone_type'] ?? null,
            'note' => $validated['milestone_note'] ?? null,
            'extra_note' => $validated['milestone_note_extra'] ?? null,
            'add_to_portfolio' => $request->boolean('milestone_add_to_portfolio'),
            'image_paths' => $imagePaths,
        ]);

        $milestone->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            $summary = collect([
                !empty($milestone->milestone_type) ? ('Type: ' . $milestone->milestone_type) : null,
                !empty($milestone->duration_minutes) ? ('Duration: ' . (int) $milestone->duration_minutes . 'm') : null,
                !empty($milestone->note) ? ('Note: ' . $milestone->note) : null,
                !empty($milestone->extra_note) ? ('Extra Note: ' . $milestone->extra_note) : null,
            ])->filter()->implode(' | ');

            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'created',
                'milestone',
                $milestone->id,
                $childIds,
                $milestone->recorded_at ?? $milestone->created_at,
                [
                    'summary' => $summary,
                    'type' => $milestone->milestone_type,
                    'note' => $milestone->note,
                    'extra_note' => $milestone->extra_note,
                ]
            );
        }

        return response()->json([
            'id' => $milestone->id,
            'message' => 'Milestone saved.',
        ]);
    }

    public function update(Request $request, Milestone $milestone)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($milestone->nursery_id !== $nursery->id) {
            abort(403);
        }

        $validated = $request->validate([
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'milestone_children' => ['required', 'array', 'min:1'],
            'milestone_children.*' => ['integer', 'exists:children,id'],
            'milestone_date' => ['nullable', 'date'],
            'milestone_time' => ['nullable', 'date_format:H:i'],
            'milestone_duration_hours' => ['nullable', 'integer', 'min:0'],
            'milestone_duration_minutes' => ['nullable', 'integer', 'min:0', 'max:59'],
            'milestone_type' => ['nullable', 'string', 'max:100'],
            'milestone_note' => ['nullable', 'string', 'max:5000'],
            'milestone_note_extra' => ['nullable', 'string', 'max:5000'],
            'milestone_add_to_portfolio' => ['nullable', 'boolean'],
            'milestone_images' => ['nullable', 'array'],
            'milestone_images.*' => ['image_or_heic', 'max:10240'],
            'remove_milestone_images' => ['nullable', 'array'],
            'remove_milestone_images.*' => ['string'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['milestone_children'])
            ->pluck('id')
            ->toArray();

        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $recordedAt = null;
        if (!empty($validated['milestone_date']) || !empty($validated['milestone_time'])) {
            $datePart = $validated['milestone_date'] ?? now()->toDateString();
            $timePart = $validated['milestone_time'] ?? now()->format('H:i');
            $recordedAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $duration = (int) ($validated['milestone_duration_hours'] ?? 0) * 60 + (int) ($validated['milestone_duration_minutes'] ?? 0);

        $imagePaths = $milestone->image_paths ?? [];
        $removeImages = $request->input('remove_milestone_images', []);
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
        foreach ($request->file('milestone_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'milestone-images');
        }

        $milestone->update([
            'room_id' => $roomId,
            'recorded_at' => $recordedAt,
            'duration_minutes' => $duration,
            'milestone_type' => $validated['milestone_type'] ?? null,
            'note' => $validated['milestone_note'] ?? null,
            'extra_note' => $validated['milestone_note_extra'] ?? null,
            'add_to_portfolio' => $request->boolean('milestone_add_to_portfolio'),
            'image_paths' => $imagePaths,
        ]);

        $milestone->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            $summary = collect([
                !empty($milestone->milestone_type) ? ('Type: ' . $milestone->milestone_type) : null,
                !empty($milestone->duration_minutes) ? ('Duration: ' . (int) $milestone->duration_minutes . 'm') : null,
                !empty($milestone->note) ? ('Note: ' . $milestone->note) : null,
                !empty($milestone->extra_note) ? ('Extra Note: ' . $milestone->extra_note) : null,
            ])->filter()->implode(' | ');

            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'updated',
                'milestone',
                $milestone->id,
                $childIds,
                $milestone->recorded_at ?? $milestone->updated_at,
                [
                    'summary' => $summary,
                    'type' => $milestone->milestone_type,
                    'note' => $milestone->note,
                    'extra_note' => $milestone->extra_note,
                ]
            );
        }

        return response()->json([
            'id' => $milestone->id,
            'message' => 'Milestone updated.',
        ]);
    }

    public function destroy(Milestone $milestone)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($milestone->nursery_id !== $nursery->id) {
            abort(403);
        }

        foreach ($milestone->image_paths ?? [] as $path) {
            if ($path) {
                $this->deleteUpload($path);
            }
        }

        $milestone->delete();

        return response()->json(['message' => 'Milestone deleted.']);
    }

    public function show(Milestone $milestone)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($milestone->nursery_id !== $nursery->id) {
            abort(403);
        }

        $milestone->load(['children', 'user', 'room']);

        return view('milestones.show', compact('milestone'));
    }

    private function storeUpload($file, string $folder): string
    {
        $destination = public_path('uploads/' . $folder);
        if (!is_dir($destination)) {
            mkdir($destination, 0755, true);
        }
        $filename = uniqid('milestone_', true) . '.' . $file->getClientOriginalExtension();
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
