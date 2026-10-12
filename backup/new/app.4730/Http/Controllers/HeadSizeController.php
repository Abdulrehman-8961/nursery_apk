<?php

namespace App\Http\Controllers;

use App\Models\HeadSize;
use App\Services\StaffActionLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;

class HeadSizeController extends Controller
{
    public function store(Request $request)
    {
        $user = $request->user();
        $nursery = $user->nursery;

        $validated = $request->validate([
            'head_size_children' => ['required', 'array', 'min:1'],
            'head_size_children.*' => ['integer', 'exists:children,id'],
            'head_size_date' => ['nullable', 'date'],
            'head_size_time' => ['nullable', 'date_format:H:i'],
            'head_size_value' => ['nullable', 'string', 'max:50'],
            'head_size_unit' => ['nullable', 'string', 'max:20'],
            'head_size_note' => ['nullable', 'string', 'max:5000'],
            'head_size_note_extra' => ['nullable', 'string', 'max:5000'],
            'head_size_images' => ['nullable', 'array'],
            'head_size_images.*' => ['image_or_heic', 'max:10240'],
            'room_id' => ['nullable', 'integer'],
        ]);

        $recordedAt = null;
        if (!empty($validated['head_size_date']) || !empty($validated['head_size_time'])) {
            $datePart = $validated['head_size_date'] ?? now()->toDateString();
            $timePart = $validated['head_size_time'] ?? now()->format('H:i');
            $recordedAt = "{$datePart} {$timePart}:00";
        }

        $imagePaths = [];
        foreach ($request->file('head_size_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'head-size-images');
        }

        $headSize = HeadSize::create([
            'nursery_id' => $nursery->id,
            'room_id' => $validated['room_id'] ?? null,
            'user_id' => Auth::id(),
            'recorded_at' => $recordedAt,
            'value' => $validated['head_size_value'] ?? null,
            'unit' => $validated['head_size_unit'] ?? null,
            'note' => $validated['head_size_note'] ?? null,
            'extra_note' => $validated['head_size_note_extra'] ?? null,
            'image_paths' => $imagePaths,
        ]);

        $headSize->children()->sync($validated['head_size_children']);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $headSize->room_id,
                'created',
                'head_size',
                $headSize->id,
                $validated['head_size_children'],
                $headSize->recorded_at ?? $headSize->created_at,
                [
                    'quantity' => $headSize->value,
                    'unit' => $headSize->unit,
                    'note' => $headSize->note,
                    'extra_note' => $headSize->extra_note,
                ]
            );
        }

        return response()->json([
            'success' => true,
            'id' => $headSize->id,
        ]);
    }

    public function update(Request $request, HeadSize $headSize)
    {
        $user = $request->user();
        $nursery = $user->nursery;
        if ($headSize->nursery_id !== $nursery->id) {
            abort(403);
        }

        $validated = $request->validate([
            'head_size_children' => ['required', 'array', 'min:1'],
            'head_size_children.*' => ['integer', 'exists:children,id'],
            'head_size_date' => ['nullable', 'date'],
            'head_size_time' => ['nullable', 'date_format:H:i'],
            'head_size_value' => ['nullable', 'string', 'max:50'],
            'head_size_unit' => ['nullable', 'string', 'max:20'],
            'head_size_note' => ['nullable', 'string', 'max:5000'],
            'head_size_note_extra' => ['nullable', 'string', 'max:5000'],
            'head_size_images' => ['nullable', 'array'],
            'head_size_images.*' => ['image_or_heic', 'max:10240'],
            'remove_head_size_images' => ['nullable', 'array'],
            'remove_head_size_images.*' => ['string'],
            'room_id' => ['nullable', 'integer'],
        ]);

        $recordedAt = $headSize->recorded_at;
        if (!empty($validated['head_size_date']) || !empty($validated['head_size_time'])) {
            $datePart = $validated['head_size_date'] ?? optional($headSize->recorded_at)->toDateString() ?? now()->toDateString();
            $timePart = $validated['head_size_time'] ?? optional($headSize->recorded_at)->format('H:i') ?? now()->format('H:i');
            $recordedAt = "{$datePart} {$timePart}:00";
        }

        $imagePaths = $headSize->image_paths ?? [];
        $removeImages = $request->input('remove_head_size_images', []);
        if (!empty($removeImages)) {
            $imagePaths = array_values(array_diff($imagePaths, $removeImages));
            foreach ($removeImages as $path) {
                $this->deleteUpload($path);
            }
        }

        foreach ($request->file('head_size_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'head-size-images');
        }

        $headSize->update([
            'room_id' => $validated['room_id'] ?? $headSize->room_id,
            'recorded_at' => $recordedAt,
            'value' => $validated['head_size_value'] ?? null,
            'unit' => $validated['head_size_unit'] ?? null,
            'note' => $validated['head_size_note'] ?? null,
            'extra_note' => $validated['head_size_note_extra'] ?? null,
            'image_paths' => $imagePaths,
        ]);

        $headSize->children()->sync($validated['head_size_children']);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $headSize->room_id,
                'updated',
                'head_size',
                $headSize->id,
                $validated['head_size_children'],
                $headSize->recorded_at ?? $headSize->updated_at,
                [
                    'quantity' => $headSize->value,
                    'unit' => $headSize->unit,
                    'note' => $headSize->note,
                    'extra_note' => $headSize->extra_note,
                ]
            );
        }

        return response()->json([
            'success' => true,
            'id' => $headSize->id,
        ]);
    }

    public function destroy(Request $request, HeadSize $headSize)
    {
        $user = $request->user();
        $nursery = $user->nursery;
        if ($headSize->nursery_id !== $nursery->id) {
            abort(403);
        }

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            $childIds = $headSize->children()->pluck('children.id')->toArray();
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $headSize->room_id,
                'deleted',
                'head_size',
                $headSize->id,
                $childIds,
                $headSize->recorded_at ?? $headSize->created_at,
                [
                    'quantity' => $headSize->value,
                    'unit' => $headSize->unit,
                    'note' => $headSize->note,
                    'extra_note' => $headSize->extra_note,
                ]
            );
        }

        foreach ($headSize->image_paths ?? [] as $path) {
            $this->deleteUpload($path);
        }

        $headSize->delete();

        return response()->json(['success' => true]);
    }

    public function show(Request $request, HeadSize $headSize)
    {
        $nursery = $request->user()->nursery;
        if ($headSize->nursery_id !== $nursery->id) {
            abort(403);
        }

        $headSize->load(['children', 'user', 'room']);

        return view('head_sizes.show', compact('headSize'));
    }

    private function storeUpload($file, string $folder): string
    {
        $filename = uniqid('head_', true) . '.' . $file->getClientOriginalExtension();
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
