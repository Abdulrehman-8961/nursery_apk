<?php

namespace App\Http\Controllers;

use App\Models\Bottle;
use App\Models\Child;
use App\Models\Room;
use App\Services\StaffActionLogService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class BottleController extends Controller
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
            'bottle_children' => ['required', 'array', 'min:1'],
            'bottle_children.*' => ['integer', 'exists:children,id'],
            'bottle_date' => ['nullable', 'date'],
            'bottle_time' => ['nullable', 'date_format:H:i'],
            'duration_hours' => ['nullable', 'integer', 'min:0'],
            'duration_minutes' => ['nullable', 'integer', 'min:0', 'max:59'],
            'bottle_type' => ['nullable', 'string', 'max:50'],
            'bottle_quantity' => ['nullable', 'numeric', 'min:0'],
            'bottle_unit' => ['nullable', 'string', 'max:10'],
            'bottle_reaction' => ['nullable', 'string', 'max:20'],
            'bottle_note' => ['nullable', 'string', 'max:5000'],
            'bottle_note_extra' => ['nullable', 'string', 'max:5000'],
            'bottle_images' => ['nullable', 'array'],
            'bottle_images.*' => ['image_or_heic', 'max:10240'],
            'remove_bottle_images' => ['nullable', 'array'],
            'remove_bottle_images.*' => ['string'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['bottle_children'])
            ->pluck('id')
            ->toArray();

        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $servedAt = null;
        if (!empty($validated['bottle_date']) || !empty($validated['bottle_time'])) {
            $datePart = $validated['bottle_date'] ?? now()->toDateString();
            $timePart = $validated['bottle_time'] ?? now()->format('H:i');
            $servedAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $duration = (int) ($validated['duration_hours'] ?? 0) * 60 + (int) ($validated['duration_minutes'] ?? 0);

        $imagePaths = [];
        foreach ($request->file('bottle_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'bottle-images');
        }

        $bottle = Bottle::create([
            'nursery_id' => $nursery->id,
            'room_id' => $roomId,
            'user_id' => $user->id,
            'served_at' => $servedAt,
            'duration_minutes' => $duration,
            'type' => $validated['bottle_type'] ?? null,
            'quantity' => $validated['bottle_quantity'] ?? null,
            'unit' => $validated['bottle_unit'] ?? null,
            'reaction' => $validated['bottle_reaction'] ?? null,
            'note' => $validated['bottle_note'] ?? null,
            'extra_note' => $validated['bottle_note_extra'] ?? null,
            'image_paths' => $imagePaths,
        ]);

        $bottle->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'created',
                'bottle',
                $bottle->id,
                $childIds,
                $bottle->served_at ?? $bottle->created_at,
                [
                    'type' => $bottle->type,
                    'reaction' => $bottle->reaction,
                    'quantity' => $bottle->quantity,
                    'unit' => $bottle->unit,
                    'note' => $bottle->note,
                    'extra_note' => $bottle->extra_note,
                ]
            );
        }

        return response()->json([
            'id' => $bottle->id,
            'message' => 'Bottle saved.',
        ]);
    }

    public function show(Bottle $bottle)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($bottle->nursery_id !== $nursery->id) {
            abort(403);
        }

        $bottle->load(['children', 'user', 'room']);

        return view('bottles.show', compact('bottle'));
    }

    public function update(Request $request, Bottle $bottle)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($bottle->nursery_id !== $nursery->id) {
            abort(403);
        }

        $validated = $request->validate([
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'bottle_children' => ['required', 'array', 'min:1'],
            'bottle_children.*' => ['integer', 'exists:children,id'],
            'bottle_date' => ['nullable', 'date'],
            'bottle_time' => ['nullable', 'date_format:H:i'],
            'duration_hours' => ['nullable', 'integer', 'min:0'],
            'duration_minutes' => ['nullable', 'integer', 'min:0', 'max:59'],
            'bottle_type' => ['nullable', 'string', 'max:50'],
            'bottle_quantity' => ['nullable', 'numeric', 'min:0'],
            'bottle_unit' => ['nullable', 'string', 'max:10'],
            'bottle_reaction' => ['nullable', 'string', 'max:20'],
            'bottle_note' => ['nullable', 'string', 'max:5000'],
            'bottle_note_extra' => ['nullable', 'string', 'max:5000'],
            'bottle_images' => ['nullable', 'array'],
            'bottle_images.*' => ['image_or_heic', 'max:10240'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['bottle_children'])
            ->pluck('id')
            ->toArray();

        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $servedAt = null;
        if (!empty($validated['bottle_date']) || !empty($validated['bottle_time'])) {
            $datePart = $validated['bottle_date'] ?? now()->toDateString();
            $timePart = $validated['bottle_time'] ?? now()->format('H:i');
            $servedAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $duration = (int) ($validated['duration_hours'] ?? 0) * 60 + (int) ($validated['duration_minutes'] ?? 0);

        $imagePaths = $bottle->image_paths ?? [];
        $removeImages = $request->input('remove_bottle_images', []);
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
        foreach ($request->file('bottle_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'bottle-images');
        }

        $bottle->update([
            'room_id' => $roomId,
            'served_at' => $servedAt,
            'duration_minutes' => $duration,
            'type' => $validated['bottle_type'] ?? null,
            'quantity' => $validated['bottle_quantity'] ?? null,
            'unit' => $validated['bottle_unit'] ?? null,
            'reaction' => $validated['bottle_reaction'] ?? null,
            'note' => $validated['bottle_note'] ?? null,
            'extra_note' => $validated['bottle_note_extra'] ?? null,
            'image_paths' => $imagePaths,
        ]);

        $bottle->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'updated',
                'bottle',
                $bottle->id,
                $childIds,
                $bottle->served_at ?? $bottle->updated_at,
                [
                    'type' => $bottle->type,
                    'reaction' => $bottle->reaction,
                    'quantity' => $bottle->quantity,
                    'unit' => $bottle->unit,
                    'note' => $bottle->note,
                    'extra_note' => $bottle->extra_note,
                ]
            );
        }

        return response()->json([
            'id' => $bottle->id,
            'message' => 'Bottle updated.',
        ]);
    }

    public function destroy(Bottle $bottle)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($bottle->nursery_id !== $nursery->id) {
            abort(403);
        }

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            $childIds = $bottle->children()->pluck('children.id')->toArray();
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $bottle->room_id,
                'deleted',
                'bottle',
                $bottle->id,
                $childIds,
                $bottle->served_at ?? $bottle->created_at,
                [
                    'type' => $bottle->type,
                    'reaction' => $bottle->reaction,
                    'quantity' => $bottle->quantity,
                    'unit' => $bottle->unit,
                    'note' => $bottle->note,
                    'extra_note' => $bottle->extra_note,
                ]
            );
        }

        foreach ($bottle->image_paths ?? [] as $path) {
            if ($path) {
                $this->deleteUpload($path);
            }
        }

        $bottle->children()->detach();
        $bottle->delete();

        return response()->json(['message' => 'Bottle deleted.']);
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

    private function storeUpload($file, string $folder): string
    {
        $destination = public_path('uploads/' . $folder);
        if (!is_dir($destination)) {
            mkdir($destination, 0755, true);
        }
        $filename = uniqid('bottle_', true) . '.' . $file->getClientOriginalExtension();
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
}
