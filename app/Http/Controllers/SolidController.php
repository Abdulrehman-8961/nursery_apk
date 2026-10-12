<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\Room;
use App\Models\Solid;
use App\Services\StaffActionLogService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class SolidController extends Controller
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
            'solid_children' => ['required', 'array', 'min:1'],
            'solid_children.*' => ['integer', 'exists:children,id'],
            'solid_date' => ['nullable', 'date'],
            'solid_start_time' => ['nullable', 'date_format:H:i'],
            'solid_end_time' => ['nullable', 'date_format:H:i'],
            'solid_duration_hours' => ['nullable', 'integer', 'min:0'],
            'solid_duration_minutes' => ['nullable', 'integer', 'min:0', 'max:59'],
            'solid_type' => ['nullable', 'string', 'max:50'],
            'solid_food_item' => ['nullable', 'string', 'max:255'],
            'solid_quantity_amount' => ['nullable', 'string', 'max:50'],
            'solid_quantity_unit' => ['nullable', 'string', 'max:50'],
            'solid_menu_type' => ['nullable', 'string', 'max:50'],
            'solid_reaction' => ['nullable', 'string', 'max:20'],
            'solid_note' => ['nullable', 'string', 'max:5000'],
            'solid_note_extra' => ['nullable', 'string', 'max:5000'],
            'solid_images' => ['nullable', 'array'],
            'solid_images.*' => ['image_or_heic', 'max:10240'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['solid_children'])
            ->pluck('id')
            ->toArray();

        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $startAt = null;
        if (!empty($validated['solid_date']) || !empty($validated['solid_start_time'])) {
            $datePart = $validated['solid_date'] ?? now()->toDateString();
            $timePart = $validated['solid_start_time'] ?? now()->format('H:i');
            $startAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $endAt = null;
        if (!empty($validated['solid_date']) || !empty($validated['solid_end_time'])) {
            $datePart = $validated['solid_date'] ?? now()->toDateString();
            $timePart = $validated['solid_end_time'] ?? now()->format('H:i');
            $endAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $duration = (int) ($validated['solid_duration_hours'] ?? 0) * 60 + (int) ($validated['solid_duration_minutes'] ?? 0);

        $imagePaths = [];
        foreach ($request->file('solid_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'solid-images');
        }

        $solid = Solid::create([
            'nursery_id' => $nursery->id,
            'room_id' => $roomId,
            'user_id' => $user->id,
            'start_time' => $startAt,
            'end_time' => $endAt,
            'duration_minutes' => $duration,
            'solid_type' => $validated['solid_type'] ?? null,
            'food_item' => $validated['solid_food_item'] ?? null,
            'quantity_amount' => $validated['solid_quantity_amount'] ?? null,
            'quantity_unit' => $validated['solid_quantity_unit'] ?? null,
            'menu_type' => $validated['solid_menu_type'] ?? null,
            'reaction' => $validated['solid_reaction'] ?? null,
            'note' => $validated['solid_note'] ?? null,
            'extra_note' => $validated['solid_note_extra'] ?? null,
            'image_paths' => $imagePaths,
        ]);

        $solid->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'created',
                'solid',
                $solid->id,
                $childIds,
                $solid->start_time ?? $solid->created_at,
                [
                    'type' => $solid->solid_type,
                    'food_item' => $solid->food_item,
                    'menu_type' => $solid->menu_type,
                    'reaction' => $solid->reaction,
                    'quantity' => $solid->quantity_amount,
                    'unit' => $solid->quantity_unit,
                    'note' => $solid->note,
                    'extra_note' => $solid->extra_note,
                    'start_time' => $solid->start_time,
                    'end_time' => $solid->end_time,
                ]
            );
        }

        return response()->json([
            'id' => $solid->id,
            'message' => 'Solid saved.',
        ]);
    }

    public function update(Request $request, Solid $solid)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($solid->nursery_id !== $nursery->id) {
            abort(403);
        }

        $validated = $request->validate([
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'solid_children' => ['required', 'array', 'min:1'],
            'solid_children.*' => ['integer', 'exists:children,id'],
            'solid_date' => ['nullable', 'date'],
            'solid_start_time' => ['nullable', 'date_format:H:i'],
            'solid_end_time' => ['nullable', 'date_format:H:i'],
            'solid_duration_hours' => ['nullable', 'integer', 'min:0'],
            'solid_duration_minutes' => ['nullable', 'integer', 'min:0', 'max:59'],
            'solid_type' => ['nullable', 'string', 'max:50'],
            'solid_food_item' => ['nullable', 'string', 'max:255'],
            'solid_quantity_amount' => ['nullable', 'string', 'max:50'],
            'solid_quantity_unit' => ['nullable', 'string', 'max:50'],
            'solid_menu_type' => ['nullable', 'string', 'max:50'],
            'solid_reaction' => ['nullable', 'string', 'max:20'],
            'solid_note' => ['nullable', 'string', 'max:5000'],
            'solid_note_extra' => ['nullable', 'string', 'max:5000'],
            'solid_images' => ['nullable', 'array'],
            'solid_images.*' => ['image_or_heic', 'max:10240'],
            'remove_solid_images' => ['nullable', 'array'],
            'remove_solid_images.*' => ['string'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['solid_children'])
            ->pluck('id')
            ->toArray();

        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $startAt = null;
        if (!empty($validated['solid_date']) || !empty($validated['solid_start_time'])) {
            $datePart = $validated['solid_date'] ?? now()->toDateString();
            $timePart = $validated['solid_start_time'] ?? now()->format('H:i');
            $startAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $endAt = null;
        if (!empty($validated['solid_date']) || !empty($validated['solid_end_time'])) {
            $datePart = $validated['solid_date'] ?? now()->toDateString();
            $timePart = $validated['solid_end_time'] ?? now()->format('H:i');
            $endAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $duration = (int) ($validated['solid_duration_hours'] ?? 0) * 60 + (int) ($validated['solid_duration_minutes'] ?? 0);

        $imagePaths = $solid->image_paths ?? [];
        $removeImages = $request->input('remove_solid_images', []);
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
        foreach ($request->file('solid_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'solid-images');
        }

        $solid->update([
            'room_id' => $roomId,
            'start_time' => $startAt,
            'end_time' => $endAt,
            'duration_minutes' => $duration,
            'solid_type' => $validated['solid_type'] ?? null,
            'food_item' => $validated['solid_food_item'] ?? null,
            'quantity_amount' => $validated['solid_quantity_amount'] ?? null,
            'quantity_unit' => $validated['solid_quantity_unit'] ?? null,
            'menu_type' => $validated['solid_menu_type'] ?? null,
            'reaction' => $validated['solid_reaction'] ?? null,
            'note' => $validated['solid_note'] ?? null,
            'extra_note' => $validated['solid_note_extra'] ?? null,
            'image_paths' => $imagePaths,
        ]);

        $solid->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'updated',
                'solid',
                $solid->id,
                $childIds,
                $solid->start_time ?? $solid->updated_at,
                [
                    'type' => $solid->solid_type,
                    'food_item' => $solid->food_item,
                    'menu_type' => $solid->menu_type,
                    'reaction' => $solid->reaction,
                    'quantity' => $solid->quantity_amount,
                    'unit' => $solid->quantity_unit,
                    'note' => $solid->note,
                    'extra_note' => $solid->extra_note,
                    'start_time' => $solid->start_time,
                    'end_time' => $solid->end_time,
                ]
            );
        }

        return response()->json([
            'id' => $solid->id,
            'message' => 'Solid updated.',
        ]);
    }

    public function destroy(Solid $solid)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($solid->nursery_id !== $nursery->id) {
            abort(403);
        }

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            $childIds = $solid->children()->pluck('children.id')->toArray();
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $solid->room_id,
                'deleted',
                'solid',
                $solid->id,
                $childIds,
                $solid->start_time ?? $solid->created_at,
                [
                    'type' => $solid->solid_type,
                    'food_item' => $solid->food_item,
                    'menu_type' => $solid->menu_type,
                    'reaction' => $solid->reaction,
                    'quantity' => $solid->quantity_amount,
                    'unit' => $solid->quantity_unit,
                    'note' => $solid->note,
                    'extra_note' => $solid->extra_note,
                    'start_time' => $solid->start_time,
                    'end_time' => $solid->end_time,
                ]
            );
        }

        foreach ($solid->image_paths ?? [] as $path) {
            $this->deleteUpload($path);
        }

        $solid->delete();

        return response()->json(['message' => 'Solid deleted.']);
    }

    public function show(Solid $solid)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($solid->nursery_id !== $nursery->id) {
            abort(403);
        }

        $solid->load(['children', 'user', 'room']);

        return view('solids.show', compact('solid'));
    }

    private function storeUpload($file, string $folder): string
    {
        $destination = public_path('uploads/' . $folder);
        if (!is_dir($destination)) {
            mkdir($destination, 0755, true);
        }
        $filename = uniqid('solid_', true) . '.' . $file->getClientOriginalExtension();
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
