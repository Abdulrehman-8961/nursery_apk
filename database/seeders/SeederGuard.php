<?php

namespace Database\Seeders;

use RuntimeException;

/**
 * Seeders never fall back to known emails or passwords, and demo data never reaches the live site.
 */
final class SeederGuard
{
    private const WEAK_PASSWORDS = ['password', 'admin123', 'secret', '12345678', 'changeme'];

    /** The value of an .env key, or an error that says which key to set. */
    public static function requireEnv(string $key): string
    {
        $value = trim((string) env($key, ''));
        if ($value === '') {
            throw new RuntimeException("{$key} is not set in .env. Set it before running this seeder.");
        }

        return $value;
    }

    public static function requireStrongPassword(string $key): string
    {
        $password = self::requireEnv($key);
        if (strlen($password) < 12 || in_array(strtolower($password), self::WEAK_PASSWORDS, true)) {
            throw new RuntimeException("{$key} must be at least 12 characters and not a common password.");
        }

        return $password;
    }

    /** Demo nurseries, users and children are for local and test databases only. */
    public static function forbidOnProduction(string $seeder): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException("{$seeder} adds demo data and must never run on the live site (APP_ENV=production).");
        }
    }
}
