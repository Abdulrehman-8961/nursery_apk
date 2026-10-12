<?php

namespace App\Http\Controllers;

use App\Models\PhotoPdfDraft;
use App\Models\PhotoPdfHistory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class PhotoPdfController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        $drafts = PhotoPdfDraft::query()
            ->where('nursery_id', $nursery->id)
            ->where('user_id', $user->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->paginate(6, ['*'], 'drafts_page')
            ->withQueryString();

        $histories = PhotoPdfHistory::query()
            ->where('nursery_id', $nursery->id)
            ->with('user')
            ->latest()
            ->orderByDesc('id')
            ->paginate(6, ['*'], 'history_page')
            ->withQueryString();

        $generatedHistoryId = (int) session('generated_photo_pdf_history_id');
        $generatedHistory = $generatedHistoryId > 0
            ? PhotoPdfHistory::query()
                ->where('nursery_id', $nursery->id)
                ->where('id', $generatedHistoryId)
                ->first()
            : null;

        return view('photo_pdfs.index', [
            'nursery' => $nursery,
            'drafts' => $drafts,
            'histories' => $histories,
            'generatedHistory' => $generatedHistory,
        ]);
    }

    public function storeDraft(Request $request)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        $validated = $request->validate([
            'photo_name' => [
                'required',
                'string',
                'max:50',
                function ($attribute, $value, $fail) {
                    $normalized = $this->normalizePhotoName((string) $value);
                    if ($normalized === '') {
                        $fail('Enter a photo name.');
                        return;
                    }

                    if (!preg_match('/^[A-Za-z ]+$/', $normalized)) {
                        $fail('The photo name may contain letters and spaces only.');
                        return;
                    }

                    if (mb_strlen(str_replace(' ', '', $normalized)) > 20) {
                        $fail('The photo name may not be greater than 20 letters.');
                    }
                },
            ],
            'photo_image' => ['required', 'image', 'max:10240'],
        ], [
            'photo_image.required' => 'Upload an image.',
            'photo_image.image' => 'Upload a valid image file.',
            'photo_image.max' => 'The image may not be greater than 10 MB.',
        ]);

        $name = $this->normalizePhotoName((string) $validated['photo_name']);
        $path = $this->storeUpload($request->file('photo_image'), 'photo-pdf-drafts');

        $nextSortOrder = ((int) PhotoPdfDraft::query()
            ->where('nursery_id', $nursery->id)
            ->where('user_id', $user->id)
            ->max('sort_order')) + 1;

        PhotoPdfDraft::create([
            'nursery_id' => $nursery->id,
            'user_id' => $user->id,
            'name' => $name,
            'image_path' => $path,
            'sort_order' => $nextSortOrder,
        ]);

        return redirect()
            ->route('photo-pdfs.index')
            ->with('status', 'Photo added.');
    }

    public function destroyDraft(PhotoPdfDraft $photoPdfDraft)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($photoPdfDraft->nursery_id !== $nursery->id || $photoPdfDraft->user_id !== $user->id) {
            abort(403);
        }

        $this->deleteUpload($photoPdfDraft->image_path);
        $photoPdfDraft->delete();

        return redirect()
            ->route('photo-pdfs.index')
            ->with('status', 'Photo removed.');
    }

    public function generate()
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        $drafts = PhotoPdfDraft::query()
            ->where('nursery_id', $nursery->id)
            ->where('user_id', $user->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();


        if ($drafts->isEmpty()) {
            throw ValidationException::withMessages([
                'photo_pdf' => 'Add at least one photo before generating the PDF.',
            ]);
        }

        $pdfItems = $drafts->map(function (PhotoPdfDraft $draft) {
            return [
                'name' => $draft->name,
                ...$this->buildPdfImagePayload($draft->image_path),
            ];
        });

        $generatedAt = now($nursery->timezone ?? config('app.timezone'));
        $fileName = 'WeeklyChildPhoto-' . $generatedAt->format('Ymd-His') . '.pdf';
        $pdfPath = 'uploads/photo-pdf-history/' . $nursery->id . '/' . $fileName;
        $fullPdfPath = public_path($pdfPath);
        $history = null;

        try {
            $directory = dirname($fullPdfPath);
            if (!is_dir($directory)) {
                mkdir($directory, 0755, true);
            }

            $pdf = app('dompdf.wrapper');
            $pdfBinary = $pdf->loadView('pdf.photo_pdfs', [
                'nursery' => $nursery,
                'pages' => $pdfItems->chunk(6),
                'generatedAt' => $generatedAt,
            ])->setPaper('a4', 'portrait')->output();
            unset($pdf);
            if (function_exists('gc_collect_cycles')) {
                gc_collect_cycles();
            }

            file_put_contents($fullPdfPath, $pdfBinary);
            unset($pdfBinary);
            if (class_exists(\Dompdf\Image\Cache::class)) {
                \Dompdf\Image\Cache::clear();
            }
            if (function_exists('gc_collect_cycles')) {
                gc_collect_cycles();
            }

            $history = PhotoPdfHistory::create([
                'nursery_id' => $nursery->id,
                'user_id' => $user->id,
                'file_name' => $fileName,
                'pdf_path' => $pdfPath,
                'item_count' => $drafts->count(),
            ]);

            PhotoPdfDraft::query()
                ->whereIn('id', $drafts->pluck('id')->all())
                ->delete();
        } catch (\Throwable $exception) {
            if (is_file($fullPdfPath)) {
                @unlink($fullPdfPath);
            }

            report($exception);

            throw ValidationException::withMessages([
                'photo_pdf' => 'Could not generate the PDF. Please try again.',
            ]);
        }

        foreach ($drafts as $draft) {
            $this->deleteUpload($draft->image_path);
        }

        return redirect()
            ->route('photo-pdfs.index')
            ->with('status', 'PDF created and saved to history.')
            ->with('generated_photo_pdf_history_id', $history?->id);
    }

    public function download(PhotoPdfHistory $photoPdfHistory)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($photoPdfHistory->nursery_id !== $nursery->id) {
            abort(403);
        }

        $fullPath = public_path($photoPdfHistory->pdf_path);
        if (!is_file($fullPath)) {
            throw ValidationException::withMessages([
                'photo_pdf' => 'The saved PDF file could not be found.',
            ]);
        }

        return response()->download($fullPath, $photoPdfHistory->file_name);
    }

    public function destroyHistory(PhotoPdfHistory $photoPdfHistory)
    {
        $user = Auth::user();
        $nursery = $this->resolveNursery($user);

        if ($photoPdfHistory->nursery_id !== $nursery->id) {
            abort(403);
        }

        $this->deleteUpload($photoPdfHistory->pdf_path);
        $photoPdfHistory->delete();

        return redirect()
            ->route('photo-pdfs.index')
            ->with('status', 'PDF deleted.');
    }

    private function normalizePhotoName(string $value): string
    {
        return trim((string) preg_replace('/\s+/', ' ', $value));
    }

    private function buildPdfImagePayload(string $path): array
    {
        $fullPath = public_path($path);
        if (!is_file($fullPath)) {
            throw ValidationException::withMessages([
                'photo_pdf' => 'One of the uploaded images could not be found. Please upload it again.',
            ]);
        }

        $imageSize = @getimagesize($fullPath);

        return [
            'image_src' => $this->buildEmbeddedPdfImageSource($fullPath, $imageSize ?: null),
            'is_portrait' => is_array($imageSize) ? (($imageSize[1] ?? 0) > ($imageSize[0] ?? 0)) : false,
        ];
    }

    private function buildEmbeddedPdfImageSource(string $fullPath, ?array $imageSize): string
    {
        $binary = @file_get_contents($fullPath);
        if ($binary === false) {
            throw ValidationException::withMessages([
                'photo_pdf' => 'One of the uploaded images could not be read. Please upload it again.',
            ]);
        }

        $fallbackMime = is_array($imageSize) ? (string) ($imageSize['mime'] ?? 'image/jpeg') : 'image/jpeg';

        if (!function_exists('imagecreatefromstring') || !function_exists('imagecreatetruecolor') || !function_exists('imagecopyresampled') || !function_exists('imagejpeg')) {
            return $this->buildRawPdfImageSource($binary, $fallbackMime);
        }

        $sourceImage = @imagecreatefromstring($binary);
        if ($sourceImage === false) {
            return $this->buildRawPdfImageSource($binary, $fallbackMime);
        }

        try {
            $sourceWidth = max(1, imagesx($sourceImage));
            $sourceHeight = max(1, imagesy($sourceImage));
            $scale = min(1, 1100 / $sourceWidth, 820 / $sourceHeight);
            $targetWidth = max(1, (int) round($sourceWidth * $scale));
            $targetHeight = max(1, (int) round($sourceHeight * $scale));

            $targetImage = imagecreatetruecolor($targetWidth, $targetHeight);
            if ($targetImage === false) {
                return $this->buildRawPdfImageSource($binary, $fallbackMime);
            }

            try {
                $background = imagecolorallocate($targetImage, 255, 255, 255);
                imagefilledrectangle($targetImage, 0, 0, $targetWidth, $targetHeight, $background);
                imagecopyresampled(
                    $targetImage,
                    $sourceImage,
                    0,
                    0,
                    0,
                    0,
                    $targetWidth,
                    $targetHeight,
                    $sourceWidth,
                    $sourceHeight
                );

                ob_start();
                $encoded = imagejpeg($targetImage, null, 82);
                $optimizedBinary = ob_get_clean();

                if ($encoded && is_string($optimizedBinary) && $optimizedBinary !== '') {
                    return $this->buildRawPdfImageSource($optimizedBinary, 'image/jpeg');
                }
            } finally {
                imagedestroy($targetImage);
            }
        } finally {
            imagedestroy($sourceImage);
        }

        return $this->buildRawPdfImageSource($binary, $fallbackMime);
    }

    private function buildRawPdfImageSource(string $binary, string $mime): string
    {
        return 'data:' . $mime . ';base64,' . base64_encode($binary);
    }

    private function storeUpload($file, string $folder): string
    {
        $destination = public_path('uploads/' . $folder);
        if (!is_dir($destination)) {
            mkdir($destination, 0755, true);
        }

        $filename = uniqid('photo_pdf_', true) . '.' . $file->getClientOriginalExtension();
        $file->move($destination, $filename);

        return 'uploads/' . $folder . '/' . $filename;
    }

    private function deleteUpload(?string $path): void
    {
        if (!$path) {
            return;
        }

        $fullPath = public_path($path);
        if (!is_file($fullPath)) {
            return;
        }

        clearstatcache(true, $fullPath);
        for ($attempt = 0; $attempt < 5; $attempt++) {
            if (!is_file($fullPath)) {
                return;
            }

            @unlink($fullPath);
            clearstatcache(true, $fullPath);

            if (!is_file($fullPath)) {
                return;
            }

            if (function_exists('gc_collect_cycles')) {
                gc_collect_cycles();
            }

            usleep(100000);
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
