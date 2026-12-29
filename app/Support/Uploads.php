<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * Where uploaded files live and how they are reached.
 *
 * Files are saved in storage/app/private/uploads (outside the web root) and the database keeps
 * the same "uploads/<folder>/<file>" path as before. Pages only get signed, expiring links to
 * /files/..., which are created when a page the user is allowed to see is built, so a copied
 * or guessed address does not open a child's photo or document.
 *
 * Files saved before the move still sit in public/uploads; they are read from there until
 * `php artisan uploads:move-private` has moved them.
 */
final class Uploads
{
    /** Extensions a file may keep when its content does not tell us (e.g. HEIC on older servers). */
    private const SAFE_EXTENSIONS = [
        'jpg', 'jpeg', 'png', 'gif', 'webp', 'heic', 'heif', 'bmp',
        'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'ods', 'rtf', 'txt', 'csv',
        'mp4', 'mov', 'm4v', 'webm', 'mp3', 'm4a', 'wav', 'zip',
    ];

    /** Never saved under these extensions, whatever the content looks like. */
    private const BLOCKED_EXTENSIONS = [
        'php', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'phar', 'pht', 'phps',
        'html', 'htm', 'xhtml', 'shtml', 'svg', 'svgz', 'js', 'mjs', 'xml', 'htaccess', 'exe', 'sh', 'bat',
    ];

    /** Links stay the same for a window so browsers can cache them, and live 6 to 12 hours. */
    private const LINK_WINDOW_SECONDS = 21600;

    public static function privateRoot(): string
    {
        return storage_path('app/private');
    }

    /** "uploads/<...>" for a stored path, or null when it is not an upload path. */
    public static function normalize(?string $path): ?string
    {
        if (!is_string($path) || trim($path) === '') {
            return null;
        }

        $path = ltrim(str_replace('\\', '/', trim($path)), '/');
        if (str_starts_with($path, 'public/')) {
            $path = substr($path, 7);
        }
        if (!str_starts_with($path, 'uploads/') || str_contains($path, "\0")) {
            return null;
        }
        foreach (explode('/', $path) as $segment) {
            if ($segment === '..' || $segment === '.') {
                return null;
            }
        }

        return $path;
    }

    /** The full path of an existing upload (private first, then the old public folder), or null. */
    public static function path(?string $path): ?string
    {
        $path = self::normalize($path);
        if ($path === null) {
            return null;
        }

        foreach ([self::privateRoot(), public_path()] as $root) {
            $base = realpath($root . DIRECTORY_SEPARATOR . 'uploads');
            $full = realpath($root . DIRECTORY_SEPARATOR . $path);
            if ($base && $full && is_file($full) && str_starts_with($full, $base . DIRECTORY_SEPARATOR)) {
                return $full;
            }
        }

        return null;
    }

    /** The private full path a new file at "uploads/<...>" is written to; its folder is created. */
    public static function target(string $path): string
    {
        $path = self::normalize($path);
        abort_if($path === null, 500, 'Invalid upload path.');

        $full = self::privateRoot() . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $path);
        if (!is_dir(dirname($full))) {
            mkdir(dirname($full), 0755, true);
        }
        self::denyWebAccess();

        return $full;
    }

    /**
     * While the whole project sits in the web root (live site), the private folder must
     * refuse direct requests too; storage/ is git-ignored, so the rule is written here.
     */
    public static function denyWebAccess(): void
    {
        $file = self::privateRoot() . DIRECTORY_SEPARATOR . '.htaccess';
        if (!is_file($file) && is_dir(self::privateRoot())) {
            @file_put_contents($file, "Options -Indexes\n<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Order allow,deny\n    Deny from all\n</IfModule>\n");
        }
    }

    /** Saves an upload privately under a random name and returns its "uploads/<folder>/<name>" path. */
    public static function store(UploadedFile $file, string $folder, string $prefix = ''): string
    {
        $folder = trim(str_replace('\\', '/', $folder), '/');
        $folder = str_starts_with($folder, 'uploads/') ? substr($folder, 8) : $folder;
        $name = $prefix . Str::random(40) . '.' . self::extensionFor($file);
        $path = 'uploads/' . $folder . '/' . $name;

        $target = self::target($path);
        $file->move(dirname($target), basename($target));

        return $path;
    }

    /**
     * The extension from the file's content, not from the name the device sent. A file whose
     * content gives nothing keeps its own extension only when that is on the safe list.
     */
    public static function extensionFor(UploadedFile $file): string
    {
        $guessed = strtolower((string) $file->guessExtension());
        $guessed = $guessed === 'jpeg' ? 'jpg' : $guessed;
        if ($guessed !== '' && !in_array($guessed, self::BLOCKED_EXTENSIONS, true) && $guessed !== 'bin') {
            return $guessed;
        }

        $client = strtolower((string) $file->getClientOriginalExtension());

        return in_array($client, self::SAFE_EXTENSIONS, true) ? $client : 'bin';
    }

    public static function delete(?string $path): void
    {
        if ($full = self::path($path)) {
            @unlink($full);
        }
    }

    /**
     * A signed link to an upload. Nursery logos get a link without an expiry date because they
     * appear in emails; everything else expires within 6 to 12 hours.
     */
    public static function url(?string $path): ?string
    {
        if (!is_string($path) || trim($path) === '') {
            return null;
        }
        if (preg_match('#^(https?:)?//#i', trim($path)) || str_starts_with(trim($path), 'data:')) {
            return trim($path);
        }

        $normalized = self::normalize($path);
        if ($normalized === null) {
            // Not an upload (a bundled image); keep the old public address.
            return asset('public/' . ltrim($path, '/'));
        }

        // Links look like /files?path=child-photos/x.png&expires=...&signature=... : the file goes
        // in the query because the live CDN strips the query from addresses ending in .png/.jpg.
        // Only the path and query are signed (the route checks "signed:relative"), so a different
        // scheme or host from the CDN does not matter. The link stays a full address for emails
        // and the mobile app.
        $parameters = ['path' => substr($normalized, strlen('uploads/'))];
        if (str_starts_with($normalized, 'uploads/nursery-logos/')) {
            return url(URL::signedRoute('uploads.show', $parameters, null, false));
        }

        $expires = (intdiv(time(), self::LINK_WINDOW_SECONDS) + 2) * self::LINK_WINDOW_SECONDS;

        return url(URL::temporarySignedRoute('uploads.show', Carbon::createFromTimestamp($expires), $parameters, false));
    }
}
