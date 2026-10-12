<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\Photo;
use App\Models\Room;
use App\Services\StaffActionLogService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PhotoController extends Controller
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
            'photo_children' => ['required', 'array', 'min:1'],
            'photo_children.*' => ['integer', 'exists:children,id'],
            'photo_date' => ['nullable', 'date'],
            'photo_time' => ['nullable', 'date_format:H:i'],
            'photo_title' => ['nullable', 'string', 'max:255'],
            'photo_portfolio' => ['nullable'],
            'photo_images' => ['nullable', 'array'],
            'photo_images.*' => ['image_or_heic', 'max:10240'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['photo_children'])
            ->pluck('id')
            ->toArray();

        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $takenAt = null;
        if (!empty($validated['photo_date']) || !empty($validated['photo_time'])) {
            $datePart = $validated['photo_date'] ?? now()->toDateString();
            $timePart = $validated['photo_time'] ?? now()->format('H:i');
            $takenAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $imagePaths = [];
        foreach ($request->file('photo_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'photo-images');
        }

        $photo = Photo::create([
            'nursery_id' => $nursery->id,
            'room_id' => $roomId,
            'user_id' => $user->id,
            'taken_at' => $takenAt,
            'title' => $validated['photo_title'] ?? null,
            'add_to_portfolio' => $request->boolean('photo_portfolio'),
            'image_paths' => $imagePaths,
        ]);

        $photo->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'created',
                'photo',
                $photo->id,
                $childIds,
                $photo->taken_at ?? $photo->created_at,
                ['title' => $photo->title]
            );
        }

        return response()->json([
            'id' => $photo->id,
            'message' => 'Photo saved.',
        ]);
    }

    public function update(Request $request, Photo $photo)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($photo->nursery_id !== $nursery->id) {
            abort(403);
        }

        $validated = $request->validate([
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'photo_children' => ['required', 'array', 'min:1'],
            'photo_children.*' => ['integer', 'exists:children,id'],
            'photo_date' => ['nullable', 'date'],
            'photo_time' => ['nullable', 'date_format:H:i'],
            'photo_title' => ['nullable', 'string', 'max:255'],
            'photo_portfolio' => ['nullable'],
            'photo_images' => ['nullable', 'array'],
            'photo_images.*' => ['image_or_heic', 'max:10240'],
            'remove_photo_images' => ['nullable', 'array'],
            'remove_photo_images.*' => ['string'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['photo_children'])
            ->pluck('id')
            ->toArray();

        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $takenAt = null;
        if (!empty($validated['photo_date']) || !empty($validated['photo_time'])) {
            $datePart = $validated['photo_date'] ?? now()->toDateString();
            $timePart = $validated['photo_time'] ?? now()->format('H:i');
            $takenAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $imagePaths = $photo->image_paths ?? [];
        $removeImages = $request->input('remove_photo_images', []);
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
        foreach ($request->file('photo_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'photo-images');
        }

        $photo->update([
            'room_id' => $roomId,
            'taken_at' => $takenAt,
            'title' => $validated['photo_title'] ?? null,
            'add_to_portfolio' => $request->boolean('photo_portfolio'),
            'image_paths' => $imagePaths,
        ]);

        $photo->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'updated',
                'photo',
                $photo->id,
                $childIds,
                $photo->taken_at ?? $photo->updated_at,
                ['title' => $photo->title]
            );
        }

        return response()->json([
            'id' => $photo->id,
            'message' => 'Photo updated.',
        ]);
    }

    public function destroy(Photo $photo)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($photo->nursery_id !== $nursery->id) {
            abort(403);
        }

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            $childIds = $photo->children()->pluck('children.id')->toArray();
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $photo->room_id,
                'deleted',
                'photo',
                $photo->id,
                $childIds,
                $photo->taken_at ?? $photo->created_at,
                ['title' => $photo->title]
            );
        }

        foreach ($photo->image_paths ?? [] as $path) {
            $this->deleteUpload($path);
        }

        $photo->delete();

        return response()->json(['message' => 'Photo deleted.']);
    }

    public function show(Photo $photo)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($photo->nursery_id !== $nursery->id) {
            abort(403);
        }

        $photo->load(['children', 'user', 'room']);

        return view('photos.show', compact('photo'));
    }

    private function storeUpload($file, string $folder): string
    {
        $destination = public_path('uploads/' . $folder);
        if (!is_dir($destination)) {
            mkdir($destination, 0755, true);
        }
        $filename = uniqid('photo_', true) . '.' . $file->getClientOriginalExtension();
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
