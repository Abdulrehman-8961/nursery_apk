<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\Cup;
use App\Models\Room;
use App\Services\StaffActionLogService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CupController extends Controller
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
            'cup_children' => ['required', 'array', 'min:1'],
            'cup_children.*' => ['integer', 'exists:children,id'],
            'cup_date' => ['nullable', 'date'],
            'cup_start_time' => ['nullable', 'date_format:H:i'],
            'cup_end_time' => ['nullable', 'date_format:H:i'],
            'cup_duration_hours' => ['nullable', 'integer', 'min:0'],
            'cup_duration_minutes' => ['nullable', 'integer', 'min:0', 'max:59'],
            'cup_type' => ['nullable', 'string', 'max:50'],
            'cup_quantity' => ['nullable', 'string', 'max:50'],
            'cup_unit' => ['nullable', 'string', 'max:50'],
            'cup_reaction' => ['nullable', 'string', 'max:20'],
            'cup_note' => ['nullable', 'string', 'max:5000'],
            'cup_note_extra' => ['nullable', 'string', 'max:5000'],
            'cup_images' => ['nullable', 'array'],
            'cup_images.*' => ['image_or_heic', 'max:10240'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['cup_children'])
            ->pluck('id')
            ->toArray();

        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $startAt = null;
        if (!empty($validated['cup_date']) || !empty($validated['cup_start_time'])) {
            $datePart = $validated['cup_date'] ?? now()->toDateString();
            $timePart = $validated['cup_start_time'] ?? now()->format('H:i');
            $startAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $endAt = null;
        if (!empty($validated['cup_date']) || !empty($validated['cup_end_time'])) {
            $datePart = $validated['cup_date'] ?? now()->toDateString();
            $timePart = $validated['cup_end_time'] ?? now()->format('H:i');
            $endAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $duration = (int) ($validated['cup_duration_hours'] ?? 0) * 60 + (int) ($validated['cup_duration_minutes'] ?? 0);

        $imagePaths = [];
        foreach ($request->file('cup_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'cup-images');
        }

        $cup = Cup::create([
            'nursery_id' => $nursery->id,
            'room_id' => $roomId,
            'user_id' => $user->id,
            'start_time' => $startAt,
            'end_time' => $endAt,
            'duration_minutes' => $duration,
            'cup_type' => $validated['cup_type'] ?? null,
            'quantity' => $validated['cup_quantity'] ?? null,
            'unit' => $validated['cup_unit'] ?? null,
            'reaction' => $validated['cup_reaction'] ?? null,
            'note' => $validated['cup_note'] ?? null,
            'extra_note' => $validated['cup_note_extra'] ?? null,
            'image_paths' => $imagePaths,
        ]);

        $cup->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'created',
                'cup',
                $cup->id,
                $childIds,
                $cup->start_time ?? $cup->created_at,
                [
                    'type' => $cup->cup_type,
                    'quantity' => $cup->quantity,
                    'unit' => $cup->unit,
                    'note' => $cup->note,
                    'extra_note' => $cup->extra_note,
                    'start_time' => $cup->start_time,
                    'end_time' => $cup->end_time,
                ]
            );
        }

        return response()->json([
            'id' => $cup->id,
            'message' => 'Cup saved.',
        ]);
    }

    public function update(Request $request, Cup $cup)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($cup->nursery_id !== $nursery->id) {
            abort(403);
        }

        $validated = $request->validate([
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'cup_children' => ['required', 'array', 'min:1'],
            'cup_children.*' => ['integer', 'exists:children,id'],
            'cup_date' => ['nullable', 'date'],
            'cup_start_time' => ['nullable', 'date_format:H:i'],
            'cup_end_time' => ['nullable', 'date_format:H:i'],
            'cup_duration_hours' => ['nullable', 'integer', 'min:0'],
            'cup_duration_minutes' => ['nullable', 'integer', 'min:0', 'max:59'],
            'cup_type' => ['nullable', 'string', 'max:50'],
            'cup_quantity' => ['nullable', 'string', 'max:50'],
            'cup_unit' => ['nullable', 'string', 'max:50'],
            'cup_reaction' => ['nullable', 'string', 'max:20'],
            'cup_note' => ['nullable', 'string', 'max:5000'],
            'cup_note_extra' => ['nullable', 'string', 'max:5000'],
            'cup_images' => ['nullable', 'array'],
            'cup_images.*' => ['image_or_heic', 'max:10240'],
            'remove_cup_images' => ['nullable', 'array'],
            'remove_cup_images.*' => ['string'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['cup_children'])
            ->pluck('id')
            ->toArray();

        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $startAt = null;
        if (!empty($validated['cup_date']) || !empty($validated['cup_start_time'])) {
            $datePart = $validated['cup_date'] ?? now()->toDateString();
            $timePart = $validated['cup_start_time'] ?? now()->format('H:i');
            $startAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $endAt = null;
        if (!empty($validated['cup_date']) || !empty($validated['cup_end_time'])) {
            $datePart = $validated['cup_date'] ?? now()->toDateString();
            $timePart = $validated['cup_end_time'] ?? now()->format('H:i');
            $endAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $duration = (int) ($validated['cup_duration_hours'] ?? 0) * 60 + (int) ($validated['cup_duration_minutes'] ?? 0);

        $imagePaths = $cup->image_paths ?? [];
        $removeImages = $request->input('remove_cup_images', []);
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
        foreach ($request->file('cup_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'cup-images');
        }

        $cup->update([
            'room_id' => $roomId,
            'start_time' => $startAt,
            'end_time' => $endAt,
            'duration_minutes' => $duration,
            'cup_type' => $validated['cup_type'] ?? null,
            'quantity' => $validated['cup_quantity'] ?? null,
            'unit' => $validated['cup_unit'] ?? null,
            'reaction' => $validated['cup_reaction'] ?? null,
            'note' => $validated['cup_note'] ?? null,
            'extra_note' => $validated['cup_note_extra'] ?? null,
            'image_paths' => $imagePaths,
        ]);

        $cup->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'updated',
                'cup',
                $cup->id,
                $childIds,
                $cup->start_time ?? $cup->updated_at,
                [
                    'type' => $cup->cup_type,
                    'quantity' => $cup->quantity,
                    'unit' => $cup->unit,
                    'note' => $cup->note,
                    'extra_note' => $cup->extra_note,
                    'start_time' => $cup->start_time,
                    'end_time' => $cup->end_time,
                ]
            );
        }

        return response()->json([
            'id' => $cup->id,
            'message' => 'Cup updated.',
        ]);
    }

    public function destroy(Cup $cup)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($cup->nursery_id !== $nursery->id) {
            abort(403);
        }

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            $childIds = $cup->children()->pluck('children.id')->toArray();
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $cup->room_id,
                'deleted',
                'cup',
                $cup->id,
                $childIds,
                $cup->start_time ?? $cup->created_at,
                [
                    'type' => $cup->cup_type,
                    'quantity' => $cup->quantity,
                    'unit' => $cup->unit,
                    'note' => $cup->note,
                    'extra_note' => $cup->extra_note,
                    'start_time' => $cup->start_time,
                    'end_time' => $cup->end_time,
                ]
            );
        }

        foreach ($cup->image_paths ?? [] as $path) {
            $this->deleteUpload($path);
        }

        $cup->delete();

        return response()->json(['message' => 'Cup deleted.']);
    }

    public function show(Cup $cup)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($cup->nursery_id !== $nursery->id) {
            abort(403);
        }

        $cup->load(['children', 'user', 'room']);

        return view('cups.show', compact('cup'));
    }

    private function storeUpload($file, string $folder): string
    {
        $destination = public_path('uploads/' . $folder);
        if (!is_dir($destination)) {
            mkdir($destination, 0755, true);
        }
        $filename = uniqid('cup_', true) . '.' . $file->getClientOriginalExtension();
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
