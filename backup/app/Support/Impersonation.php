<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\Auth;

class Impersonation
{
    public const ORIGINAL_USER_SESSION_KEY = 'impersonation.original_user_id';

    public static function isEnabled(): bool
    {
        return (string) config('app.instance', '') === 'local';
    }

    public static function canStart(?User $user = null): bool
    {
        $user = $user ?: Auth::user();

        return $user instanceof User
            && static::isEnabled()
            && ($user->role ?? null) === 'super_admin'
            && !static::isImpersonating();
    }

    public static function canStop(): bool
    {
        return static::originalUserId() !== null;
    }

    public static function isImpersonating(): bool
    {
        return static::canStop();
    }

    public static function originalUserId(): ?int
    {
        $userId = session(static::ORIGINAL_USER_SESSION_KEY);

        return is_numeric($userId) ? (int) $userId : null;
    }

    public static function impersonator(): ?User
    {
        $userId = static::originalUserId();

        if (!$userId) {
            return null;
        }

        return User::query()
            ->select(['id', 'name', 'email', 'role'])
            ->find($userId);
    }

    public static function start(User $impersonator): void
    {
        session([static::ORIGINAL_USER_SESSION_KEY => $impersonator->getKey()]);
    }

    public static function stop(): void
    {
        session()->forget(static::ORIGINAL_USER_SESSION_KEY);
    }
}
