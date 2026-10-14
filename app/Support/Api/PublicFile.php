<?php

namespace App\Support\Api;

class PublicFile
{
    /**
     * Uploads live under public/uploads and the app is served from the project root,
     * so public URLs carry the "public/" segment (same convention as Api\MobileController).
     */
    public static function url(?string $path): ?string
    {
        if (!$path) {
            return null;
        }

        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }

        return asset('public/' . ltrim($path, '/'));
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
