<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\Medicine;
use App\Models\Room;
use App\Services\StaffActionLogService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MedicineController extends Controller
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
            'medicine_children' => ['required', 'array', 'min:1'],
            'medicine_children.*' => ['integer', 'exists:children,id'],
            'medicine_date' => ['nullable', 'date'],
            'medicine_time' => ['nullable', 'date_format:H:i'],
            'medicine_name' => ['nullable', 'string', 'max:255'],
            'medicine_quantity' => ['nullable', 'string', 'max:50'],
            'medicine_unit' => ['nullable', 'string', 'max:50'],
            'medicine_note' => ['nullable', 'string', 'max:5000'],
            'medicine_note_extra' => ['nullable', 'string', 'max:5000'],
            'medicine_images' => ['nullable', 'array'],
            'medicine_images.*' => ['image_or_heic', 'max:10240'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['medicine_children'])
            ->pluck('id')
            ->toArray();

        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $recordedAt = null;
        if (!empty($validated['medicine_date']) || !empty($validated['medicine_time'])) {
            $datePart = $validated['medicine_date'] ?? now()->toDateString();
            $timePart = $validated['medicine_time'] ?? now()->format('H:i');
            $recordedAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $imagePaths = [];
        foreach ($request->file('medicine_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'medicine-images');
        }

        $medicine = Medicine::create([
            'nursery_id' => $nursery->id,
            'room_id' => $roomId,
            'user_id' => $user->id,
            'recorded_at' => $recordedAt,
            'medicine' => $validated['medicine_name'] ?? null,
            'quantity' => $validated['medicine_quantity'] ?? null,
            'unit' => $validated['medicine_unit'] ?? null,
            'note' => $validated['medicine_note'] ?? null,
            'extra_note' => $validated['medicine_note_extra'] ?? null,
            'image_paths' => $imagePaths,
        ]);

        $medicine->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'created',
                'medicine',
                $medicine->id,
                $childIds,
                $medicine->recorded_at ?? $medicine->created_at,
                [
                    'type' => $medicine->medicine,
                    'quantity' => $medicine->quantity,
                    'unit' => $medicine->unit,
                    'note' => $medicine->note,
                    'extra_note' => $medicine->extra_note,
                ]
            );
        }

        return response()->json([
            'id' => $medicine->id,
            'message' => 'Medicine saved.',
        ]);
    }

    public function update(Request $request, Medicine $medicine)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($medicine->nursery_id !== $nursery->id) {
            abort(403);
        }

        $validated = $request->validate([
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'medicine_children' => ['required', 'array', 'min:1'],
            'medicine_children.*' => ['integer', 'exists:children,id'],
            'medicine_date' => ['nullable', 'date'],
            'medicine_time' => ['nullable', 'date_format:H:i'],
            'medicine_name' => ['nullable', 'string', 'max:255'],
            'medicine_quantity' => ['nullable', 'string', 'max:50'],
            'medicine_unit' => ['nullable', 'string', 'max:50'],
            'medicine_note' => ['nullable', 'string', 'max:5000'],
            'medicine_note_extra' => ['nullable', 'string', 'max:5000'],
            'medicine_images' => ['nullable', 'array'],
            'medicine_images.*' => ['image_or_heic', 'max:10240'],
            'remove_medicine_images' => ['nullable', 'array'],
            'remove_medicine_images.*' => ['string'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['medicine_children'])
            ->pluck('id')
            ->toArray();

        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $recordedAt = null;
        if (!empty($validated['medicine_date']) || !empty($validated['medicine_time'])) {
            $datePart = $validated['medicine_date'] ?? now()->toDateString();
            $timePart = $validated['medicine_time'] ?? now()->format('H:i');
            $recordedAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $imagePaths = $medicine->image_paths ?? [];
        $removeImages = $request->input('remove_medicine_images', []);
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
        foreach ($request->file('medicine_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'medicine-images');
        }

        $medicine->update([
            'room_id' => $roomId,
            'recorded_at' => $recordedAt,
            'medicine' => $validated['medicine_name'] ?? null,
            'quantity' => $validated['medicine_quantity'] ?? null,
            'unit' => $validated['medicine_unit'] ?? null,
            'note' => $validated['medicine_note'] ?? null,
            'extra_note' => $validated['medicine_note_extra'] ?? null,
            'image_paths' => $imagePaths,
        ]);

        $medicine->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'updated',
                'medicine',
                $medicine->id,
                $childIds,
                $medicine->recorded_at ?? $medicine->updated_at,
                [
                    'type' => $medicine->medicine,
                    'quantity' => $medicine->quantity,
                    'unit' => $medicine->unit,
                    'note' => $medicine->note,
                    'extra_note' => $medicine->extra_note,
                ]
            );
        }

        return response()->json([
            'id' => $medicine->id,
            'message' => 'Medicine updated.',
        ]);
    }

    public function destroy(Medicine $medicine)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($medicine->nursery_id !== $nursery->id) {
            abort(403);
        }

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            $childIds = $medicine->children()->pluck('children.id')->toArray();
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $medicine->room_id,
                'deleted',
                'medicine',
                $medicine->id,
                $childIds,
                $medicine->recorded_at ?? $medicine->created_at,
                [
                    'type' => $medicine->medicine,
                    'quantity' => $medicine->quantity,
                    'unit' => $medicine->unit,
                    'note' => $medicine->note,
                    'extra_note' => $medicine->extra_note,
                ]
            );
        }

        foreach ($medicine->image_paths ?? [] as $path) {
            $this->deleteUpload($path);
        }

        $medicine->delete();

        return response()->json(['message' => 'Medicine deleted.']);
    }

    public function show(Medicine $medicine)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($medicine->nursery_id !== $nursery->id) {
            abort(403);
        }

        $medicine->load(['children', 'user', 'room']);

        return view('medicines.show', compact('medicine'));
    }

    private function storeUpload($file, string $folder): string
    {
        $destination = public_path('uploads/' . $folder);
        if (!is_dir($destination)) {
            mkdir($destination, 0755, true);
        }
        $filename = uniqid('medicine_', true) . '.' . $file->getClientOriginalExtension();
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
