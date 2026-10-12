<?php

namespace App\Http\Controllers;

use App\Models\DoctorVisit;
use App\Services\StaffActionLogService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;

class DoctorVisitController extends Controller
{
    public function store(Request $request)
    {
        $user = $request->user();
        $nursery = $user->nursery;

        $validated = $request->validate([
            'doctor_visit_children' => ['required', 'array', 'min:1'],
            'doctor_visit_children.*' => ['integer', 'exists:children,id'],
            'doctor_visit_date' => ['nullable', 'date'],
            'doctor_visit_time' => ['nullable', 'date_format:H:i'],
            'doctor_visit_doctor' => ['nullable', 'string', 'max:255'],
            'doctor_visit_reaction' => ['nullable', 'string', 'max:20'],
            'doctor_visit_notes' => ['nullable', 'string', 'max:5000'],
            'doctor_visit_images' => ['nullable', 'array'],
            'doctor_visit_images.*' => ['image_or_heic', 'max:10240'],
            'room_id' => ['nullable', 'integer'],
        ]);

        $recordedAt = null;
        if (!empty($validated['doctor_visit_date']) || !empty($validated['doctor_visit_time'])) {
            $datePart = $validated['doctor_visit_date'] ?? now()->toDateString();
            $timePart = $validated['doctor_visit_time'] ?? now()->format('H:i');
            $recordedAt = "{$datePart} {$timePart}:00";
        }

        $imagePaths = [];
        foreach ($request->file('doctor_visit_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'doctor-visit-images');
        }

        $doctorVisit = DoctorVisit::create([
            'nursery_id' => $nursery->id,
            'room_id' => $validated['room_id'] ?? null,
            'user_id' => Auth::id(),
            'recorded_at' => $recordedAt,
            'doctor' => $validated['doctor_visit_doctor'] ?? null,
            'reaction' => $validated['doctor_visit_reaction'] ?? null,
            'notes' => $validated['doctor_visit_notes'] ?? null,
            'image_paths' => $imagePaths,
        ]);

        $doctorVisit->children()->sync($validated['doctor_visit_children']);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $doctorVisit->room_id,
                'created',
                'doctor_visit',
                $doctorVisit->id,
                $validated['doctor_visit_children'],
                $doctorVisit->recorded_at ?? $doctorVisit->created_at,
                [
                    'title' => $doctorVisit->doctor,
                    'reaction' => $doctorVisit->reaction,
                    'note' => $doctorVisit->notes,
                ]
            );
        }

        return response()->json([
            'success' => true,
            'id' => $doctorVisit->id,
        ]);
    }

    public function update(Request $request, DoctorVisit $doctorVisit)
    {
        $user = $request->user();
        $nursery = $user->nursery;
        if ($doctorVisit->nursery_id !== $nursery->id) {
            abort(403);
        }

        $validated = $request->validate([
            'doctor_visit_children' => ['required', 'array', 'min:1'],
            'doctor_visit_children.*' => ['integer', 'exists:children,id'],
            'doctor_visit_date' => ['nullable', 'date'],
            'doctor_visit_time' => ['nullable', 'date_format:H:i'],
            'doctor_visit_doctor' => ['nullable', 'string', 'max:255'],
            'doctor_visit_reaction' => ['nullable', 'string', 'max:20'],
            'doctor_visit_notes' => ['nullable', 'string', 'max:5000'],
            'doctor_visit_images' => ['nullable', 'array'],
            'doctor_visit_images.*' => ['image_or_heic', 'max:10240'],
            'remove_doctor_visit_images' => ['nullable', 'array'],
            'remove_doctor_visit_images.*' => ['string'],
            'room_id' => ['nullable', 'integer'],
        ]);

        $recordedAt = $doctorVisit->recorded_at;
        if (!empty($validated['doctor_visit_date']) || !empty($validated['doctor_visit_time'])) {
            $datePart = $validated['doctor_visit_date'] ?? optional($doctorVisit->recorded_at)->toDateString() ?? now()->toDateString();
            $timePart = $validated['doctor_visit_time'] ?? optional($doctorVisit->recorded_at)->format('H:i') ?? now()->format('H:i');
            $recordedAt = "{$datePart} {$timePart}:00";
        }

        $imagePaths = $doctorVisit->image_paths ?? [];
        $removeImages = $request->input('remove_doctor_visit_images', []);
        if (!empty($removeImages)) {
            $imagePaths = array_values(array_diff($imagePaths, $removeImages));
            foreach ($removeImages as $path) {
                $this->deleteUpload($path);
            }
        }

        foreach ($request->file('doctor_visit_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'doctor-visit-images');
        }

        $doctorVisit->update([
            'room_id' => $validated['room_id'] ?? $doctorVisit->room_id,
            'recorded_at' => $recordedAt,
            'doctor' => $validated['doctor_visit_doctor'] ?? null,
            'reaction' => $validated['doctor_visit_reaction'] ?? null,
            'notes' => $validated['doctor_visit_notes'] ?? null,
            'image_paths' => $imagePaths,
        ]);

        $doctorVisit->children()->sync($validated['doctor_visit_children']);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $doctorVisit->room_id,
                'updated',
                'doctor_visit',
                $doctorVisit->id,
                $validated['doctor_visit_children'],
                $doctorVisit->recorded_at ?? $doctorVisit->updated_at,
                [
                    'title' => $doctorVisit->doctor,
                    'reaction' => $doctorVisit->reaction,
                    'note' => $doctorVisit->notes,
                ]
            );
        }

        return response()->json([
            'success' => true,
            'id' => $doctorVisit->id,
        ]);
    }

    public function destroy(Request $request, DoctorVisit $doctorVisit)
    {
        $user = $request->user();
        $nursery = $user->nursery;
        if ($doctorVisit->nursery_id !== $nursery->id) {
            abort(403);
        }

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            $childIds = $doctorVisit->children()->pluck('children.id')->toArray();
            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $doctorVisit->room_id,
                'deleted',
                'doctor_visit',
                $doctorVisit->id,
                $childIds,
                $doctorVisit->recorded_at ?? $doctorVisit->created_at,
                [
                    'title' => $doctorVisit->doctor,
                    'reaction' => $doctorVisit->reaction,
                    'note' => $doctorVisit->notes,
                ]
            );
        }

        foreach ($doctorVisit->image_paths ?? [] as $path) {
            $this->deleteUpload($path);
        }

        $doctorVisit->delete();

        return response()->json(['success' => true]);
    }

    public function show(Request $request, DoctorVisit $doctorVisit)
    {
        $nursery = $request->user()->nursery;
        if ($doctorVisit->nursery_id !== $nursery->id) {
            abort(403);
        }

        $doctorVisit->load(['children', 'user', 'room']);

        return view('doctor_visits.show', compact('doctorVisit'));
    }

    private function storeUpload($file, string $folder): string
    {
        $filename = uniqid('doctor_', true) . '.' . $file->getClientOriginalExtension();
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
