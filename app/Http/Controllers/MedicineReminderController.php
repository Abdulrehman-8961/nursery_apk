<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\MedicineReminder;
use App\Models\Room;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MedicineReminderController extends Controller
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
            'medicine_reminder_children' => ['nullable', 'array'],
            'medicine_reminder_children.*' => ['integer', 'exists:children,id'],
            'medicine_reminder_date' => ['nullable', 'date'],
            'medicine_reminder_time' => ['required', 'date_format:H:i'],
            'medicine_reminder_daily' => ['nullable', 'boolean'],
            'medicine_reminder_repeat' => ['nullable', 'in:once,daily,hourly,every_3_hours'],
            'medicine_reminder_name' => ['nullable', 'string', 'max:255'],
            'medicine_reminder_quantity' => ['nullable', 'string', 'max:50'],
            'medicine_reminder_unit' => ['nullable', 'string', 'max:50'],
            'medicine_reminder_note' => ['nullable', 'string', 'max:5000'],
            'medicine_reminder_note_extra' => ['nullable', 'string', 'max:5000'],
            'medicine_reminder_images' => ['nullable', 'array'],
            'medicine_reminder_images.*' => ['image_or_heic', 'max:10240'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $requestedChildIds = collect($validated['medicine_reminder_children'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $requestedChildIds)
            ->pluck('id')
            ->toArray();

        if (!empty($requestedChildIds) && count($requestedChildIds) !== count($childIds)) {
            return response()->json(['message' => 'Invalid child selection.'], 422);
        }

        $reminderAt = null;
        if (!empty($validated['medicine_reminder_date']) || !empty($validated['medicine_reminder_time'])) {
            $datePart = $validated['medicine_reminder_date'] ?? now()->toDateString();
            $timePart = $validated['medicine_reminder_time'] ?? now()->format('H:i');
            $reminderAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $imagePaths = [];
        foreach ($request->file('medicine_reminder_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'medicine-reminder-images');
        }

        $repeat = $this->resolveRepeatSettings($request);

        $medicineReminder = MedicineReminder::create([
            'nursery_id' => $nursery->id,
            'room_id' => $roomId,
            'user_id' => $user->id,
            'reminder_at' => $reminderAt,
            'is_daily' => $repeat['is_daily'],
            'repeat_interval_minutes' => $repeat['interval_minutes'],
            'medicine' => $validated['medicine_reminder_name'] ?? null,
            'quantity' => $validated['medicine_reminder_quantity'] ?? null,
            'unit' => $validated['medicine_reminder_unit'] ?? null,
            'note' => $validated['medicine_reminder_note'] ?? null,
            'extra_note' => $validated['medicine_reminder_note_extra'] ?? null,
            'image_paths' => $imagePaths,
        ]);

        $medicineReminder->children()->sync($childIds);

        return response()->json([
            'id' => $medicineReminder->id,
            'message' => 'Reminder saved.',
        ]);
    }

    public function update(Request $request, MedicineReminder $medicineReminder)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($medicineReminder->nursery_id !== $nursery->id) {
            abort(403);
        }

        $validated = $request->validate([
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'medicine_reminder_children' => ['nullable', 'array'],
            'medicine_reminder_children.*' => ['integer', 'exists:children,id'],
            'medicine_reminder_date' => ['nullable', 'date'],
            'medicine_reminder_time' => ['required', 'date_format:H:i'],
            'medicine_reminder_daily' => ['nullable', 'boolean'],
            'medicine_reminder_repeat' => ['nullable', 'in:once,daily,hourly,every_3_hours'],
            'medicine_reminder_name' => ['nullable', 'string', 'max:255'],
            'medicine_reminder_quantity' => ['nullable', 'string', 'max:50'],
            'medicine_reminder_unit' => ['nullable', 'string', 'max:50'],
            'medicine_reminder_note' => ['nullable', 'string', 'max:5000'],
            'medicine_reminder_note_extra' => ['nullable', 'string', 'max:5000'],
            'medicine_reminder_images' => ['nullable', 'array'],
            'medicine_reminder_images.*' => ['image_or_heic', 'max:10240'],
            'remove_medicine_reminder_images' => ['nullable', 'array'],
            'remove_medicine_reminder_images.*' => ['string'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $requestedChildIds = collect($validated['medicine_reminder_children'] ?? [])
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0)
            ->unique()
            ->values()
            ->all();

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $requestedChildIds)
            ->pluck('id')
            ->toArray();

        if (!empty($requestedChildIds) && count($requestedChildIds) !== count($childIds)) {
            return response()->json(['message' => 'Invalid child selection.'], 422);
        }

        $reminderAt = null;
        if (!empty($validated['medicine_reminder_date']) || !empty($validated['medicine_reminder_time'])) {
            $datePart = $validated['medicine_reminder_date'] ?? now()->toDateString();
            $timePart = $validated['medicine_reminder_time'] ?? now()->format('H:i');
            $reminderAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $imagePaths = $medicineReminder->image_paths ?? [];
        $removeImages = $request->input('remove_medicine_reminder_images', []);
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

        foreach ($request->file('medicine_reminder_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'medicine-reminder-images');
        }

        $repeat = $this->resolveRepeatSettings($request);

        $medicineReminder->update([
            'room_id' => $roomId,
            'reminder_at' => $reminderAt,
            'is_daily' => $repeat['is_daily'],
            'repeat_interval_minutes' => $repeat['interval_minutes'],
            'medicine' => $validated['medicine_reminder_name'] ?? null,
            'quantity' => $validated['medicine_reminder_quantity'] ?? null,
            'unit' => $validated['medicine_reminder_unit'] ?? null,
            'note' => $validated['medicine_reminder_note'] ?? null,
            'extra_note' => $validated['medicine_reminder_note_extra'] ?? null,
            'image_paths' => $imagePaths,
        ]);

        $medicineReminder->children()->sync($childIds);

        return response()->json([
            'id' => $medicineReminder->id,
            'message' => 'Reminder updated.',
        ]);
    }

    public function destroy($medicineReminder)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);
        $medicineReminder = MedicineReminder::find($medicineReminder);

        if (!$medicineReminder) {
            return response()->json(['message' => 'Reminder already deleted.']);
        }

        if ($medicineReminder->nursery_id !== $nursery->id) {
            abort(403);
        }

        foreach ($medicineReminder->image_paths ?? [] as $path) {
            $this->deleteUpload($path);
        }

        $medicineReminder->delete();

        return response()->json(['message' => 'Reminder deleted.']);
    }

    public function show(MedicineReminder $medicineReminder)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($medicineReminder->nursery_id !== $nursery->id) {
            abort(403);
        }

        $medicineReminder->load(['children', 'user', 'room']);

        return view('medicine_reminders.show', compact('medicineReminder'));
    }

    private function storeUpload($file, string $folder): string
    {
        $destination = public_path('uploads/' . $folder);
        if (!is_dir($destination)) {
            mkdir($destination, 0755, true);
        }
        $filename = uniqid('medicine_reminder_', true) . '.' . $file->getClientOriginalExtension();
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

    private function resolveRepeatSettings(Request $request): array
    {
        $repeat = (string) $request->input('medicine_reminder_repeat', '');
        if ($repeat === '') {
            $repeat = $request->boolean('medicine_reminder_daily') ? 'daily' : 'once';
        }

        $intervalMinutes = match ($repeat) {
            'hourly' => 60,
            'every_3_hours' => 180,
            default => null,
        };

        return [
            'is_daily' => $repeat === 'daily',
            'interval_minutes' => $intervalMinutes,
        ];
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
