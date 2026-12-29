<?php

namespace App\Support;

/**
 * Safe removal of uploaded files (see App\Support\Uploads for where they live).
 *
 * Paths come from records (and, on edit, from the request), so a delete must never reach
 * outside the uploads folders: "../.env", "index.php" or an absolute path is ignored.
 */
trait HandlesUploads
{
    /** The real path of an existing upload, or null. */
    protected function uploadFullPath(?string $path): ?string
    {
        return Uploads::path($path);
    }

    protected function deleteUpload(?string $path): void
    {
        Uploads::delete($path);
    }

    /**
     * The requested removals that the record really has. Anything else in the request
     * (another record's photo, "../.env") is dropped, so it is neither unlinked nor kept.
     */
    protected function removableUploads(array $current, $requested): array
    {
        // The web edit forms send the image's link, the app sends the stored path; compare both
        // in one form but always return the record's own path.
        $wanted = collect((array) $requested)
            ->filter(fn ($path) => is_string($path) && trim($path) !== '')
            ->map(fn (string $path) => $this->comparableUploadPath($path))
            ->all();

        return array_values(array_filter($current, fn ($path) => is_string($path)
            && in_array($this->comparableUploadPath($path), $wanted, true)));
    }

    private function comparableUploadPath(string $path): string
    {
        $link = trim($path);
        $path = (string) (parse_url($link, PHP_URL_PATH) ?? '');
        $path = ltrim(str_replace('\\', '/', rawurldecode($path)), '/');

        // A signed link: <base>/files?path=<folder>/<file>.
        $filesPath = ltrim((string) parse_url(url('/files'), PHP_URL_PATH), '/');
        if ($filesPath !== '' && $path === $filesPath) {
            parse_str((string) parse_url($link, PHP_URL_QUERY), $query);
            if (is_string($query['path'] ?? null)) {
                return ltrim(str_replace('\\', '/', $query['path']), '/');
            }
        }

        // An older signed link: <base>/files/<folder>/<file>.
        $filesPrefix = ltrim((string) parse_url(url('/files'), PHP_URL_PATH), '/') . '/';
        if ($filesPrefix !== '/' && str_starts_with($path, $filesPrefix)) {
            return substr($path, strlen($filesPrefix));
        }
        // An old public address: <base>/public/uploads/<folder>/<file>.
        if (($at = strpos($path, 'public/uploads/')) !== false) {
            return substr($path, $at + strlen('public/uploads/'));
        }
        if (str_starts_with($path, 'uploads/')) {
            return substr($path, strlen('uploads/'));
        }

        return $path;
    }
}
