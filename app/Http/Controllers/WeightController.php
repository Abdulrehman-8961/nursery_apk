<?php

namespace App\Http\Controllers;

use App\Models\Weight;
use App\Services\StaffActionLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;

class WeightController extends Controller
{
    public function store(Request $request)
    {
        $user = $request->user();
        $nursery = $user->nursery;

        $validated = $request->validate([
            'weight_children' => ['required', 'array', 'min:1'],
            'weight_children.*' => ['integer', 'exists:children,id'],
            'weight_date' => ['nullable', 'date'],
            'weight_time' => ['nullable', 'date_format:H:i'],
            'weight_value' => ['nullable', 'string', 'max:50'],
            'weight_unit' => ['nullable', 'string', 'max:20'],
            'weight_note' => ['nullable', 'string', 'max:5000'],
            'weight_note_extra' => ['nullable', 'string', 'max:5000'],
            'weight_images' => ['nullable', 'array'],
            'weight_images.*' => ['image_or_heic', 'max:10240'],
            'room_id' => ['nullable', 'integer'],
        ]);

        $recordedAt = null;
        if (!empty($validated['weight_date']) || !empty($validated['weight_time'])) {
            $datePart = $validated['weight_date'] ?? now()->toDateString();
            $timePart = $validated['weight_time'] ?? now()->format('H:i');
            $recordedAt = "{$datePart} {$timePart}:00";
        }

        $imagePaths = [];
        foreach ($request->file('weight_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'weight-images');
        }

        $weight = Weight::create([
            'nursery_id' => $nursery->id,
            'room_id' => $validated['room_id'] ?? null,
            'user_id' => Auth::id(),
            'recorded_at' => $recordedAt,
            'value' => $validated['weight_value'] ?? null,
            'unit' => $validated['weight_unit'] ?? null,
            'note' => $validated['weight_note'] ?? null,
            'extra_note' => $validated['weight_note_extra'] ?? null,
            'image_paths' => $imagePaths,
        ]);

        $weight->children()->sync($validated['weight_children']);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $weight->room_id,
                'created',
                'weight',
                $weight->id,
                $validated['weight_children'],
                $weight->recorded_at ?? $weight->created_at,
                [
                    'quantity' => $weight->value,
                    'unit' => $weight->unit,
                    'note' => $weight->note,
                    'extra_note' => $weight->extra_note,
                ]
            );
        }

        return response()->json([
            'success' => true,
            'id' => $weight->id,
        ]);
    }

    public function update(Request $request, Weight $weight)
    {
        $user = $request->user();
        $nursery = $user->nursery;
        if ($weight->nursery_id !== $nursery->id) {
            abort(403);
        }

        $validated = $request->validate([
            'weight_children' => ['required', 'array', 'min:1'],
            'weight_children.*' => ['integer', 'exists:children,id'],
            'weight_date' => ['nullable', 'date'],
            'weight_time' => ['nullable', 'date_format:H:i'],
            'weight_value' => ['nullable', 'string', 'max:50'],
            'weight_unit' => ['nullable', 'string', 'max:20'],
            'weight_note' => ['nullable', 'string', 'max:5000'],
            'weight_note_extra' => ['nullable', 'string', 'max:5000'],
            'weight_images' => ['nullable', 'array'],
            'weight_images.*' => ['image_or_heic', 'max:10240'],
            'remove_weight_images' => ['nullable', 'array'],
            'remove_weight_images.*' => ['string'],
            'room_id' => ['nullable', 'integer'],
        ]);

        $recordedAt = $weight->recorded_at;
        if (!empty($validated['weight_date']) || !empty($validated['weight_time'])) {
            $datePart = $validated['weight_date'] ?? optional($weight->recorded_at)->toDateString() ?? now()->toDateString();
            $timePart = $validated['weight_time'] ?? optional($weight->recorded_at)->format('H:i') ?? now()->format('H:i');
            $recordedAt = "{$datePart} {$timePart}:00";
        }

        $imagePaths = $weight->image_paths ?? [];
        $removeImages = $request->input('remove_weight_images', []);
        if (!empty($removeImages)) {
            $imagePaths = array_values(array_diff($imagePaths, $removeImages));
            foreach ($removeImages as $path) {
                $this->deleteUpload($path);
            }
        }

        foreach ($request->file('weight_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'weight-images');
        }

        $weight->update([
            'room_id' => $validated['room_id'] ?? $weight->room_id,
            'recorded_at' => $recordedAt,
            'value' => $validated['weight_value'] ?? null,
            'unit' => $validated['weight_unit'] ?? null,
            'note' => $validated['weight_note'] ?? null,
            'extra_note' => $validated['weight_note_extra'] ?? null,
            'image_paths' => $imagePaths,
        ]);

        $weight->children()->sync($validated['weight_children']);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $weight->room_id,
                'updated',
                'weight',
                $weight->id,
                $validated['weight_children'],
                $weight->recorded_at ?? $weight->updated_at,
                [
                    'quantity' => $weight->value,
                    'unit' => $weight->unit,
                    'note' => $weight->note,
                    'extra_note' => $weight->extra_note,
                ]
            );
        }

        return response()->json([
            'success' => true,
            'id' => $weight->id,
        ]);
    }

    public function destroy(Request $request, Weight $weight)
    {
        $user = $request->user();
        $nursery = $user->nursery;
        if ($weight->nursery_id !== $nursery->id) {
            abort(403);
        }

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            $childIds = $weight->children()->pluck('children.id')->toArray();
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $weight->room_id,
                'deleted',
                'weight',
                $weight->id,
                $childIds,
                $weight->recorded_at ?? $weight->created_at,
                [
                    'quantity' => $weight->value,
                    'unit' => $weight->unit,
                    'note' => $weight->note,
                    'extra_note' => $weight->extra_note,
                ]
            );
        }

        foreach ($weight->image_paths ?? [] as $path) {
            $this->deleteUpload($path);
        }

        $weight->delete();

        return response()->json(['success' => true]);
    }

    public function show(Request $request, Weight $weight)
    {
        $nursery = $request->user()->nursery;
        if ($weight->nursery_id !== $nursery->id) {
            abort(403);
        }

        $weight->load(['children', 'user', 'room']);

        return view('weights.show', compact('weight'));
    }

    private function storeUpload($file, string $folder): string
    {
        $filename = uniqid('weight_', true) . '.' . $file->getClientOriginalExtension();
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
