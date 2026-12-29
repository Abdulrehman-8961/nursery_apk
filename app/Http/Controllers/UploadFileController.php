<?php

namespace App\Http\Controllers;

use App\Support\Uploads;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

/** Serves an uploaded file through a signed link (see App\Support\Uploads::url()). */
class UploadFileController extends Controller
{
    private const INLINE_TYPES = '#^(image/(jpeg|png|gif|webp|bmp|heic|heif)|application/pdf|video/(mp4|quicktime|webm)|audio/(mpeg|mp4|x-m4a|wav|x-wav))$#';

    public function show(Request $request)
    {
        $path = $request->query('path');
        abort_unless(is_string($path) && $path !== '', 404);

        $full = Uploads::path('uploads/' . $path);
        abort_unless($full, 404);

        $mime = File::mimeType($full) ?: 'application/octet-stream';
        $headers = [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=21600',
        ];

        if (preg_match(self::INLINE_TYPES, $mime)) {
            if ($mime !== 'application/pdf') {
                // Nothing in an image or video may run script on this site.
                $headers['Content-Security-Policy'] = "default-src 'none'; img-src 'self'; media-src 'self'; style-src 'unsafe-inline'; sandbox";
            }

            return response()->file($full, $headers + ['Content-Type' => $mime]);
        }

        // Anything else is downloaded, never shown as a page.
        return response()->download($full, basename($full), $headers + ['Content-Type' => 'application/octet-stream']);
    }
}
