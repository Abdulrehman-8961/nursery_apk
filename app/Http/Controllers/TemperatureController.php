<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\Room;
use App\Models\Temperature;
use App\Services\StaffActionLogService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TemperatureController extends Controller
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
            'temperature_children' => ['required', 'array', 'min:1'],
            'temperature_children.*' => ['integer', 'exists:children,id'],
            'temperature_date' => ['nullable', 'date'],
            'temperature_time' => ['nullable', 'date_format:H:i'],
            'temperature_value' => ['nullable', 'numeric'],
            'temperature_unit' => ['nullable', 'string', 'max:2'],
            'temperature_note' => ['nullable', 'string', 'max:5000'],
            'temperature_note_extra' => ['nullable', 'string', 'max:5000'],
            'temperature_staff_only' => ['nullable', 'boolean'],
            'temperature_private_notes' => ['nullable', 'string', 'max:5000'],
            'temperature_images' => ['nullable', 'array'],
            'temperature_images.*' => ['image_or_heic', 'max:10240'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['temperature_children'])
            ->pluck('id')
            ->toArray();

        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $recordedAt = null;
        if (!empty($validated['temperature_date']) || !empty($validated['temperature_time'])) {
            $datePart = $validated['temperature_date'] ?? now()->toDateString();
            $timePart = $validated['temperature_time'] ?? now()->format('H:i');
            $recordedAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $imagePaths = [];
        foreach ($request->file('temperature_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'temperature-images');
        }

        $temperature = Temperature::create([
            'nursery_id' => $nursery->id,
            'room_id' => $roomId,
            'user_id' => $user->id,
            'recorded_at' => $recordedAt,
            'value' => $validated['temperature_value'] ?? null,
            'unit' => $validated['temperature_unit'] ?? null,
            'note' => $validated['temperature_note'] ?? null,
            'extra_note' => $validated['temperature_note_extra'] ?? null,
            'staff_only' => $request->boolean('temperature_staff_only'),
            'private_notes' => $validated['temperature_private_notes'] ?? null,
            'image_paths' => $imagePaths,
        ]);

        $temperature->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'created',
                'temperature',
                $temperature->id,
                $childIds,
                $temperature->recorded_at ?? $temperature->created_at,
                [
                    'quantity' => $temperature->value,
                    'unit' => $temperature->unit,
                    'note' => $temperature->note,
                    'extra_note' => $temperature->extra_note,
                ]
            );
        }

        return response()->json([
            'id' => $temperature->id,
            'message' => 'Temperature saved.',
        ]);
    }

    public function update(Request $request, Temperature $temperature)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($temperature->nursery_id !== $nursery->id) {
            abort(403);
        }

        $validated = $request->validate([
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'temperature_children' => ['required', 'array', 'min:1'],
            'temperature_children.*' => ['integer', 'exists:children,id'],
            'temperature_date' => ['nullable', 'date'],
            'temperature_time' => ['nullable', 'date_format:H:i'],
            'temperature_value' => ['nullable', 'numeric'],
            'temperature_unit' => ['nullable', 'string', 'max:2'],
            'temperature_note' => ['nullable', 'string', 'max:5000'],
            'temperature_note_extra' => ['nullable', 'string', 'max:5000'],
            'temperature_staff_only' => ['nullable', 'boolean'],
            'temperature_private_notes' => ['nullable', 'string', 'max:5000'],
            'temperature_images' => ['nullable', 'array'],
            'temperature_images.*' => ['image_or_heic', 'max:10240'],
            'remove_temperature_images' => ['nullable', 'array'],
            'remove_temperature_images.*' => ['string'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['temperature_children'])
            ->pluck('id')
            ->toArray();

        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $recordedAt = null;
        if (!empty($validated['temperature_date']) || !empty($validated['temperature_time'])) {
            $datePart = $validated['temperature_date'] ?? now()->toDateString();
            $timePart = $validated['temperature_time'] ?? now()->format('H:i');
            $recordedAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $imagePaths = $temperature->image_paths ?? [];
        $removeImages = $request->input('remove_temperature_images', []);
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
        foreach ($request->file('temperature_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'temperature-images');
        }

        $temperature->update([
            'room_id' => $roomId,
            'recorded_at' => $recordedAt,
            'value' => $validated['temperature_value'] ?? null,
            'unit' => $validated['temperature_unit'] ?? null,
            'note' => $validated['temperature_note'] ?? null,
            'extra_note' => $validated['temperature_note_extra'] ?? null,
            'staff_only' => $request->boolean('temperature_staff_only'),
            'private_notes' => $validated['temperature_private_notes'] ?? null,
            'image_paths' => $imagePaths,
        ]);

        $temperature->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'updated',
                'temperature',
                $temperature->id,
                $childIds,
                $temperature->recorded_at ?? $temperature->updated_at,
                [
                    'quantity' => $temperature->value,
                    'unit' => $temperature->unit,
                    'note' => $temperature->note,
                    'extra_note' => $temperature->extra_note,
                ]
            );
        }

        return response()->json([
            'id' => $temperature->id,
            'message' => 'Temperature updated.',
        ]);
    }

    public function destroy(Temperature $temperature)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($temperature->nursery_id !== $nursery->id) {
            abort(403);
        }

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            $childIds = $temperature->children()->pluck('children.id')->toArray();
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $temperature->room_id,
                'deleted',
                'temperature',
                $temperature->id,
                $childIds,
                $temperature->recorded_at ?? $temperature->created_at,
                [
                    'quantity' => $temperature->value,
                    'unit' => $temperature->unit,
                    'note' => $temperature->note,
                    'extra_note' => $temperature->extra_note,
                ]
            );
        }

        foreach ($temperature->image_paths ?? [] as $path) {
            $this->deleteUpload($path);
        }

        $temperature->delete();

        return response()->json(['message' => 'Temperature deleted.']);
    }

    public function show(Temperature $temperature)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($temperature->nursery_id !== $nursery->id) {
            abort(403);
        }

        $temperature->load(['children', 'user', 'room']);

        return view('temperatures.show', compact('temperature'));
    }

    private function storeUpload($file, string $folder): string
    {
        $destination = public_path('uploads/' . $folder);
        if (!is_dir($destination)) {
            mkdir($destination, 0755, true);
        }
        $filename = uniqid('temperature_', true) . '.' . $file->getClientOriginalExtension();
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
