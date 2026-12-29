<?php

namespace App\Support;

/**
 * Section 7: tidy names when they are saved, and initials for avatars.
 */
class PersonName
{
    /**
     * "moishi marelus" -> "Moishi Marelus", "anne-marie o'neil" -> "Anne-Marie O'Neil".
     * Only the first letter of each part is raised; the rest is left as typed, so names such
     * as "McDonald" or "DeSouza" keep their capitals. Extra spaces are removed.
     */
    public static function tidy(?string $name): ?string
    {
        if ($name === null) {
            return null;
        }

        $name = trim(preg_replace('/\s+/u', ' ', $name));
        if ($name === '') {
            return $name;
        }

        return preg_replace_callback(
            "/(^|[\\s\\-'’])(\\p{Ll})/u",
            fn (array $match) => $match[1] . mb_strtoupper($match[2]),
            $name
        );
    }

    /** "Moishi Marelus" -> "MM", "Moishi" -> "M". */
    public static function initials(?string $name, string $fallback = 'C'): string
    {
        $parts = preg_split('/\s+/u', trim((string) $name), -1, PREG_SPLIT_NO_EMPTY);
        if (!$parts) {
            return $fallback;
        }

        $first = mb_substr($parts[0], 0, 1);
        $last = count($parts) > 1 ? mb_substr($parts[count($parts) - 1], 0, 1) : '';

        return mb_strtoupper($first . $last);
    }
}
