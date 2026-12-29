<?php

namespace App\Support\Api;

class PublicFile
{
    /** A signed, expiring link to an upload (see App\Support\Uploads::url()). */
    public static function url(?string $path): ?string
    {
        if (!$path) {
            return null;
        }

        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }

        return \App\Support\Uploads::url($path);
    }

    /**
     * @return array<int, array{path: string, url: string|null}>
     */
    public static function list(?array $paths): array
    {
        return collect($paths ?? [])
            ->filter(fn ($path) => is_string($path) && $path !== '')
            ->map(fn (string $path) => ['path' => $path, 'url' => self::url($path)])
            ->values()
            ->all();
    }
}
