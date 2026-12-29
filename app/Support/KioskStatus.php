<?php

namespace App\Support;

use App\Models\Sign;
use Carbon\Carbon;

/**
 * Who is in a room right now, for the door kiosk on the website and in the app.
 * Same rule as the dashboard: a child is in when today's latest sign for them is a sign in.
 */
class KioskStatus
{
    public static function signedInChildIds(int $nurseryId, int $roomId, string $timezone): array
    {
        $today = Carbon::now($timezone)->toDateString();
        $status = [];

        Sign::with('children:id')
            ->where('nursery_id', $nurseryId)
            ->where('room_id', $roomId)
            ->whereDate('signed_at', $today)
            ->orderBy('signed_at')
            ->orderBy('id')
            ->get()
            ->each(function (Sign $sign) use (&$status) {
                foreach ($sign->children as $child) {
                    if ($sign->sign_type === 'sign_in') {
                        $status[(int) $child->id] = true;
                    } elseif ($sign->sign_type === 'sign_out') {
                        $status[(int) $child->id] = false;
                    }
                }
            });

        return array_keys(array_filter($status));
    }
}
