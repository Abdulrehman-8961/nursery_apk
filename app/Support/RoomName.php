<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\DB;

/**
 * Section 7: a proper room name. At least 2 characters with at least one letter (not "1" or "-"),
 * at most 60 characters, and not the same as another room in the nursery. Used by the website,
 * the app API and the old mobile API, so the rule and its messages are the same everywhere.
 */
class RoomName
{
    public static function rules(int $nurseryId, ?int $ignoreRoomId = null, string $presence = 'required'): array
    {
        return [
            $presence,
            'string',
            function (string $attribute, $value, Closure $fail) use ($nurseryId, $ignoreRoomId) {
                $name = trim(preg_replace('/\s+/u', ' ', (string) $value));

                if (mb_strlen($name) < 2) {
                    $fail('The room name must be at least 2 characters.');
                    return;
                }
                if (mb_strlen($name) > 60) {
                    $fail('The room name must be 60 characters or fewer.');
                    return;
                }
                if (!preg_match('/\p{L}/u', $name)) {
                    $fail('The room name must contain letters, for example "Baby Room".');
                    return;
                }

                $taken = DB::table('rooms')
                    ->where('nursery_id', $nurseryId)
                    ->when($ignoreRoomId, fn ($query) => $query->where('id', '!=', $ignoreRoomId))
                    ->whereRaw('LOWER(TRIM(name)) = ?', [mb_strtolower($name)])
                    ->exists();
                if ($taken) {
                    $fail('There is already a room with this name.');
                }
            },
        ];
    }
}
