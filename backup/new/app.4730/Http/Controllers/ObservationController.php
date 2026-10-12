<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\Observation;
use App\Models\Room;
use App\Services\StaffActionLogService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ObservationController extends Controller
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
            'observation_children' => ['required', 'array', 'min:1'],
            'observation_children.*' => ['integer', 'exists:children,id'],
            'observation_date' => ['nullable', 'date'],
            'observation_time' => ['nullable', 'date_format:H:i'],
            'observation_description' => ['nullable', 'string', 'max:255'],
            'observation_add_to_portfolio' => ['nullable', 'boolean'],
            'observation_topics' => ['nullable', 'array'],
            'observation_topics.*' => ['string', 'max:100'],
            'observation_notes' => ['nullable', 'string', 'max:5000'],
            'observation_staff_only' => ['nullable', 'boolean'],
            'observation_private_notes' => ['nullable', 'string', 'max:5000'],
            'observation_images' => ['nullable', 'array'],
            'observation_images.*' => ['image_or_heic', 'max:10240'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['observation_children'])
            ->pluck('id')
            ->toArray();
        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $recordedAt = null;
        if (!empty($validated['observation_date']) || !empty($validated['observation_time'])) {
            $datePart = $validated['observation_date'] ?? now()->toDateString();
            $timePart = $validated['observation_time'] ?? now()->format('H:i');
            $recordedAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $topics = array_values(array_filter($validated['observation_topics'] ?? [], fn ($value) => trim((string) $value) !== ''));

        $imagePaths = [];
        foreach ($request->file('observation_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'observation-images');
        }

        $observation = Observation::create([
            'nursery_id' => $nursery->id,
            'room_id' => $roomId,
            'user_id' => $user->id,
            'recorded_at' => $recordedAt,
            'description' => $validated['observation_description'] ?? null,
            'add_to_portfolio' => $request->boolean('observation_add_to_portfolio'),
            'topics' => $topics,
            'notes' => $validated['observation_notes'] ?? null,
            'staff_only' => $request->boolean('observation_staff_only'),
            'private_notes' => $validated['observation_private_notes'] ?? null,
            'image_paths' => $imagePaths,
        ]);

        $observation->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            $topicsSummary = implode(', ', array_values(array_filter((array) ($observation->topics ?? []))));
            $summary = collect([
                !empty($observation->description) ? ('Title: ' . $observation->description) : null,
                $topicsSummary !== '' ? ('Body: Topics: ' . $topicsSummary) : null,
                !empty($observation->notes) ? ('Note: ' . $observation->notes) : null,
            ])->filter()->implode(' | ');

            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'created',
                'observation',
                $observation->id,
                $childIds,
                $observation->recorded_at ?? $observation->created_at,
                [
                    'summary' => $summary,
                    'title' => $observation->description,
                    'note' => $observation->notes,
                ]
            );
        }

        return response()->json([
            'id' => $observation->id,
            'message' => 'Observation saved.',
        ]);
    }

    public function update(Request $request, Observation $observation)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($observation->nursery_id !== $nursery->id) {
            abort(403);
        }

        $validated = $request->validate([
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'observation_children' => ['required', 'array', 'min:1'],
            'observation_children.*' => ['integer', 'exists:children,id'],
            'observation_date' => ['nullable', 'date'],
            'observation_time' => ['nullable', 'date_format:H:i'],
            'observation_description' => ['nullable', 'string', 'max:255'],
            'observation_add_to_portfolio' => ['nullable', 'boolean'],
            'observation_topics' => ['nullable', 'array'],
            'observation_topics.*' => ['string', 'max:100'],
            'observation_notes' => ['nullable', 'string', 'max:5000'],
            'observation_staff_only' => ['nullable', 'boolean'],
            'observation_private_notes' => ['nullable', 'string', 'max:5000'],
            'observation_images' => ['nullable', 'array'],
            'observation_images.*' => ['image_or_heic', 'max:10240'],
            'remove_observation_images' => ['nullable', 'array'],
            'remove_observation_images.*' => ['string'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['observation_children'])
            ->pluck('id')
            ->toArray();
        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $recordedAt = null;
        if (!empty($validated['observation_date']) || !empty($validated['observation_time'])) {
            $datePart = $validated['observation_date'] ?? now()->toDateString();
            $timePart = $validated['observation_time'] ?? now()->format('H:i');
            $recordedAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $topics = array_values(array_filter($validated['observation_topics'] ?? [], fn ($value) => trim((string) $value) !== ''));

        $imagePaths = $observation->image_paths ?? [];
        $removeImages = $request->input('remove_observation_images', []);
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
        foreach ($request->file('observation_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'observation-images');
        }

        $observation->update([
            'room_id' => $roomId,
            'recorded_at' => $recordedAt,
            'description' => $validated['observation_description'] ?? null,
            'add_to_portfolio' => $request->boolean('observation_add_to_portfolio'),
            'topics' => $topics,
            'notes' => $validated['observation_notes'] ?? null,
            'staff_only' => $request->boolean('observation_staff_only'),
            'private_notes' => $validated['observation_private_notes'] ?? null,
            'image_paths' => $imagePaths,
        ]);

        $observation->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            $topicsSummary = implode(', ', array_values(array_filter((array) ($observation->topics ?? []))));
            $summary = collect([
                !empty($observation->description) ? ('Title: ' . $observation->description) : null,
                $topicsSummary !== '' ? ('Body: Topics: ' . $topicsSummary) : null,
                !empty($observation->notes) ? ('Note: ' . $observation->notes) : null,
            ])->filter()->implode(' | ');

            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'updated',
                'observation',
                $observation->id,
                $childIds,
                $observation->recorded_at ?? $observation->updated_at,
                [
                    'summary' => $summary,
                    'title' => $observation->description,
                    'note' => $observation->notes,
                ]
            );
        }

        return response()->json([
            'id' => $observation->id,
            'message' => 'Observation updated.',
        ]);
    }

    public function destroy(Observation $observation)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($observation->nursery_id !== $nursery->id) {
            abort(403);
        }

        foreach ($observation->image_paths ?? [] as $path) {
            if ($path) {
                $this->deleteUpload($path);
            }
        }

        $observation->delete();

        return response()->json(['message' => 'Observation deleted.']);
    }

    public function show(Observation $observation)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($observation->nursery_id !== $nursery->id) {
            abort(403);
        }

        $observation->load(['children', 'user', 'room']);

        return view('observations.show', compact('observation'));
    }

    private function storeUpload($file, string $folder): string
    {
        $destination = public_path('uploads/' . $folder);
        if (!is_dir($destination)) {
            mkdir($destination, 0755, true);
        }
        $filename = uniqid('observation_', true) . '.' . $file->getClientOriginalExtension();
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
