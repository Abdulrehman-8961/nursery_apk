<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\Room;
use App\Models\Teething;
use App\Services\StaffActionLogService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TeethingController extends Controller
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
            'teething_children' => ['required', 'array', 'min:1'],
            'teething_children.*' => ['integer', 'exists:children,id'],
            'teething_tooth_key' => ['nullable', 'string', 'max:100'],
            'teething_tooth_label' => ['nullable', 'string', 'max:255'],
            'teething_date' => ['nullable', 'date'],
            'teething_time' => ['nullable', 'date_format:H:i'],
            'teething_erupted' => ['nullable', 'boolean'],
            'teething_lost' => ['nullable', 'boolean'],
            'teething_note_extra' => ['nullable', 'string', 'max:5000'],
            'teething_images' => ['nullable', 'array'],
            'teething_images.*' => ['image_or_heic', 'max:10240'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['teething_children'])
            ->pluck('id')
            ->toArray();

        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $recordedAt = null;
        if (!empty($validated['teething_date']) || !empty($validated['teething_time'])) {
            $datePart = $validated['teething_date'] ?? now()->toDateString();
            $timePart = $validated['teething_time'] ?? now()->format('H:i');
            $recordedAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $imagePaths = [];
        foreach ($request->file('teething_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'teething-images');
        }

        $teething = Teething::create([
            'nursery_id' => $nursery->id,
            'room_id' => $roomId,
            'user_id' => $user->id,
            'tooth_key' => $validated['teething_tooth_key'] ?? null,
            'tooth_label' => $validated['teething_tooth_label'] ?? null,
            'recorded_at' => $recordedAt,
            'erupted' => $request->boolean('teething_erupted'),
            'lost' => $request->boolean('teething_lost'),
            'extra_note' => $validated['teething_note_extra'] ?? null,
            'image_paths' => $imagePaths,
        ]);

        $teething->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'created',
                'teething',
                $teething->id,
                $childIds,
                $teething->recorded_at ?? $teething->created_at,
                [
                    'title' => $teething->tooth_label ?: $teething->tooth_key,
                    'type' => $teething->erupted ? 'Erupted' : ($teething->lost ? 'Lost' : null),
                    'extra_note' => $teething->extra_note,
                ]
            );
        }

        return response()->json([
            'id' => $teething->id,
            'message' => 'Teething saved.',
        ]);
    }

    public function update(Request $request, Teething $teething)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($teething->nursery_id !== $nursery->id) {
            abort(403);
        }

        $validated = $request->validate([
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'teething_children' => ['required', 'array', 'min:1'],
            'teething_children.*' => ['integer', 'exists:children,id'],
            'teething_tooth_key' => ['nullable', 'string', 'max:100'],
            'teething_tooth_label' => ['nullable', 'string', 'max:255'],
            'teething_date' => ['nullable', 'date'],
            'teething_time' => ['nullable', 'date_format:H:i'],
            'teething_erupted' => ['nullable', 'boolean'],
            'teething_lost' => ['nullable', 'boolean'],
            'teething_note_extra' => ['nullable', 'string', 'max:5000'],
            'teething_images' => ['nullable', 'array'],
            'teething_images.*' => ['image_or_heic', 'max:10240'],
            'remove_teething_images' => ['nullable', 'array'],
            'remove_teething_images.*' => ['string'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['teething_children'])
            ->pluck('id')
            ->toArray();

        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $recordedAt = null;
        if (!empty($validated['teething_date']) || !empty($validated['teething_time'])) {
            $datePart = $validated['teething_date'] ?? now()->toDateString();
            $timePart = $validated['teething_time'] ?? now()->format('H:i');
            $recordedAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $imagePaths = $teething->image_paths ?? [];
        $removeImages = $request->input('remove_teething_images', []);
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
        foreach ($request->file('teething_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'teething-images');
        }

        $teething->update([
            'room_id' => $roomId,
            'tooth_key' => $validated['teething_tooth_key'] ?? null,
            'tooth_label' => $validated['teething_tooth_label'] ?? null,
            'recorded_at' => $recordedAt,
            'erupted' => $request->boolean('teething_erupted'),
            'lost' => $request->boolean('teething_lost'),
            'extra_note' => $validated['teething_note_extra'] ?? null,
            'image_paths' => $imagePaths,
        ]);

        $teething->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'updated',
                'teething',
                $teething->id,
                $childIds,
                $teething->recorded_at ?? $teething->updated_at,
                [
                    'title' => $teething->tooth_label ?: $teething->tooth_key,
                    'type' => $teething->erupted ? 'Erupted' : ($teething->lost ? 'Lost' : null),
                    'extra_note' => $teething->extra_note,
                ]
            );
        }

        return response()->json([
            'id' => $teething->id,
            'message' => 'Teething updated.',
        ]);
    }

    public function destroy(Teething $teething)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($teething->nursery_id !== $nursery->id) {
            abort(403);
        }

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            $childIds = $teething->children()->pluck('children.id')->toArray();
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $teething->room_id,
                'deleted',
                'teething',
                $teething->id,
                $childIds,
                $teething->recorded_at ?? $teething->created_at,
                [
                    'title' => $teething->tooth_label ?: $teething->tooth_key,
                    'type' => $teething->erupted ? 'Erupted' : ($teething->lost ? 'Lost' : null),
                    'extra_note' => $teething->extra_note,
                ]
            );
        }

        foreach ($teething->image_paths ?? [] as $path) {
            $this->deleteUpload($path);
        }

        $teething->delete();

        return response()->json(['message' => 'Teething deleted.']);
    }

    public function show(Teething $teething)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($teething->nursery_id !== $nursery->id) {
            abort(403);
        }

        $teething->load(['children', 'user', 'room']);

        return view('teethings.show', compact('teething'));
    }

    private function storeUpload($file, string $folder): string
    {
        $destination = public_path('uploads/' . $folder);
        if (!is_dir($destination)) {
            mkdir($destination, 0755, true);
        }
        $filename = uniqid('teething_', true) . '.' . $file->getClientOriginalExtension();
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
