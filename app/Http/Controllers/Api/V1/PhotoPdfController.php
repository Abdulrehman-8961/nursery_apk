<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\PhotoPdfController as WebPhotoPdfController;
use App\Models\PhotoPdfDraft;
use App\Models\PhotoPdfHistory;
use App\Support\Api\ApiResponse;
use App\Support\Api\PublicFile;
use Illuminate\Http\Request;

/**
 * The website's Photo PDFs: add named photos as drafts (your own), generate one PDF from
 * them, and keep the nursery's history of generated PDFs. Writes run through the web
 * PhotoPdfController so its name rules and PDF layout stay the website's.
 */
class PhotoPdfController extends ApiController
{
    public function index(Request $request)
    {
        $nurseryId = $this->nursery()->id;

        $drafts = PhotoPdfDraft::where('nursery_id', $nurseryId)
            ->where('user_id', $request->user()->id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $history = PhotoPdfHistory::where('nursery_id', $nurseryId)
            ->with('user:id,name')
            ->latest()
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        return ApiResponse::success([
            'drafts' => $drafts->map(fn (PhotoPdfDraft $draft) => [
                'id' => $draft->id,
                'name' => $draft->name,
                'image_url' => PublicFile::url($draft->image_path),
            ])->values(),
            'history' => $history->map(fn (PhotoPdfHistory $item) => [
                'id' => $item->id,
                'file_name' => $item->file_name,
                'photo_count' => $item->item_count,
                'created_by' => $item->user?->name,
                'created_at' => optional($item->created_at)->toIso8601String(),
            ])->values(),
        ]);
    }

    /** Body (multipart): photo_name, photo_image. */
    public function storeDraft(Request $request)
    {
        $this->forwarder()->call(WebPhotoPdfController::class, 'storeDraft', $request->only('photo_name'), $request->allFiles());

        return $this->index($request)->setStatusCode(201);
    }

    public function destroyDraft(Request $request, PhotoPdfDraft $draft)
    {
        abort_unless((int) $draft->nursery_id === $this->nursery()->id && (int) $draft->user_id === (int) $request->user()->id, 404);
        $this->forwarder()->call(WebPhotoPdfController::class, 'destroyDraft', [], [], [$draft], [], 'DELETE');

        return $this->index($request);
    }

    /** Turns all your drafts into one PDF (drafts are cleared, as on the website). */
    public function generate(Request $request)
    {
        $nurseryId = $this->nursery()->id;
        $lastId = (int) PhotoPdfHistory::where('nursery_id', $nurseryId)->max('id');
        $this->forwarder()->call(WebPhotoPdfController::class, 'generate');

        $created = PhotoPdfHistory::where('nursery_id', $nurseryId)->where('id', '>', $lastId)->latest('id')->first();

        return ApiResponse::created(['history_id' => $created?->id] + $this->index($request)->getData(true)['data'], 'PDF created and saved to history.');
    }

    public function download(PhotoPdfHistory $history)
    {
        abort_unless((int) $history->nursery_id === $this->nursery()->id, 404);
        $result = $this->forwarder()->call(WebPhotoPdfController::class, 'download', [], [], [$history], [], 'GET');

        return $result->response ?? ApiResponse::error('The saved PDF file could not be found.', 404);
    }

    public function destroyHistory(Request $request, PhotoPdfHistory $history)
    {
        abort_unless((int) $history->nursery_id === $this->nursery()->id, 404);
        $this->forwarder()->call(WebPhotoPdfController::class, 'destroyHistory', [], [], [$history], [], 'DELETE');

        return $this->index($request);
    }
}
