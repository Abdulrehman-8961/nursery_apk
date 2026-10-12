<?php

namespace App\Http\Controllers;

use App\Models\Bath;
use App\Models\Child;
use App\Models\Room;
use App\Services\StaffActionLogService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BathController extends Controller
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
            'bath_children' => ['required', 'array', 'min:1'],
            'bath_children.*' => ['integer', 'exists:children,id'],
            'bath_date' => ['nullable', 'date'],
            'bath_time' => ['nullable', 'date_format:H:i'],
            'bath_duration_hours' => ['nullable', 'integer', 'min:0'],
            'bath_duration_minutes' => ['nullable', 'integer', 'min:0', 'max:59'],
            'bath_items' => ['nullable', 'array'],
            // Bath items are customizable per room (Customize Labels), so accept any short string.
            'bath_items.*' => ['string', 'max:50'],
            'bath_reaction' => ['nullable', 'string', 'max:50'],
            'bath_note' => ['nullable', 'string', 'max:5000'],
            'bath_note_extra' => ['nullable', 'string', 'max:5000'],
            'bath_images' => ['nullable', 'array'],
            'bath_images.*' => ['image_or_heic', 'max:10240'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['bath_children'])
            ->pluck('id')
            ->toArray();

        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $recordedAt = null;
        if (!empty($validated['bath_date']) || !empty($validated['bath_time'])) {
            $datePart = $validated['bath_date'] ?? now()->toDateString();
            $timePart = $validated['bath_time'] ?? now()->format('H:i');
            $recordedAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $duration = (int) ($validated['bath_duration_hours'] ?? 0) * 60 + (int) ($validated['bath_duration_minutes'] ?? 0);

        $imagePaths = [];
        foreach ($request->file('bath_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'bath-images');
        }

        $items = array_values(array_unique($validated['bath_items'] ?? []));

        $bath = Bath::create([
            'nursery_id' => $nursery->id,
            'room_id' => $roomId,
            'user_id' => $user->id,
            'recorded_at' => $recordedAt,
            'duration_minutes' => $duration,
            'bath_items' => $items,
            'reaction' => $validated['bath_reaction'] ?? null,
            'note' => $validated['bath_note'] ?? null,
            'extra_note' => $validated['bath_note_extra'] ?? null,
            'image_paths' => $imagePaths,
        ]);

        $bath->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            $itemsSummary = implode(', ', array_values(array_filter((array) ($bath->bath_items ?? []))));
            $summary = collect([
                $itemsSummary !== '' ? ('Type: ' . $itemsSummary) : null,
                !empty($bath->reaction) ? ('Reaction: ' . $bath->reaction) : null,
                !empty($bath->duration_minutes) ? ('Duration: ' . (int) $bath->duration_minutes . 'm') : null,
                !empty($bath->note) ? ('Note: ' . $bath->note) : null,
                !empty($bath->extra_note) ? ('Extra Note: ' . $bath->extra_note) : null,
            ])->filter()->implode(' | ');

            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'created',
                'bath',
                $bath->id,
                $childIds,
                $bath->recorded_at ?? $bath->created_at,
                [
                    'summary' => $summary,
                    'type' => $itemsSummary !== '' ? $itemsSummary : null,
                    'reaction' => $bath->reaction,
                    'note' => $bath->note,
                    'extra_note' => $bath->extra_note,
                ]
            );
        }

        return response()->json([
            'id' => $bath->id,
            'message' => 'Bath saved.',
        ]);
    }

    public function update(Request $request, Bath $bath)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($bath->nursery_id !== $nursery->id) {
            abort(403);
        }

        $validated = $request->validate([
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'bath_children' => ['required', 'array', 'min:1'],
            'bath_children.*' => ['integer', 'exists:children,id'],
            'bath_date' => ['nullable', 'date'],
            'bath_time' => ['nullable', 'date_format:H:i'],
            'bath_duration_hours' => ['nullable', 'integer', 'min:0'],
            'bath_duration_minutes' => ['nullable', 'integer', 'min:0', 'max:59'],
            'bath_items' => ['nullable', 'array'],
            // Bath items are customizable per room (Customize Labels), so accept any short string.
            'bath_items.*' => ['string', 'max:50'],
            'bath_reaction' => ['nullable', 'string', 'max:50'],
            'bath_note' => ['nullable', 'string', 'max:5000'],
            'bath_note_extra' => ['nullable', 'string', 'max:5000'],
            'bath_images' => ['nullable', 'array'],
            'bath_images.*' => ['image_or_heic', 'max:10240'],
            'remove_bath_images' => ['nullable', 'array'],
            'remove_bath_images.*' => ['string'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['bath_children'])
            ->pluck('id')
            ->toArray();

        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $recordedAt = null;
        if (!empty($validated['bath_date']) || !empty($validated['bath_time'])) {
            $datePart = $validated['bath_date'] ?? now()->toDateString();
            $timePart = $validated['bath_time'] ?? now()->format('H:i');
            $recordedAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $duration = (int) ($validated['bath_duration_hours'] ?? 0) * 60 + (int) ($validated['bath_duration_minutes'] ?? 0);

        $imagePaths = $bath->image_paths ?? [];
        $removeImages = $request->input('remove_bath_images', []);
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
        foreach ($request->file('bath_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'bath-images');
        }

        $items = array_values(array_unique($validated['bath_items'] ?? []));

        $bath->update([
            'room_id' => $roomId,
            'recorded_at' => $recordedAt,
            'duration_minutes' => $duration,
            'bath_items' => $items,
            'reaction' => $validated['bath_reaction'] ?? null,
            'note' => $validated['bath_note'] ?? null,
            'extra_note' => $validated['bath_note_extra'] ?? null,
            'image_paths' => $imagePaths,
        ]);

        $bath->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            $itemsSummary = implode(', ', array_values(array_filter((array) ($bath->bath_items ?? []))));
            $summary = collect([
                $itemsSummary !== '' ? ('Type: ' . $itemsSummary) : null,
                !empty($bath->reaction) ? ('Reaction: ' . $bath->reaction) : null,
                !empty($bath->duration_minutes) ? ('Duration: ' . (int) $bath->duration_minutes . 'm') : null,
                !empty($bath->note) ? ('Note: ' . $bath->note) : null,
                !empty($bath->extra_note) ? ('Extra Note: ' . $bath->extra_note) : null,
            ])->filter()->implode(' | ');

            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'updated',
                'bath',
                $bath->id,
                $childIds,
                $bath->recorded_at ?? $bath->updated_at,
                [
                    'summary' => $summary,
                    'type' => $itemsSummary !== '' ? $itemsSummary : null,
                    'reaction' => $bath->reaction,
                    'note' => $bath->note,
                    'extra_note' => $bath->extra_note,
                ]
            );
        }

        return response()->json([
            'id' => $bath->id,
            'message' => 'Bath updated.',
        ]);
    }

    public function destroy(Bath $bath)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($bath->nursery_id !== $nursery->id) {
            abort(403);
        }

        foreach ($bath->image_paths ?? [] as $path) {
            if ($path) {
                $this->deleteUpload($path);
            }
        }

        $bath->delete();

        return response()->json(['message' => 'Bath deleted.']);
    }

    public function show(Bath $bath)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($bath->nursery_id !== $nursery->id) {
            abort(403);
        }

        $bath->load(['children', 'user', 'room']);

        return view('baths.show', compact('bath'));
    }

    private function storeUpload($file, string $folder): string
    {
        $destination = public_path('uploads/' . $folder);
        if (!is_dir($destination)) {
            mkdir($destination, 0755, true);
        }
        $filename = uniqid('bath_', true) . '.' . $file->getClientOriginalExtension();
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
