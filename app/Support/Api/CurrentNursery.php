<?php

namespace App\Support\Api;

use App\Models\Nursery;
use App\Models\Room;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Tenant resolution for API v1, matching the web's resolveNursery() rules.
 */
class CurrentNursery
{
    public static function for(?User $user): ?Nursery
    {
        if (!$user) {
            return null;
        }

        if ($user->role === 'nursery') {
            return $user->ownedNursery ?: ($user->nursery_id ? Nursery::find($user->nursery_id) : null);
        }

        return $user->nursery_id ? Nursery::find($user->nursery_id) : null;
    }

    public static function require(?User $user): Nursery
    {
        $nursery = self::for($user);
        abort_unless($nursery, 403, 'No nursery is attached to this account.');

        return $nursery;
    }

    public static function id(): int
    {
        return (int) self::require(request()->user())->id;
    }

    /**
     * 404 (not 403) so record ids from other nurseries are not discoverable.
     */
    public static function ensureOwns(Model $model, ?int $nurseryId = null): void
    {
        abort_unless((int) $model->nursery_id === ($nurseryId ?? self::id()), 404);
    }

    public static function ensureRoom(?int $roomId, ?int $nurseryId = null): ?Room
    {
        if (!$roomId) {
            return null;
        }

        return Room::withoutGlobalScope('visible')
            ->where('nursery_id', $nurseryId ?? self::id())
            ->whereKey($roomId)
            ->firstOrFail();
    }
}
