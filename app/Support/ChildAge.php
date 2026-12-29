<?php

namespace App\Support;

use App\Models\Child;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * One age format for every child, on the website and in the app:
 * "8 months", "1 year", "2 years 3 months", always worked out from the date of birth.
 * Without a date of birth there is no age (an old typed age such as "1" is not shown);
 * staff pages show MISSING instead, so the date of birth gets added.
 */
final class ChildAge
{
    public const MISSING = 'Add date of birth';

    public static function label(Child $child, ?CarbonInterface $now = null): ?string
    {
        if (!$child->date_of_birth) {
            return null;
        }

        $diff = Carbon::parse($child->date_of_birth)->diff($now ?? now());

        return self::fromParts($diff->y, $diff->m);
    }

    public static function fromParts(int $years, int $months): string
    {
        if ($years === 0) {
            return self::plural($months, 'month');
        }

        return trim(self::plural($years, 'year') . ($months > 0 ? ' ' . self::plural($months, 'month') : ''));
    }

    private static function plural(int $n, string $unit): string
    {
        return $n . ' ' . $unit . ($n === 1 ? '' : 's');
    }
}
