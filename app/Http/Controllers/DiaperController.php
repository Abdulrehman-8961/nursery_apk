<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\Diaper;
use App\Models\Room;
use App\Services\StaffActionLogService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DiaperController extends Controller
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
            'diaper_children' => ['required', 'array', 'min:1'],
            'diaper_children.*' => ['integer', 'exists:children,id'],
            'diaper_date' => ['nullable', 'date'],
            'diaper_time' => ['nullable', 'date_format:H:i'],
            'diaper_type' => ['nullable', 'string', 'max:20'],
            'open_air_accident' => ['nullable'],
            'diaper_cream' => ['nullable'],
            'diaper_leak' => ['nullable'],
            'diaper_quantity' => ['nullable', 'string', 'max:50'],
            'stool_consistency' => ['nullable', 'string', 'max:50'],
            'stool_color' => ['nullable', 'string', 'max:50'],
            'diaper_note' => ['nullable', 'string', 'max:5000'],
            'diaper_note_extra' => ['nullable', 'string', 'max:5000'],
            'diaper_images' => ['nullable', 'array'],
            'diaper_images.*' => ['image_or_heic', 'max:10240'],
            'remove_diaper_images' => ['nullable', 'array'],
            'remove_diaper_images.*' => ['string'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['diaper_children'])
            ->pluck('id')
            ->toArray();

        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $changedAt = null;
        if (!empty($validated['diaper_date']) || !empty($validated['diaper_time'])) {
            $datePart = $validated['diaper_date'] ?? now()->toDateString();
            $timePart = $validated['diaper_time'] ?? now()->format('H:i');
            $changedAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $imagePaths = [];
        foreach ($request->file('diaper_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'diaper-images');
        }

        $diaper = Diaper::create([
            'nursery_id' => $nursery->id,
            'room_id' => $roomId,
            'user_id' => $user->id,
            'changed_at' => $changedAt,
            'type' => $validated['diaper_type'] ?? null,
            'open_air_accident' => $request->boolean('open_air_accident'),
            'diaper_cream' => $request->boolean('diaper_cream'),
            'diaper_leak' => $request->boolean('diaper_leak'),
            'quantity' => $validated['diaper_quantity'] ?? null,
            'stool_consistency' => $validated['stool_consistency'] ?? null,
            'stool_color' => $validated['stool_color'] ?? null,
            'note' => $validated['diaper_note'] ?? null,
            'extra_note' => $validated['diaper_note_extra'] ?? null,
            'image_paths' => $imagePaths,
        ]);

        $diaper->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'created',
                'diaper',
                $diaper->id,
                $childIds,
                $diaper->changed_at ?? $diaper->created_at,
                [
                    'type' => $diaper->type,
                    'quantity' => $diaper->quantity,
                    'note' => $diaper->note,
                    'extra_note' => $diaper->extra_note,
                ]
            );
        }

        return response()->json([
            'id' => $diaper->id,
            'message' => 'Diaper saved.',
        ]);
    }

    public function show(Diaper $diaper)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($diaper->nursery_id !== $nursery->id) {
            abort(403);
        }

        $diaper->load(['children', 'user', 'room']);

        return view('diapers.show', compact('diaper'));
    }

    public function update(Request $request, Diaper $diaper)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($diaper->nursery_id !== $nursery->id) {
            abort(403);
        }

        $validated = $request->validate([
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'diaper_children' => ['required', 'array', 'min:1'],
            'diaper_children.*' => ['integer', 'exists:children,id'],
            'diaper_date' => ['nullable', 'date'],
            'diaper_time' => ['nullable', 'date_format:H:i'],
            'diaper_type' => ['nullable', 'string', 'max:20'],
            'open_air_accident' => ['nullable'],
            'diaper_cream' => ['nullable'],
            'diaper_leak' => ['nullable'],
            'diaper_quantity' => ['nullable', 'string', 'max:50'],
            'stool_consistency' => ['nullable', 'string', 'max:50'],
            'stool_color' => ['nullable', 'string', 'max:50'],
            'diaper_note' => ['nullable', 'string', 'max:5000'],
            'diaper_note_extra' => ['nullable', 'string', 'max:5000'],
            'diaper_images' => ['nullable', 'array'],
            'diaper_images.*' => ['image_or_heic', 'max:10240'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['diaper_children'])
            ->pluck('id')
            ->toArray();

        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $changedAt = null;
        if (!empty($validated['diaper_date']) || !empty($validated['diaper_time'])) {
            $datePart = $validated['diaper_date'] ?? now()->toDateString();
            $timePart = $validated['diaper_time'] ?? now()->format('H:i');
            $changedAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $imagePaths = $diaper->image_paths ?? [];
        $removeImages = $request->input('remove_diaper_images', []);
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
        foreach ($request->file('diaper_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'diaper-images');
        }

        $diaper->update([
            'room_id' => $roomId,
            'changed_at' => $changedAt,
            'type' => $validated['diaper_type'] ?? null,
            'open_air_accident' => $request->boolean('open_air_accident'),
            'diaper_cream' => $request->boolean('diaper_cream'),
            'diaper_leak' => $request->boolean('diaper_leak'),
            'quantity' => $validated['diaper_quantity'] ?? null,
            'stool_consistency' => $validated['stool_consistency'] ?? null,
            'stool_color' => $validated['stool_color'] ?? null,
            'note' => $validated['diaper_note'] ?? null,
            'extra_note' => $validated['diaper_note_extra'] ?? null,
            'image_paths' => $imagePaths,
        ]);

        $diaper->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'updated',
                'diaper',
                $diaper->id,
                $childIds,
                $diaper->changed_at ?? $diaper->updated_at,
                [
                    'type' => $diaper->type,
                    'quantity' => $diaper->quantity,
                    'note' => $diaper->note,
                    'extra_note' => $diaper->extra_note,
                ]
            );
        }

        return response()->json([
            'id' => $diaper->id,
            'message' => 'Diaper updated.',
        ]);
    }

    public function destroy(Diaper $diaper)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($diaper->nursery_id !== $nursery->id) {
            abort(403);
        }

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            $childIds = $diaper->children()->pluck('children.id')->toArray();
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $diaper->room_id,
                'deleted',
                'diaper',
                $diaper->id,
                $childIds,
                $diaper->changed_at ?? $diaper->created_at,
                [
                    'type' => $diaper->type,
                    'quantity' => $diaper->quantity,
                    'note' => $diaper->note,
                    'extra_note' => $diaper->extra_note,
                ]
            );
        }

        foreach ($diaper->image_paths ?? [] as $path) {
            if ($path) {
                $this->deleteUpload($path);
            }
        }

        $diaper->children()->detach();
        $diaper->delete();

        return response()->json(['message' => 'Diaper deleted.']);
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
        $filename = uniqid('diaper_', true) . '.' . $file->getClientOriginalExtension();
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
