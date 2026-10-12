<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\IncidentReport;
use App\Models\Room;
use App\Services\StaffActionLogService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class IncidentReportController extends Controller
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
            'incident_children' => ['required', 'array', 'min:1'],
            'incident_children.*' => ['integer', 'exists:children,id'],
            'incident_date' => ['nullable', 'date'],
            'incident_time' => ['nullable', 'date_format:H:i'],
            'incident_duration_hours' => ['nullable', 'integer', 'min:0'],
            'incident_duration_minutes' => ['nullable', 'integer', 'min:0', 'max:59'],
            'incident_title' => ['nullable', 'string', 'max:255'],
            'incident_notes' => ['nullable', 'string', 'max:5000'],
            'incident_staff_only' => ['nullable', 'boolean'],
            'incident_private_notes' => ['nullable', 'string', 'max:5000'],
            'incident_images' => ['nullable', 'array'],
            'incident_images.*' => ['image_or_heic', 'max:10240'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['incident_children'])
            ->pluck('id')
            ->toArray();

        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $recordedAt = null;
        if (!empty($validated['incident_date']) || !empty($validated['incident_time'])) {
            $datePart = $validated['incident_date'] ?? now()->toDateString();
            $timePart = $validated['incident_time'] ?? now()->format('H:i');
            $recordedAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $duration = (int) ($validated['incident_duration_hours'] ?? 0) * 60 + (int) ($validated['incident_duration_minutes'] ?? 0);

        $imagePaths = [];
        foreach ($request->file('incident_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'incident-images');
        }

        $incident = IncidentReport::create([
            'nursery_id' => $nursery->id,
            'room_id' => $roomId,
            'user_id' => $user->id,
            'recorded_at' => $recordedAt,
            'duration_minutes' => $duration,
            'title' => $validated['incident_title'] ?? null,
            'notes' => $validated['incident_notes'] ?? null,
            'staff_only' => $request->boolean('incident_staff_only'),
            'private_notes' => $validated['incident_private_notes'] ?? null,
            'image_paths' => $imagePaths,
        ]);

        $incident->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            $summary = collect([
                !empty($incident->title) ? ('Title: ' . $incident->title) : null,
                !empty($incident->duration_minutes) ? ('Duration: ' . (int) $incident->duration_minutes . 'm') : null,
                !empty($incident->notes) ? ('Note: ' . $incident->notes) : null,
            ])->filter()->implode(' | ');

            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'created',
                'incident_report',
                $incident->id,
                $childIds,
                $incident->recorded_at ?? $incident->created_at,
                [
                    'summary' => $summary,
                    'title' => $incident->title,
                    'note' => $incident->notes,
                ]
            );
        }

        return response()->json([
            'id' => $incident->id,
            'message' => 'Incident report saved.',
        ]);
    }

    public function update(Request $request, IncidentReport $incidentReport)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($incidentReport->nursery_id !== $nursery->id) {
            abort(403);
        }

        $validated = $request->validate([
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'incident_children' => ['required', 'array', 'min:1'],
            'incident_children.*' => ['integer', 'exists:children,id'],
            'incident_date' => ['nullable', 'date'],
            'incident_time' => ['nullable', 'date_format:H:i'],
            'incident_duration_hours' => ['nullable', 'integer', 'min:0'],
            'incident_duration_minutes' => ['nullable', 'integer', 'min:0', 'max:59'],
            'incident_title' => ['nullable', 'string', 'max:255'],
            'incident_notes' => ['nullable', 'string', 'max:5000'],
            'incident_staff_only' => ['nullable', 'boolean'],
            'incident_private_notes' => ['nullable', 'string', 'max:5000'],
            'incident_images' => ['nullable', 'array'],
            'incident_images.*' => ['image_or_heic', 'max:10240'],
            'remove_incident_images' => ['nullable', 'array'],
            'remove_incident_images.*' => ['string'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['incident_children'])
            ->pluck('id')
            ->toArray();

        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $recordedAt = null;
        if (!empty($validated['incident_date']) || !empty($validated['incident_time'])) {
            $datePart = $validated['incident_date'] ?? now()->toDateString();
            $timePart = $validated['incident_time'] ?? now()->format('H:i');
            $recordedAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $duration = (int) ($validated['incident_duration_hours'] ?? 0) * 60 + (int) ($validated['incident_duration_minutes'] ?? 0);

        $imagePaths = $incidentReport->image_paths ?? [];
        $removeImages = $request->input('remove_incident_images', []);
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
        foreach ($request->file('incident_images', []) as $image) {
            $imagePaths[] = $this->storeUpload($image, 'incident-images');
        }

        $incidentReport->update([
            'room_id' => $roomId,
            'recorded_at' => $recordedAt,
            'duration_minutes' => $duration,
            'title' => $validated['incident_title'] ?? null,
            'notes' => $validated['incident_notes'] ?? null,
            'staff_only' => $request->boolean('incident_staff_only'),
            'private_notes' => $validated['incident_private_notes'] ?? null,
            'image_paths' => $imagePaths,
        ]);

        $incidentReport->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            $summary = collect([
                !empty($incidentReport->title) ? ('Title: ' . $incidentReport->title) : null,
                !empty($incidentReport->duration_minutes) ? ('Duration: ' . (int) $incidentReport->duration_minutes . 'm') : null,
                !empty($incidentReport->notes) ? ('Note: ' . $incidentReport->notes) : null,
            ])->filter()->implode(' | ');

            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'updated',
                'incident_report',
                $incidentReport->id,
                $childIds,
                $incidentReport->recorded_at ?? $incidentReport->updated_at,
                [
                    'summary' => $summary,
                    'title' => $incidentReport->title,
                    'note' => $incidentReport->notes,
                ]
            );
        }

        return response()->json([
            'id' => $incidentReport->id,
            'message' => 'Incident report updated.',
        ]);
    }

    public function destroy(IncidentReport $incidentReport)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($incidentReport->nursery_id !== $nursery->id) {
            abort(403);
        }

        foreach ($incidentReport->image_paths ?? [] as $path) {
            if ($path) {
                $this->deleteUpload($path);
            }
        }

        $incidentReport->delete();

        return response()->json(['message' => 'Incident report deleted.']);
    }

    public function show(IncidentReport $incidentReport)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($incidentReport->nursery_id !== $nursery->id) {
            abort(403);
        }

        $incidentReport->load(['children', 'user', 'room', 'closedBy']);

        return view('incident_reports.show', ['incident' => $incidentReport]);
    }

    public function close(IncidentReport $incidentReport)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($incidentReport->nursery_id !== $nursery->id) {
            abort(403);
        }

        if (($incidentReport->status ?? 'open') !== 'closed') {
            $incidentReport->load('children');
            $incidentReport->update([
                'status' => 'closed',
                'closed_at' => now(),
                'closed_by' => $user->id,
            ]);

            if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
                app(StaffActionLogService::class)->log(
                    $nursery->id,
                    $user->id,
                    $incidentReport->room_id,
                    'closed',
                    'incident_report',
                    $incidentReport->id,
                    $incidentReport->children->pluck('id')->all(),
                    $incidentReport->recorded_at ?? $incidentReport->updated_at,
                    ['title' => $incidentReport->title]
                );
            }
        }

        return redirect()
            ->route('incident-reports.show', $incidentReport)
            ->with('success', 'Incident case closed.');
    }

    private function storeUpload($file, string $folder): string
    {
        $destination = public_path('uploads/' . $folder);
        if (!is_dir($destination)) {
            mkdir($destination, 0755, true);
        }
        $filename = uniqid('incident_', true) . '.' . $file->getClientOriginalExtension();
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
