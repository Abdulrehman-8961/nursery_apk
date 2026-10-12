<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\Diary;
use App\Models\Room;
use App\Services\StaffActionLogService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DiaryController extends Controller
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
            'diary_children' => ['required', 'array', 'min:1'],
            'diary_children.*' => ['integer', 'exists:children,id'],
            'diary_date' => ['nullable', 'date'],
            'diary_time' => ['nullable', 'date_format:H:i'],
            'diary_title' => ['nullable', 'string', 'max:255'],
            'diary_notes' => ['nullable', 'string', 'max:5000'],
            'diary_portfolio' => ['nullable'],
            'diary_images' => ['nullable', 'array'],
            'diary_images.*' => ['image_or_heic', 'max:10240'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['diary_children'])
            ->pluck('id')
            ->toArray();

        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $entryAt = null;
        if (!empty($validated['diary_date']) || !empty($validated['diary_time'])) {
            $datePart = $validated['diary_date'] ?? now()->toDateString();
            $timePart = $validated['diary_time'] ?? now()->format('H:i');
            $entryAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $imagePaths = [];
        foreach ($request->file('diary_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'diary-images');
        }

        $diary = Diary::create([
            'nursery_id' => $nursery->id,
            'room_id' => $roomId,
            'user_id' => $user->id,
            'entry_at' => $entryAt,
            'title' => $validated['diary_title'] ?? null,
            'notes' => $validated['diary_notes'] ?? null,
            'add_to_portfolio' => $request->boolean('diary_portfolio'),
            'image_paths' => $imagePaths,
        ]);

        $diary->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'created',
                'diary',
                $diary->id,
                $childIds,
                $diary->entry_at ?? $diary->created_at,
                [
                    'title' => $diary->title,
                    'note' => $diary->notes,
                ]
            );
        }

        return response()->json([
            'id' => $diary->id,
            'message' => 'Diary saved.',
        ]);
    }

    public function update(Request $request, Diary $diary)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($diary->nursery_id !== $nursery->id) {
            abort(403);
        }

        $validated = $request->validate([
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'diary_children' => ['required', 'array', 'min:1'],
            'diary_children.*' => ['integer', 'exists:children,id'],
            'diary_date' => ['nullable', 'date'],
            'diary_time' => ['nullable', 'date_format:H:i'],
            'diary_title' => ['nullable', 'string', 'max:255'],
            'diary_notes' => ['nullable', 'string', 'max:5000'],
            'diary_portfolio' => ['nullable'],
            'diary_images' => ['nullable', 'array'],
            'diary_images.*' => ['image_or_heic', 'max:10240'],
            'remove_diary_images' => ['nullable', 'array'],
            'remove_diary_images.*' => ['string'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['diary_children'])
            ->pluck('id')
            ->toArray();

        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $entryAt = null;
        if (!empty($validated['diary_date']) || !empty($validated['diary_time'])) {
            $datePart = $validated['diary_date'] ?? now()->toDateString();
            $timePart = $validated['diary_time'] ?? now()->format('H:i');
            $entryAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $imagePaths = $diary->image_paths ?? [];
        $removeImages = $request->input('remove_diary_images', []);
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
        foreach ($request->file('diary_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'diary-images');
        }

        $diary->update([
            'room_id' => $roomId,
            'entry_at' => $entryAt,
            'title' => $validated['diary_title'] ?? null,
            'notes' => $validated['diary_notes'] ?? null,
            'add_to_portfolio' => $request->boolean('diary_portfolio'),
            'image_paths' => $imagePaths,
        ]);

        $diary->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'updated',
                'diary',
                $diary->id,
                $childIds,
                $diary->entry_at ?? $diary->updated_at,
                [
                    'title' => $diary->title,
                    'note' => $diary->notes,
                ]
            );
        }

        return response()->json([
            'id' => $diary->id,
            'message' => 'Diary updated.',
        ]);
    }

    public function destroy(Diary $diary)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($diary->nursery_id !== $nursery->id) {
            abort(403);
        }

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            $childIds = $diary->children()->pluck('children.id')->toArray();
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $diary->room_id,
                'deleted',
                'diary',
                $diary->id,
                $childIds,
                $diary->entry_at ?? $diary->created_at,
                [
                    'title' => $diary->title,
                    'note' => $diary->notes,
                ]
            );
        }

        foreach ($diary->image_paths ?? [] as $path) {
            $this->deleteUpload($path);
        }

        $diary->delete();

        return response()->json(['message' => 'Diary deleted.']);
    }

    public function show(Diary $diary)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($diary->nursery_id !== $nursery->id) {
            abort(403);
        }

        $diary->load(['children', 'user', 'room']);

        return view('diaries.show', compact('diary'));
    }

    private function storeUpload($file, string $folder): string
    {
        $destination = public_path('uploads/' . $folder);
        if (!is_dir($destination)) {
            mkdir($destination, 0755, true);
        }
        $filename = uniqid('diary_', true) . '.' . $file->getClientOriginalExtension();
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
