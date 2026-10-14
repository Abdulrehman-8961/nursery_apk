<?php

namespace App\Support\Api;

use App\Models\Child;
use App\Models\Sign;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Keeps each child's register alternating: a signed-in child cannot be signed in again
 * and a child who is not signed in cannot be signed out.
 *
 * The check looks at the child's sign entries on the same day around the new entry's time,
 * so back-dated entries cannot create a double sign in / sign out either.
 */
class AttendanceGuard
{
    /**
     * @return array<int, string> child id => reason, for every child the entry would conflict for
     */
    public static function conflicts(int $nurseryId, array $childIds, string $type, Carbon $at, ?int $ignoreSignId = null): array
    {
        $childIds = array_values(array_unique(array_map('intval', $childIds)));
        if (empty($childIds)) {
            return [];
        }

        // Entries saved without signed_at fall back to created_at (as the register does).
        $when = DB::raw('COALESCE(signs.signed_at, signs.created_at)');

        $signs = Sign::query()
            ->select('signs.id', 'signs.sign_type', 'signs.signed_at', 'signs.created_at', 'sign_child.child_id')
            ->join('sign_child', 'sign_child.sign_id', '=', 'signs.id')
            ->where('signs.nursery_id', $nurseryId)
            ->whereIn('sign_child.child_id', $childIds)
            ->whereDate($when, $at->toDateString())
            ->when($ignoreSignId, fn ($query) => $query->where('signs.id', '!=', $ignoreSignId))
            ->orderBy($when)
            ->orderBy('signs.id')
            ->get()
            ->groupBy('child_id');

        $names = Child::whereIn('id', $childIds)->pluck('name', 'id');
        $conflicts = [];

        foreach ($childIds as $childId) {
            $before = null;
            $after = null;
            foreach ($signs->get($childId, collect()) as $sign) {
                $time = Carbon::parse($sign->signed_at ?? $sign->created_at);
                if ($time->lessThanOrEqualTo($at)) {
                    $before = $sign;
                } elseif (!$after) {
                    $after = $sign;
                }
            }

            $isIn = fn ($sign) => $sign && $sign->sign_type === 'sign_in';
            $name = $names[$childId] ?? 'This child';
            $later = fn ($sign) => Carbon::parse($sign->signed_at ?? $sign->created_at)->format('H:i');

            if ($type === 'sign_in') {
                if ($isIn($before)) {
                    $conflicts[$childId] = "{$name} is already signed in.";
                } elseif ($isIn($after)) {
                    $conflicts[$childId] = "{$name} already has a sign in at {$later($after)}.";
                }
            } else {
                if (!$isIn($before)) {
                    $conflicts[$childId] = "{$name} is not signed in, so cannot be signed out.";
                } elseif ($after && !$isIn($after)) {
                    $conflicts[$childId] = "{$name} already has a sign out at {$later($after)}.";
                }
            }
        }

        return $conflicts;
    }
}
