<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\Pumping;
use App\Models\Room;
use App\Services\StaffActionLogService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PumpingController extends Controller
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
            'pumping_children' => ['required', 'array', 'min:1'],
            'pumping_children.*' => ['integer', 'exists:children,id'],
            'pumping_date' => ['nullable', 'date'],
            'pumping_time' => ['nullable', 'date_format:H:i'],
            'pumping_duration_hours' => ['nullable', 'integer', 'min:0'],
            'pumping_duration_minutes' => ['nullable', 'integer', 'min:0', 'max:59'],
            'pumping_bottle_label' => ['nullable', 'string', 'max:255'],
            'pumping_volume' => ['nullable', 'numeric', 'min:0'],
            'pumping_unit' => ['nullable', 'string', 'max:10'],
            'pumping_side' => ['nullable', 'in:left,both,right'],
            'pumping_note' => ['nullable', 'string', 'max:5000'],
            'pumping_note_extra' => ['nullable', 'string', 'max:5000'],
            'pumping_images' => ['nullable', 'array'],
            'pumping_images.*' => ['image_or_heic', 'max:10240'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['pumping_children'])
            ->pluck('id')
            ->toArray();

        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $recordedAt = null;
        if (!empty($validated['pumping_date']) || !empty($validated['pumping_time'])) {
            $datePart = $validated['pumping_date'] ?? now()->toDateString();
            $timePart = $validated['pumping_time'] ?? now()->format('H:i');
            $recordedAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $duration = (int) ($validated['pumping_duration_hours'] ?? 0) * 60 + (int) ($validated['pumping_duration_minutes'] ?? 0);

        $imagePaths = [];
        foreach ($request->file('pumping_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'pumping-images');
        }

        $pumping = Pumping::create([
            'nursery_id' => $nursery->id,
            'room_id' => $roomId,
            'user_id' => $user->id,
            'recorded_at' => $recordedAt,
            'duration_minutes' => $duration,
            'bottle_label' => $validated['pumping_bottle_label'] ?? null,
            'volume' => $validated['pumping_volume'] ?? null,
            'unit' => $validated['pumping_unit'] ?? 'oz',
            'side' => $validated['pumping_side'] ?? null,
            'note' => $validated['pumping_note'] ?? null,
            'extra_note' => $validated['pumping_note_extra'] ?? null,
            'image_paths' => $imagePaths,
        ]);

        $pumping->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            $summary = collect([
                !empty($pumping->duration_minutes) ? ('Duration: ' . (int) $pumping->duration_minutes . 'm') : null,
                !is_null($pumping->volume) ? ('Qty: ' . $pumping->volume . (!empty($pumping->unit) ? (' ' . $pumping->unit) : '')) : null,
                !empty($pumping->side) ? ('Type: ' . ucfirst((string) $pumping->side)) : null,
                !empty($pumping->bottle_label) ? ('Body: Bottle label: ' . $pumping->bottle_label) : null,
                !empty($pumping->note) ? ('Note: ' . $pumping->note) : null,
                !empty($pumping->extra_note) ? ('Extra Note: ' . $pumping->extra_note) : null,
            ])->filter()->implode(' | ');

            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'created',
                'pumping',
                $pumping->id,
                $childIds,
                $pumping->recorded_at ?? $pumping->created_at,
                [
                    'summary' => $summary,
                    'type' => $pumping->side ? ucfirst((string) $pumping->side) : null,
                    'quantity' => $pumping->volume,
                    'unit' => $pumping->unit,
                    'note' => $pumping->note,
                    'extra_note' => $pumping->extra_note,
                ]
            );
        }

        return response()->json([
            'id' => $pumping->id,
            'message' => 'Pumping saved.',
        ]);
    }

    public function update(Request $request, Pumping $pumping)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($pumping->nursery_id !== $nursery->id) {
            abort(403);
        }

        $validated = $request->validate([
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'pumping_children' => ['required', 'array', 'min:1'],
            'pumping_children.*' => ['integer', 'exists:children,id'],
            'pumping_date' => ['nullable', 'date'],
            'pumping_time' => ['nullable', 'date_format:H:i'],
            'pumping_duration_hours' => ['nullable', 'integer', 'min:0'],
            'pumping_duration_minutes' => ['nullable', 'integer', 'min:0', 'max:59'],
            'pumping_bottle_label' => ['nullable', 'string', 'max:255'],
            'pumping_volume' => ['nullable', 'numeric', 'min:0'],
            'pumping_unit' => ['nullable', 'string', 'max:10'],
            'pumping_side' => ['nullable', 'in:left,both,right'],
            'pumping_note' => ['nullable', 'string', 'max:5000'],
            'pumping_note_extra' => ['nullable', 'string', 'max:5000'],
            'pumping_images' => ['nullable', 'array'],
            'pumping_images.*' => ['image_or_heic', 'max:10240'],
            'remove_pumping_images' => ['nullable', 'array'],
            'remove_pumping_images.*' => ['string'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['pumping_children'])
            ->pluck('id')
            ->toArray();

        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $recordedAt = null;
        if (!empty($validated['pumping_date']) || !empty($validated['pumping_time'])) {
            $datePart = $validated['pumping_date'] ?? now()->toDateString();
            $timePart = $validated['pumping_time'] ?? now()->format('H:i');
            $recordedAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $duration = (int) ($validated['pumping_duration_hours'] ?? 0) * 60 + (int) ($validated['pumping_duration_minutes'] ?? 0);

        $imagePaths = $pumping->image_paths ?? [];
        $removeImages = $request->input('remove_pumping_images', []);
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
        foreach ($request->file('pumping_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'pumping-images');
        }

        $pumping->update([
            'room_id' => $roomId,
            'recorded_at' => $recordedAt,
            'duration_minutes' => $duration,
            'bottle_label' => $validated['pumping_bottle_label'] ?? null,
            'volume' => $validated['pumping_volume'] ?? null,
            'unit' => $validated['pumping_unit'] ?? 'oz',
            'side' => $validated['pumping_side'] ?? null,
            'note' => $validated['pumping_note'] ?? null,
            'extra_note' => $validated['pumping_note_extra'] ?? null,
            'image_paths' => $imagePaths,
        ]);

        $pumping->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            $summary = collect([
                !empty($pumping->duration_minutes) ? ('Duration: ' . (int) $pumping->duration_minutes . 'm') : null,
                !is_null($pumping->volume) ? ('Qty: ' . $pumping->volume . (!empty($pumping->unit) ? (' ' . $pumping->unit) : '')) : null,
                !empty($pumping->side) ? ('Type: ' . ucfirst((string) $pumping->side)) : null,
                !empty($pumping->bottle_label) ? ('Body: Bottle label: ' . $pumping->bottle_label) : null,
                !empty($pumping->note) ? ('Note: ' . $pumping->note) : null,
                !empty($pumping->extra_note) ? ('Extra Note: ' . $pumping->extra_note) : null,
            ])->filter()->implode(' | ');

            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'updated',
                'pumping',
                $pumping->id,
                $childIds,
                $pumping->recorded_at ?? $pumping->updated_at,
                [
                    'summary' => $summary,
                    'type' => $pumping->side ? ucfirst((string) $pumping->side) : null,
                    'quantity' => $pumping->volume,
                    'unit' => $pumping->unit,
                    'note' => $pumping->note,
                    'extra_note' => $pumping->extra_note,
                ]
            );
        }

        return response()->json([
            'id' => $pumping->id,
            'message' => 'Pumping updated.',
        ]);
    }

    public function destroy(Pumping $pumping)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($pumping->nursery_id !== $nursery->id) {
            abort(403);
        }

        foreach ($pumping->image_paths ?? [] as $path) {
            if ($path) {
                $this->deleteUpload($path);
            }
        }

        $pumping->delete();

        return response()->json(['message' => 'Pumping deleted.']);
    }

    public function show(Pumping $pumping)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($pumping->nursery_id !== $nursery->id) {
            abort(403);
        }

        $pumping->load(['children', 'user', 'room']);

        return view('pumpings.show', compact('pumping'));
    }

    private function storeUpload($file, string $folder): string
    {
        $destination = public_path('uploads/' . $folder);
        if (!is_dir($destination)) {
            mkdir($destination, 0755, true);
        }
        $filename = uniqid('pumping_', true) . '.' . $file->getClientOriginalExtension();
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
