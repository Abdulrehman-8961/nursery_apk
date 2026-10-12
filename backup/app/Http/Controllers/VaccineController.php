<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\Room;
use App\Models\Vaccine;
use App\Services\StaffActionLogService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class VaccineController extends Controller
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
            'vaccine_children' => ['required', 'array', 'min:1'],
            'vaccine_children.*' => ['integer', 'exists:children,id'],
            'vaccine_date' => ['nullable', 'date'],
            'vaccine_time' => ['nullable', 'date_format:H:i'],
            'vaccine_name' => ['nullable', 'string', 'max:255'],
            'vaccine_reaction' => ['nullable', 'string', 'max:20'],
            'vaccine_note' => ['nullable', 'string', 'max:5000'],
            'vaccine_note_extra' => ['nullable', 'string', 'max:5000'],
            'vaccine_images' => ['nullable', 'array'],
            'vaccine_images.*' => ['image_or_heic', 'max:10240'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['vaccine_children'])
            ->pluck('id')
            ->toArray();

        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $recordedAt = null;
        if (!empty($validated['vaccine_date']) || !empty($validated['vaccine_time'])) {
            $datePart = $validated['vaccine_date'] ?? now()->toDateString();
            $timePart = $validated['vaccine_time'] ?? now()->format('H:i');
            $recordedAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $imagePaths = [];
        foreach ($request->file('vaccine_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'vaccine-images');
        }

        $vaccine = Vaccine::create([
            'nursery_id' => $nursery->id,
            'room_id' => $roomId,
            'user_id' => $user->id,
            'recorded_at' => $recordedAt,
            'vaccine' => $validated['vaccine_name'] ?? null,
            'reaction' => $validated['vaccine_reaction'] ?? null,
            'note' => $validated['vaccine_note'] ?? null,
            'extra_note' => $validated['vaccine_note_extra'] ?? null,
            'image_paths' => $imagePaths,
        ]);

        $vaccine->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'created',
                'vaccine',
                $vaccine->id,
                $childIds,
                $vaccine->recorded_at ?? $vaccine->created_at,
                [
                    'type' => $vaccine->vaccine,
                    'reaction' => $vaccine->reaction,
                    'note' => $vaccine->note,
                    'extra_note' => $vaccine->extra_note,
                ]
            );
        }

        return response()->json([
            'id' => $vaccine->id,
            'message' => 'Vaccine saved.',
        ]);
    }

    public function update(Request $request, Vaccine $vaccine)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($vaccine->nursery_id !== $nursery->id) {
            abort(403);
        }

        $validated = $request->validate([
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'vaccine_children' => ['required', 'array', 'min:1'],
            'vaccine_children.*' => ['integer', 'exists:children,id'],
            'vaccine_date' => ['nullable', 'date'],
            'vaccine_time' => ['nullable', 'date_format:H:i'],
            'vaccine_name' => ['nullable', 'string', 'max:255'],
            'vaccine_reaction' => ['nullable', 'string', 'max:20'],
            'vaccine_note' => ['nullable', 'string', 'max:5000'],
            'vaccine_note_extra' => ['nullable', 'string', 'max:5000'],
            'vaccine_images' => ['nullable', 'array'],
            'vaccine_images.*' => ['image_or_heic', 'max:10240'],
            'remove_vaccine_images' => ['nullable', 'array'],
            'remove_vaccine_images.*' => ['string'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['vaccine_children'])
            ->pluck('id')
            ->toArray();

        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $recordedAt = null;
        if (!empty($validated['vaccine_date']) || !empty($validated['vaccine_time'])) {
            $datePart = $validated['vaccine_date'] ?? now()->toDateString();
            $timePart = $validated['vaccine_time'] ?? now()->format('H:i');
            $recordedAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $imagePaths = $vaccine->image_paths ?? [];
        $removeImages = $request->input('remove_vaccine_images', []);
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
        foreach ($request->file('vaccine_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'vaccine-images');
        }

        $vaccine->update([
            'room_id' => $roomId,
            'recorded_at' => $recordedAt,
            'vaccine' => $validated['vaccine_name'] ?? null,
            'reaction' => $validated['vaccine_reaction'] ?? null,
            'note' => $validated['vaccine_note'] ?? null,
            'extra_note' => $validated['vaccine_note_extra'] ?? null,
            'image_paths' => $imagePaths,
        ]);

        $vaccine->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'updated',
                'vaccine',
                $vaccine->id,
                $childIds,
                $vaccine->recorded_at ?? $vaccine->updated_at,
                [
                    'type' => $vaccine->vaccine,
                    'reaction' => $vaccine->reaction,
                    'note' => $vaccine->note,
                    'extra_note' => $vaccine->extra_note,
                ]
            );
        }

        return response()->json([
            'id' => $vaccine->id,
            'message' => 'Vaccine updated.',
        ]);
    }

    public function destroy(Vaccine $vaccine)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($vaccine->nursery_id !== $nursery->id) {
            abort(403);
        }

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            $childIds = $vaccine->children()->pluck('children.id')->toArray();
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $vaccine->room_id,
                'deleted',
                'vaccine',
                $vaccine->id,
                $childIds,
                $vaccine->recorded_at ?? $vaccine->created_at,
                [
                    'type' => $vaccine->vaccine,
                    'reaction' => $vaccine->reaction,
                    'note' => $vaccine->note,
                    'extra_note' => $vaccine->extra_note,
                ]
            );
        }

        foreach ($vaccine->image_paths ?? [] as $path) {
            $this->deleteUpload($path);
        }

        $vaccine->delete();

        return response()->json(['message' => 'Vaccine deleted.']);
    }

    public function show(Vaccine $vaccine)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($vaccine->nursery_id !== $nursery->id) {
            abort(403);
        }

        $vaccine->load(['children', 'user', 'room']);

        return view('vaccines.show', compact('vaccine'));
    }

    private function storeUpload($file, string $folder): string
    {
        $destination = public_path('uploads/' . $folder);
        if (!is_dir($destination)) {
            mkdir($destination, 0755, true);
        }
        $filename = uniqid('vaccine_', true) . '.' . $file->getClientOriginalExtension();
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
