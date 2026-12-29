<?php

namespace App\Http\Controllers;

use App\Support\Uploads;
use App\Support\HandlesUploads;
use App\Models\StaffDocument;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StaffDocumentController extends Controller
{
    use HandlesUploads;

    public function __construct()
    {
        $this->middleware(['auth', 'verified', 'nursery.subscription']);
    }

    public function index(User $staff)
    {
        $nursery = $this->authorizeStaff($staff);
        $canManageStaff = Auth::user()->role === 'nursery';
        // Staff open their own file ("My Profile") and may add their own certificates.
        $canUpload = $canManageStaff || (int) Auth::id() === (int) $staff->id;
        $categories = $canManageStaff
            ? StaffDocument::CATEGORIES
            : collect(StaffDocument::CATEGORIES)->except(['reference_1', 'reference_2'])->all();
        $documents = $staff->staffDocuments()->whereIn('category', array_keys($categories))->latest('document_date')->latest()->get()->groupBy('category');

        return view('staff.documents', [
            'nursery' => $nursery,
            'staff' => $staff,
            'documents' => $documents,
            'categories' => $categories,
            'canManageStaff' => $canManageStaff,
            'canUpload' => $canUpload,
            'selfService' => !$canManageStaff,
            'staffContract' => $staff->staffContract,
            'structuredReferences' => $canManageStaff ? $staff->staffReferences()->get()->keyBy('reference_number') : collect(),
        ]);
    }

    public function store(Request $request, User $staff)
    {
        // The owner, or the staff member adding to their own file (not the confidential references).
        $nursery = $this->authorizeStaff($staff);
        $isOwner = Auth::user()->role === 'nursery';
        $categories = $isOwner
            ? array_keys(StaffDocument::CATEGORIES)
            : array_keys(collect(StaffDocument::CATEGORIES)->except(['reference_1', 'reference_2'])->all());
        $validated = $request->validate([
            'category' => ['required', Rule::in($categories)],
            'title' => ['required', 'string', 'max:255'],
            'document_date' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date'],
            'document' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png,doc,docx', 'max:10240'],
        ]);

        $upload = $request->file('document');
        $originalName = $upload->getClientOriginalName();
        $mimeType = $upload->getMimeType() ?: $upload->getClientMimeType();
        $path = Uploads::store($upload, 'staff-documents/' . $nursery->id . '/' . $staff->id);

        $staff->staffDocuments()->create([
            'nursery_id' => $nursery->id,
            'category' => $validated['category'],
            'title' => $validated['title'],
            'document_date' => $validated['document_date'] ?? null,
            'expires_at' => $validated['expires_at'] ?? null,
            'file_path' => $path,
            'original_name' => $originalName,
            'mime_type' => $mimeType,
        ]);

        return back()->with('status', 'Staff document uploaded.');
    }

    public function open(StaffDocument $document)
    {
        $this->authorizeDocument($document);
        $path = Uploads::path($document->file_path);
        abort_unless($path, 404);

        return response()->file($path, ['Content-Type' => File::mimeType($path) ?: 'application/octet-stream', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function download(StaffDocument $document)
    {
        $this->authorizeDocument($document);
        $path = Uploads::path($document->file_path);
        abort_unless($path, 404);

        return response()->download($path, $document->original_name);
    }

    public function destroy(StaffDocument $document)
    {
        $this->authorizeDocument($document, true);
        $path = $document->file_path;
        $document->delete();
        $this->deleteUpload($path);

        return back()->with('status', 'Staff document removed.');
    }

    private function authorizeStaff(User $staff, bool $manage = false)
    {
        $user = Auth::user();
        $nursery = $user?->nursery ?? $user?->ownedNursery;
        abort_unless($nursery && $staff->role === 'staff' && (int) $staff->nursery_id === (int) $nursery->id, 403);
        if ($manage) {
            abort_unless($user->role === 'nursery', 403);
        } elseif ($user->role === 'staff') {
            abort_unless((int) $user->id === (int) $staff->id, 403);
        }

        return $nursery;
    }

    private function authorizeDocument(StaffDocument $document, bool $manage = false): void
    {
        $document->loadMissing('staff');
        $nursery = $this->authorizeStaff($document->staff, $manage);
        abort_unless((int) $document->nursery_id === (int) $nursery->id, 403);
    }
}
