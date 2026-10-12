<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\Health;
use App\Models\Room;
use App\Services\StaffActionLogService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class HealthController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function store(Request $request)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);
        $request->merge([
            'health_type' => $this->normalizeHealthTypes($request->input('health_type', [])),
        ]);

        $validated = $request->validate([
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'health_children' => ['required', 'array', 'min:1'],
            'health_children.*' => ['integer', 'exists:children,id'],
            'health_date' => ['nullable', 'date'],
            'health_time' => ['nullable', 'date_format:H:i'],
            'health_type' => ['nullable', 'array'],
            'health_type.*' => ['string', 'max:50'],
            'health_note' => ['nullable', 'string', 'max:5000'],
            'health_note_extra' => ['nullable', 'string', 'max:5000'],
            'health_staff_only' => ['nullable', 'boolean'],
            'health_private_notes' => ['nullable', 'string', 'max:5000'],
            'health_images' => ['nullable', 'array'],
            'health_images.*' => ['image_or_heic', 'max:10240'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['health_children'])
            ->pluck('id')
            ->toArray();

        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $recordedAt = null;
        if (!empty($validated['health_date']) || !empty($validated['health_time'])) {
            $datePart = $validated['health_date'] ?? now()->toDateString();
            $timePart = $validated['health_time'] ?? now()->format('H:i');
            $recordedAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $imagePaths = [];
        foreach ($request->file('health_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'health-images');
        }

        $health = Health::create([
            'nursery_id' => $nursery->id,
            'room_id' => $roomId,
            'user_id' => $user->id,
            'recorded_at' => $recordedAt,
            'health_type' => $this->serializeHealthTypes($validated['health_type'] ?? []),
            'note' => $validated['health_note'] ?? null,
            'extra_note' => $validated['health_note_extra'] ?? null,
            'staff_only' => $request->boolean('health_staff_only'),
            'private_notes' => $validated['health_private_notes'] ?? null,
            'image_paths' => $imagePaths,
        ]);

        $health->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'created',
                'health',
                $health->id,
                $childIds,
                $health->recorded_at ?? $health->created_at,
                [
                    'type' => $health->health_type,
                    'note' => $health->note,
                    'extra_note' => $health->extra_note,
                ]
            );
        }

        return response()->json([
            'id' => $health->id,
            'message' => 'Health saved.',
        ]);
    }

    public function update(Request $request, Health $health)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);
        $request->merge([
            'health_type' => $this->normalizeHealthTypes($request->input('health_type', [])),
        ]);

        if ($health->nursery_id !== $nursery->id) {
            abort(403);
        }

        $validated = $request->validate([
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'health_children' => ['required', 'array', 'min:1'],
            'health_children.*' => ['integer', 'exists:children,id'],
            'health_date' => ['nullable', 'date'],
            'health_time' => ['nullable', 'date_format:H:i'],
            'health_type' => ['nullable', 'array'],
            'health_type.*' => ['string', 'max:50'],
            'health_note' => ['nullable', 'string', 'max:5000'],
            'health_note_extra' => ['nullable', 'string', 'max:5000'],
            'health_staff_only' => ['nullable', 'boolean'],
            'health_private_notes' => ['nullable', 'string', 'max:5000'],
            'health_images' => ['nullable', 'array'],
            'health_images.*' => ['image_or_heic', 'max:10240'],
            'remove_health_images' => ['nullable', 'array'],
            'remove_health_images.*' => ['string'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['health_children'])
            ->pluck('id')
            ->toArray();

        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $recordedAt = null;
        if (!empty($validated['health_date']) || !empty($validated['health_time'])) {
            $datePart = $validated['health_date'] ?? now()->toDateString();
            $timePart = $validated['health_time'] ?? now()->format('H:i');
            $recordedAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $imagePaths = $health->image_paths ?? [];
        $removeImages = $request->input('remove_health_images', []);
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
        foreach ($request->file('health_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'health-images');
        }

        $health->update([
            'room_id' => $roomId,
            'recorded_at' => $recordedAt,
            'health_type' => $this->serializeHealthTypes($validated['health_type'] ?? []),
            'note' => $validated['health_note'] ?? null,
            'extra_note' => $validated['health_note_extra'] ?? null,
            'staff_only' => $request->boolean('health_staff_only'),
            'private_notes' => $validated['health_private_notes'] ?? null,
            'image_paths' => $imagePaths,
        ]);

        $health->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'updated',
                'health',
                $health->id,
                $childIds,
                $health->recorded_at ?? $health->updated_at,
                [
                    'type' => $health->health_type,
                    'note' => $health->note,
                    'extra_note' => $health->extra_note,
                ]
            );
        }

        return response()->json([
            'id' => $health->id,
            'message' => 'Health updated.',
        ]);
    }

    public function destroy(Health $health)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($health->nursery_id !== $nursery->id) {
            abort(403);
        }

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            $childIds = $health->children()->pluck('children.id')->toArray();
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $health->room_id,
                'deleted',
                'health',
                $health->id,
                $childIds,
                $health->recorded_at ?? $health->created_at,
                [
                    'type' => $health->health_type,
                    'note' => $health->note,
                    'extra_note' => $health->extra_note,
                ]
            );
        }

        foreach ($health->image_paths ?? [] as $path) {
            $this->deleteUpload($path);
        }

        $health->delete();

        return response()->json(['message' => 'Health deleted.']);
    }

    public function show(Health $health)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($health->nursery_id !== $nursery->id) {
            abort(403);
        }

        $health->load(['children', 'user', 'room']);

        return view('healths.show', compact('health'));
    }

    private function storeUpload($file, string $folder): string
    {
        $destination = public_path('uploads/' . $folder);
        if (!is_dir($destination)) {
            mkdir($destination, 0755, true);
        }
        $filename = uniqid('health_', true) . '.' . $file->getClientOriginalExtension();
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

    private function normalizeHealthTypes($value): array
    {
        if (is_string($value)) {
            $value = explode(',', $value);
        }

        if (!is_array($value)) {
            return [];
        }

        return array_values(array_unique(array_filter(array_map(function ($item) {
            return trim((string) $item);
        }, $value))));
    }

    private function serializeHealthTypes(array $types): ?string
    {
        return empty($types) ? null : implode(',', $types);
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
