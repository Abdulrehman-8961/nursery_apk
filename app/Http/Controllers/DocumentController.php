<?php

namespace App\Http\Controllers;

use App\Models\Child;
use App\Models\Document;
use App\Models\Room;
use App\Services\StaffActionLogService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class DocumentController extends Controller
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
            'document_children' => ['required', 'array', 'min:1'],
            'document_children.*' => ['integer', 'exists:children,id'],
            'document_date' => ['nullable', 'date'],
            'document_time' => ['nullable', 'date_format:H:i'],
            'document_title' => ['nullable', 'string', 'max:255'],
            'document_notes' => ['nullable', 'string', 'max:5000'],
            'document_file' => ['required', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,gif,webp,heic,heif,doc,docx,xls,xlsx'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['document_children'])
            ->pluck('id')
            ->toArray();

        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $recordedAt = null;
        if (!empty($validated['document_date']) || !empty($validated['document_time'])) {
            $datePart = $validated['document_date'] ?? now()->toDateString();
            $timePart = $validated['document_time'] ?? now()->format('H:i');
            $recordedAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $file = $request->file('document_file');
        $stored = $this->storeUpload($file, 'document-files');

        $document = Document::create([
            'nursery_id' => $nursery->id,
            'room_id' => $roomId,
            'user_id' => $user->id,
            'recorded_at' => $recordedAt,
            'title' => $validated['document_title'] ?? null,
            'notes' => $validated['document_notes'] ?? null,
            'file_path' => $stored['path'],
            'original_name' => $stored['original_name'],
            'mime_type' => $stored['mime_type'],
            'file_size' => $stored['file_size'],
        ]);

        $document->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            $summary = collect([
                !empty($document->title) ? ('Title: ' . $document->title) : (!empty($document->original_name) ? ('Title: ' . $document->original_name) : null),
                !empty($document->notes) ? ('Note: ' . $document->notes) : null,
            ])->filter()->implode(' | ');

            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'created',
                'document',
                $document->id,
                $childIds,
                $document->recorded_at ?? $document->created_at,
                [
                    'summary' => $summary,
                    'title' => $document->title ?: $document->original_name,
                    'note' => $document->notes,
                ]
            );
        }

        return response()->json([
            'id' => $document->id,
            'message' => 'Document saved.',
        ]);
    }

    public function update(Request $request, Document $document)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($document->nursery_id !== $nursery->id) {
            abort(403);
        }

        $validated = $request->validate([
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'document_children' => ['required', 'array', 'min:1'],
            'document_children.*' => ['integer', 'exists:children,id'],
            'document_date' => ['nullable', 'date'],
            'document_time' => ['nullable', 'date_format:H:i'],
            'document_title' => ['nullable', 'string', 'max:255'],
            'document_notes' => ['nullable', 'string', 'max:5000'],
            'document_file' => ['nullable', 'file', 'max:10240', 'mimes:pdf,jpg,jpeg,png,gif,webp,heic,heif,doc,docx,xls,xlsx'],
        ]);

        $roomId = $validated['room_id'] ?? null;
        if ($roomId) {
            $room = Room::where('id', $roomId)->where('nursery_id', $nursery->id)->first();
            if (!$room) {
                return response()->json(['message' => 'Invalid room.'], 422);
            }
        }

        $childIds = Child::where('nursery_id', $nursery->id)
            ->whereIn('id', $validated['document_children'])
            ->pluck('id')
            ->toArray();

        if (empty($childIds)) {
            return response()->json(['message' => 'Select at least one child.'], 422);
        }

        $recordedAt = null;
        if (!empty($validated['document_date']) || !empty($validated['document_time'])) {
            $datePart = $validated['document_date'] ?? now()->toDateString();
            $timePart = $validated['document_time'] ?? now()->format('H:i');
            $recordedAt = Carbon::createFromFormat('Y-m-d H:i', "{$datePart} {$timePart}");
        }

        $update = [
            'room_id' => $roomId,
            'recorded_at' => $recordedAt,
            'title' => $validated['document_title'] ?? null,
            'notes' => $validated['document_notes'] ?? null,
        ];

        if ($request->hasFile('document_file')) {
            if ($document->file_path) {
                $this->deleteUpload($document->file_path);
            }
            $stored = $this->storeUpload($request->file('document_file'), 'document-files');
            $update['file_path'] = $stored['path'];
            $update['original_name'] = $stored['original_name'];
            $update['mime_type'] = $stored['mime_type'];
            $update['file_size'] = $stored['file_size'];
        }

        $document->update($update);
        $document->children()->sync($childIds);

        if (in_array(($user->role ?? null), ['staff', 'nursery'], true)) {
            $summary = collect([
                !empty($document->title) ? ('Title: ' . $document->title) : (!empty($document->original_name) ? ('Title: ' . $document->original_name) : null),
                !empty($document->notes) ? ('Note: ' . $document->notes) : null,
            ])->filter()->implode(' | ');

            app(StaffActionLogService::class)->log(
                $nursery->id,
                $user->id,
                $roomId,
                'updated',
                'document',
                $document->id,
                $childIds,
                $document->recorded_at ?? $document->updated_at,
                [
                    'summary' => $summary,
                    'title' => $document->title ?: $document->original_name,
                    'note' => $document->notes,
                ]
            );
        }

        return response()->json([
            'id' => $document->id,
            'message' => 'Document updated.',
        ]);
    }

    public function destroy(Document $document)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($document->nursery_id !== $nursery->id) {
            abort(403);
        }

        if ($document->file_path) {
            $this->deleteUpload($document->file_path);
        }

        $document->delete();

        return response()->json(['message' => 'Document deleted.']);
    }

    public function show(Document $document)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($document->nursery_id !== $nursery->id) {
            abort(403);
        }

        $document->load(['children', 'user', 'room']);

        return view('documents.show', compact('document'));
    }

    public function download(Document $document)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($document->nursery_id !== $nursery->id) {
            abort(403);
        }

        if (!$document->file_path) {
            abort(404);
        }

        $fullPath = public_path($document->file_path);
        if (!is_file($fullPath)) {
            abort(404);
        }

        return response()->download($fullPath, $document->original_name ?: basename($fullPath));
    }

    private function storeUpload($file, string $folder): array
    {
        // Capture metadata before moving the uploaded temp file.
        $originalName = $file->getClientOriginalName();
        $mimeType = $file->getClientMimeType();
        $fileSize = $file->getSize();

        $destination = public_path('uploads/' . $folder);
        if (!is_dir($destination)) {
            mkdir($destination, 0755, true);
        }
        $extension = $file->getClientOriginalExtension() ?: 'bin';
        $filename = uniqid('doc_', true) . '.' . $extension;
        $file->move($destination, $filename);
        $path = 'uploads/' . $folder . '/' . $filename;

        return [
            'path' => $path,
            'original_name' => $originalName,
            'mime_type' => $mimeType,
            'file_size' => $fileSize,
        ];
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
