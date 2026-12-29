<?php

namespace App\Support;

use App\Models\User;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use PragmaRX\Google2FA\Google2FA;

/**
 * Section 8: two-step login with an authenticator app (Google / Microsoft Authenticator ...).
 * Used by the website and the app API so both behave the same.
 *
 * Setting up: start() saves a new secret (not yet on), the person scans the QR code, and
 * confirm() switches it on once a code from the app is correct, returning the backup codes.
 * Logging in: after the password, verify() takes a 6-digit code or one backup code.
 */
class TwoFactor
{
    private const RECOVERY_CODE_COUNT = 8;

    /** How long the code step stays open after the password was right. */
    public const CHALLENGE_MINUTES = 10;

    private static function engine(): Google2FA
    {
        return new Google2FA();
    }

    /** Saves a new secret for setting up; two-step login stays off until confirm(). */
    public static function start(User $user): string
    {
        $secret = self::engine()->generateSecretKey(32);
        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        return $secret;
    }

    /** Checks the first code from the app and switches two-step login on. Returns the backup codes. */
    public static function confirm(User $user, string $code): ?array
    {
        if (empty($user->two_factor_secret) || !self::checkTotp($user, $code)) {
            return null;
        }

        $codes = self::newRecoveryCodes();
        $user->forceFill([
            'two_factor_recovery_codes' => $codes,
            'two_factor_confirmed_at' => now(),
        ])->save();

        return $codes;
    }

    public static function disable(User $user): void
    {
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();
    }

    /** New backup codes; the old ones stop working. */
    public static function regenerateRecoveryCodes(User $user): array
    {
        $codes = self::newRecoveryCodes();
        $user->forceFill(['two_factor_recovery_codes' => $codes])->save();

        return $codes;
    }

    public static function remainingRecoveryCodes(User $user): int
    {
        return count($user->two_factor_recovery_codes ?? []);
    }

    /**
     * The login step: a 6-digit code from the app, or one backup code (each works once).
     */
    public static function verify(User $user, ?string $code, ?string $recoveryCode = null): bool
    {
        if (!$user->hasTwoFactorEnabled()) {
            return false;
        }

        $recoveryCode = strtoupper(trim((string) $recoveryCode));
        if ($recoveryCode !== '') {
            $codes = $user->two_factor_recovery_codes ?? [];
            foreach ($codes as $index => $saved) {
                if (hash_equals((string) $saved, $recoveryCode)) {
                    unset($codes[$index]);
                    $user->forceFill(['two_factor_recovery_codes' => array_values($codes)])->save();

                    return true;
                }
            }

            return false;
        }

        return self::checkTotp($user, (string) $code);
    }

    /** otpauth:// address the authenticator app reads from the QR code. */
    public static function otpauthUrl(User $user): string
    {
        return self::engine()->getQRCodeUrl(self::issuer(), $user->email, (string) $user->two_factor_secret);
    }

    public static function qrSvg(User $user): string
    {
        $renderer = new ImageRenderer(new RendererStyle(200, 1), new SvgImageBackEnd());

        return (new Writer($renderer))->writeString(self::otpauthUrl($user));
    }

    /** The secret in groups of four, for typing into the app by hand. */
    public static function readableSecret(User $user): string
    {
        return trim(chunk_split((string) $user->two_factor_secret, 4, ' '));
    }

    /**
     * App login: a short-lived, encrypted ticket that says "password was right for this user".
     * It is exchanged for a real token once the code is right.
     */
    public static function issueChallengeToken(User $user): string
    {
        return Crypt::encryptString(json_encode([
            'uid' => $user->id,
            'exp' => now()->addMinutes(self::CHALLENGE_MINUTES)->timestamp,
            'pwd' => substr(sha1((string) $user->password), 0, 16),
        ]));
    }

    public static function userFromChallengeToken(?string $token): ?User
    {
        try {
            $data = json_decode(Crypt::decryptString((string) $token), true);
        } catch (\Throwable) {
            return null;
        }

        if (!is_array($data) || ($data['exp'] ?? 0) < now()->timestamp) {
            return null;
        }

        $user = User::find($data['uid'] ?? 0);
        // A password change since the ticket was issued makes it invalid.
        if (!$user || !hash_equals(substr(sha1((string) $user->password), 0, 16), (string) ($data['pwd'] ?? ''))) {
            return null;
        }

        return $user;
    }

    private static function checkTotp(User $user, string $code): bool
    {
        $code = preg_replace('/\D/', '', $code);
        if (strlen($code) !== 6 || empty($user->two_factor_secret)) {
            return false;
        }

        // One step either side for clock drift; a code that was already used cannot be used again.
        $cacheKey = 'two_factor_last_step:' . $user->id;
        // Passing 0 (not null) makes the package return the matched time step, which is stored.
        $lastStep = (int) Cache::get($cacheKey, 0);
        $step = self::engine()->verifyKeyNewer((string) $user->two_factor_secret, $code, $lastStep, 1);
        if ($step === false || $step === true) {
            return false;
        }

        Cache::put($cacheKey, (int) $step, now()->addMinutes(5));

        return true;
    }

    private static function newRecoveryCodes(): array
    {
        return collect(range(1, self::RECOVERY_CODE_COUNT))
            ->map(fn () => strtoupper(Str::random(5) . '-' . Str::random(5)))
            ->all();
    }

    private static function issuer(): string
    {
        return (string) (config('app.name') ?: 'NurseryFlow');
    }
}
