<?php

namespace App\Http\Controllers;

use App\Models\Height;
use App\Services\StaffActionLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;

class HeightController extends Controller
{
    public function store(Request $request)
    {
        $user = $request->user();
        $nursery = $user->nursery;

        $validated = $request->validate([
            'height_children' => ['required', 'array', 'min:1'],
            'height_children.*' => ['integer', 'exists:children,id'],
            'height_date' => ['nullable', 'date'],
            'height_time' => ['nullable', 'date_format:H:i'],
            'height_value' => ['nullable', 'string', 'max:50'],
            'height_unit' => ['nullable', 'string', 'max:20'],
            'height_note' => ['nullable', 'string', 'max:5000'],
            'height_note_extra' => ['nullable', 'string', 'max:5000'],
            'height_images' => ['nullable', 'array'],
            'height_images.*' => ['image_or_heic', 'max:10240'],
            'room_id' => ['nullable', 'integer'],
        ]);

        $recordedAt = null;
        if (!empty($validated['height_date']) || !empty($validated['height_time'])) {
            $datePart = $validated['height_date'] ?? now()->toDateString();
            $timePart = $validated['height_time'] ?? now()->format('H:i');
            $recordedAt = "{$datePart} {$timePart}:00";
        }

        $imagePaths = [];
        foreach ($request->file('height_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'height-images');
        }

        $height = Height::create([
            'nursery_id' => $nursery->id,
            'room_id' => $validated['room_id'] ?? null,
            'user_id' => Auth::id(),
            'recorded_at' => $recordedAt,
            'value' => $validated['height_value'] ?? null,
            'unit' => $validated['height_unit'] ?? null,
            'note' => $validated['height_note'] ?? null,
            'extra_note' => $validated['height_note_extra'] ?? null,
            'image_paths' => $imagePaths,
        ]);

        $height->children()->sync($validated['height_children']);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $height->room_id,
                'created',
                'height',
                $height->id,
                $validated['height_children'],
                $height->recorded_at ?? $height->created_at,
                [
                    'quantity' => $height->value,
                    'unit' => $height->unit,
                    'note' => $height->note,
                    'extra_note' => $height->extra_note,
                ]
            );
        }

        return response()->json([
            'success' => true,
            'id' => $height->id,
        ]);
    }

    public function update(Request $request, Height $height)
    {
        $user = $request->user();
        $nursery = $user->nursery;
        if ($height->nursery_id !== $nursery->id) {
            abort(403);
        }

        $validated = $request->validate([
            'height_children' => ['required', 'array', 'min:1'],
            'height_children.*' => ['integer', 'exists:children,id'],
            'height_date' => ['nullable', 'date'],
            'height_time' => ['nullable', 'date_format:H:i'],
            'height_value' => ['nullable', 'string', 'max:50'],
            'height_unit' => ['nullable', 'string', 'max:20'],
            'height_note' => ['nullable', 'string', 'max:5000'],
            'height_note_extra' => ['nullable', 'string', 'max:5000'],
            'height_images' => ['nullable', 'array'],
            'height_images.*' => ['image_or_heic', 'max:10240'],
            'remove_height_images' => ['nullable', 'array'],
            'remove_height_images.*' => ['string'],
            'room_id' => ['nullable', 'integer'],
        ]);

        $recordedAt = $height->recorded_at;
        if (!empty($validated['height_date']) || !empty($validated['height_time'])) {
            $datePart = $validated['height_date'] ?? optional($height->recorded_at)->toDateString() ?? now()->toDateString();
            $timePart = $validated['height_time'] ?? optional($height->recorded_at)->format('H:i') ?? now()->format('H:i');
            $recordedAt = "{$datePart} {$timePart}:00";
        }

        $imagePaths = $height->image_paths ?? [];
        $removeImages = $request->input('remove_height_images', []);
        if (!empty($removeImages)) {
            $imagePaths = array_values(array_diff($imagePaths, $removeImages));
            foreach ($removeImages as $path) {
                $this->deleteUpload($path);
            }
        }

        foreach ($request->file('height_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'height-images');
        }

        $height->update([
            'room_id' => $validated['room_id'] ?? $height->room_id,
            'recorded_at' => $recordedAt,
            'value' => $validated['height_value'] ?? null,
            'unit' => $validated['height_unit'] ?? null,
            'note' => $validated['height_note'] ?? null,
            'extra_note' => $validated['height_note_extra'] ?? null,
            'image_paths' => $imagePaths,
        ]);

        $height->children()->sync($validated['height_children']);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $height->room_id,
                'updated',
                'height',
                $height->id,
                $validated['height_children'],
                $height->recorded_at ?? $height->updated_at,
                [
                    'quantity' => $height->value,
                    'unit' => $height->unit,
                    'note' => $height->note,
                    'extra_note' => $height->extra_note,
                ]
            );
        }

        return response()->json([
            'success' => true,
            'id' => $height->id,
        ]);
    }

    public function destroy(Request $request, Height $height)
    {
        $user = $request->user();
        $nursery = $user->nursery;
        if ($height->nursery_id !== $nursery->id) {
            abort(403);
        }

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            $childIds = $height->children()->pluck('children.id')->toArray();
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $height->room_id,
                'deleted',
                'height',
                $height->id,
                $childIds,
                $height->recorded_at ?? $height->created_at,
                [
                    'quantity' => $height->value,
                    'unit' => $height->unit,
                    'note' => $height->note,
                    'extra_note' => $height->extra_note,
                ]
            );
        }

        foreach ($height->image_paths ?? [] as $path) {
            $this->deleteUpload($path);
        }

        $height->delete();

        return response()->json(['success' => true]);
    }

    public function show(Request $request, Height $height)
    {
        $nursery = $request->user()->nursery;
        if ($height->nursery_id !== $nursery->id) {
            abort(403);
        }

        $height->load(['children', 'user', 'room']);

        return view('heights.show', compact('height'));
    }

    private function storeUpload($file, string $folder): string
    {
        $filename = uniqid('height_', true) . '.' . $file->getClientOriginalExtension();
        $relativePath = "uploads/{$folder}";
        $destination = public_path($relativePath);
        if (!File::exists($destination)) {
            File::makeDirectory($destination, 0777, true);
        }
        $file->move($destination, $filename);

        return "{$relativePath}/{$filename}";
    }

    private function deleteUpload(string $path): void
    {
        $path = ltrim($path, '/');
        if (str_starts_with($path, 'public/')) {
            $path = substr($path, 7);
        }
        $fullPath = public_path($path);
        if (File::exists($fullPath)) {
            File::delete($fullPath);
        }
    }
}
