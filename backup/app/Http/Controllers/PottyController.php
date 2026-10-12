<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\Potty;
use App\Models\Room;
use App\Services\StaffActionLogService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PottyController extends Controller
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
            'potty_children' => ['required', 'array', 'min:1'],
            'potty_children.*' => ['integer', 'exists:children,id'],
            'potty_date' => ['nullable', 'date'],
            'potty_start_time' => ['nullable', 'date_format:H:i'],
            'potty_end_time' => ['nullable', 'date_format:H:i'],
            'potty_duration_hours' => ['nullable', 'integer', 'min:0'],
            'potty_duration_minutes' => ['nullable', 'integer', 'min:0', 'max:59'],
            'potty_poo' => ['nullable', 'boolean'],
            'potty_pee' => ['nullable', 'boolean'],
            'potty_empty' => ['nullable', 'boolean'],
            'potty_accident' => ['nullable', 'boolean'],
            'potty_note' => ['nullable', 'string', 'max:5000'],
            'potty_note_extra' => ['nullable', 'string', 'max:5000'],
            'potty_images' => ['nullable', 'array'],
            'potty_images.*' => ['image_or_heic', 'max:10240'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['potty_children'])
            ->pluck('id')
            ->toArray();

        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $startAt = null;
        if (!empty($validated['potty_date']) || !empty($validated['potty_start_time'])) {
            $datePart = $validated['potty_date'] ?? now()->toDateString();
            $timePart = $validated['potty_start_time'] ?? now()->format('H:i');
            $startAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $endAt = null;
        if (!empty($validated['potty_date']) || !empty($validated['potty_end_time'])) {
            $datePart = $validated['potty_date'] ?? now()->toDateString();
            $timePart = $validated['potty_end_time'] ?? now()->format('H:i');
            $endAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $duration = (int) ($validated['potty_duration_hours'] ?? 0) * 60 + (int) ($validated['potty_duration_minutes'] ?? 0);

        $imagePaths = [];
        foreach ($request->file('potty_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'potty-images');
        }

        $potty = Potty::create([
            'nursery_id' => $nursery->id,
            'room_id' => $roomId,
            'user_id' => $user->id,
            'start_time' => $startAt,
            'end_time' => $endAt,
            'duration_minutes' => $duration,
            'poo' => $request->boolean('potty_poo'),
            'pee' => $request->boolean('potty_pee'),
            'empty' => $request->boolean('potty_empty'),
            'accident' => $request->boolean('potty_accident'),
            'note' => $validated['potty_note'] ?? null,
            'extra_note' => $validated['potty_note_extra'] ?? null,
            'image_paths' => $imagePaths,
        ]);

        $potty->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'created',
                'potty',
                $potty->id,
                $childIds,
                $potty->start_time ?? $potty->created_at,
                [
                    'note' => $potty->note,
                    'extra_note' => $potty->extra_note,
                    'start_time' => $potty->start_time,
                    'end_time' => $potty->end_time,
                ]
            );
        }

        return response()->json([
            'id' => $potty->id,
            'message' => 'Potty saved.',
        ]);
    }

    public function update(Request $request, Potty $potty)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($potty->nursery_id !== $nursery->id) {
            abort(403);
        }

        $validated = $request->validate([
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'potty_children' => ['required', 'array', 'min:1'],
            'potty_children.*' => ['integer', 'exists:children,id'],
            'potty_date' => ['nullable', 'date'],
            'potty_start_time' => ['nullable', 'date_format:H:i'],
            'potty_end_time' => ['nullable', 'date_format:H:i'],
            'potty_duration_hours' => ['nullable', 'integer', 'min:0'],
            'potty_duration_minutes' => ['nullable', 'integer', 'min:0', 'max:59'],
            'potty_poo' => ['nullable', 'boolean'],
            'potty_pee' => ['nullable', 'boolean'],
            'potty_empty' => ['nullable', 'boolean'],
            'potty_accident' => ['nullable', 'boolean'],
            'potty_note' => ['nullable', 'string', 'max:5000'],
            'potty_note_extra' => ['nullable', 'string', 'max:5000'],
            'potty_images' => ['nullable', 'array'],
            'potty_images.*' => ['image_or_heic', 'max:10240'],
            'remove_potty_images' => ['nullable', 'array'],
            'remove_potty_images.*' => ['string'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['potty_children'])
            ->pluck('id')
            ->toArray();

        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $startAt = null;
        if (!empty($validated['potty_date']) || !empty($validated['potty_start_time'])) {
            $datePart = $validated['potty_date'] ?? now()->toDateString();
            $timePart = $validated['potty_start_time'] ?? now()->format('H:i');
            $startAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $endAt = null;
        if (!empty($validated['potty_date']) || !empty($validated['potty_end_time'])) {
            $datePart = $validated['potty_date'] ?? now()->toDateString();
            $timePart = $validated['potty_end_time'] ?? now()->format('H:i');
            $endAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $duration = (int) ($validated['potty_duration_hours'] ?? 0) * 60 + (int) ($validated['potty_duration_minutes'] ?? 0);

        $imagePaths = $potty->image_paths ?? [];
        $removeImages = $request->input('remove_potty_images', []);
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
        foreach ($request->file('potty_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'potty-images');
        }

        $potty->update([
            'room_id' => $roomId,
            'start_time' => $startAt,
            'end_time' => $endAt,
            'duration_minutes' => $duration,
            'poo' => $request->boolean('potty_poo'),
            'pee' => $request->boolean('potty_pee'),
            'empty' => $request->boolean('potty_empty'),
            'accident' => $request->boolean('potty_accident'),
            'note' => $validated['potty_note'] ?? null,
            'extra_note' => $validated['potty_note_extra'] ?? null,
            'image_paths' => $imagePaths,
        ]);

        $potty->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'updated',
                'potty',
                $potty->id,
                $childIds,
                $potty->start_time ?? $potty->updated_at,
                [
                    'note' => $potty->note,
                    'extra_note' => $potty->extra_note,
                    'start_time' => $potty->start_time,
                    'end_time' => $potty->end_time,
                ]
            );
        }

        return response()->json([
            'id' => $potty->id,
            'message' => 'Potty updated.',
        ]);
    }

    public function destroy(Potty $potty)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($potty->nursery_id !== $nursery->id) {
            abort(403);
        }

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            $childIds = $potty->children()->pluck('children.id')->toArray();
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $potty->room_id,
                'deleted',
                'potty',
                $potty->id,
                $childIds,
                $potty->start_time ?? $potty->created_at,
                [
                    'note' => $potty->note,
                    'extra_note' => $potty->extra_note,
                    'start_time' => $potty->start_time,
                    'end_time' => $potty->end_time,
                ]
            );
        }

        foreach ($potty->image_paths ?? [] as $path) {
            $this->deleteUpload($path);
        }

        $potty->delete();

        return response()->json(['message' => 'Potty deleted.']);
    }

    public function show(Potty $potty)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($potty->nursery_id !== $nursery->id) {
            abort(403);
        }

        $potty->load(['children', 'user', 'room']);

        return view('potties.show', compact('potty'));
    }

    private function storeUpload($file, string $folder): string
    {
        $destination = public_path('uploads/' . $folder);
        if (!is_dir($destination)) {
            mkdir($destination, 0755, true);
        }
        $filename = uniqid('potty_', true) . '.' . $file->getClientOriginalExtension();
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
