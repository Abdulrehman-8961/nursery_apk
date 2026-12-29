<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\Auth\ForgotPasswordRequest;
use App\Http\Requests\Api\V1\Auth\LoginRequest;
use App\Http\Requests\Api\V1\Auth\RegisterRequest;
use App\Http\Resources\V1\NurseryResource;
use App\Http\Resources\V1\UserResource;
use App\Models\DeviceToken;
use App\Models\User;
use App\Services\NurseryRegistrationService;
use App\Support\Api\ApiResponse;
use App\Support\Api\CurrentNursery;
use App\Support\TwoFactor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class AuthController extends ApiController
{
    public function switchStaff(Request $request, User $target)
    {
        $user = $request->user();
        abort_unless($user->role === 'staff' && $target->role === 'staff' && (int) $user->nursery_id === (int) $target->nursery_id, 403);
        $request->validate(['password' => ['required', 'string']]);
        if (!Hash::check($request->input('password'), $target->password)) {
            throw ValidationException::withMessages(['password' => ['The password is incorrect.']]);
        }
        // Section 8: a staff member with two-step login on also needs their code to switch in.
        if ($target->hasTwoFactorEnabled()) {
            if (!$request->filled('code') && !$request->filled('recovery_code')) {
                return ApiResponse::error(
                    'Enter the code from ' . $target->name . "'s authenticator app.",
                    422,
                    ['code' => ['Enter the 6-digit code from the authenticator app.']],
                    ['code' => 'two_factor_required']
                );
            }
            $this->checkTwoFactorCode($request, $target, $request->input('code'), $request->input('recovery_code'));
        }
        $token = $target->createToken('NurseryFlow Mobile')->plainTextToken;
        $user->currentAccessToken()?->delete();
        return ApiResponse::success($this->sessionPayload($target, $token), 'Staff account changed.');
    }

    public function login(LoginRequest $request)
    {
        $validated = $request->validated();
        $user = User::where('email', $validated['email'])->first();

        if (!$user || !Hash::check($validated['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['The provided credentials are incorrect.'],
            ]);
        }

        // Parents sign in too (section 8, parent login); the app opens the family screens for them.
        if (!in_array($user->role, ['nursery', 'staff', 'parent'], true)) {
            return ApiResponse::error('This app is available for nursery, staff and parent accounts only.', 403, ['access' => ['role_not_allowed']], ['code' => 'role_not_allowed']);
        }

        // Section 8: two-step login. No token yet: the app asks for the code and sends it with
        // this short-lived ticket to POST /auth/two-factor-challenge.
        if ($user->hasTwoFactorEnabled()) {
            return ApiResponse::success([
                'two_factor_required' => true,
                'two_factor_token' => TwoFactor::issueChallengeToken($user),
                'expires_in_minutes' => TwoFactor::CHALLENGE_MINUTES,
            ], 'Enter the code from your authenticator app.');
        }

        $token = $user->createToken($validated['device_name'] ?? 'NurseryFlow Mobile')->plainTextToken;

        return ApiResponse::success($this->sessionPayload($user, $token), 'Logged in.');
    }

    /**
     * Section 8: the code step after the password. Body: two_factor_token, and code (6 digits)
     * or recovery_code (a backup code, works once); device_name optional.
     */
    public function twoFactorChallenge(Request $request)
    {
        $validated = $request->validate([
            'two_factor_token' => ['required', 'string'],
            'code' => ['nullable', 'string', 'max:10', 'required_without:recovery_code'],
            'recovery_code' => ['nullable', 'string', 'max:20'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        $user = TwoFactor::userFromChallengeToken($validated['two_factor_token']);
        if (!$user || !$user->hasTwoFactorEnabled()) {
            return ApiResponse::error('Please sign in again.', 401, ['two_factor_token' => ['expired']], ['code' => 'two_factor_expired']);
        }

        $this->checkTwoFactorCode($request, $user, $validated['code'] ?? null, $validated['recovery_code'] ?? null);

        $token = $user->createToken($validated['device_name'] ?? 'NurseryFlow Mobile')->plainTextToken;

        return ApiResponse::success($this->sessionPayload($user, $token), 'Logged in.');
    }

    // ---------- Section 8: two-step login settings (website Profile > Two-step login) ----------

    public function twoFactorStatus(Request $request)
    {
        return ApiResponse::success($this->twoFactorState($request->user()));
    }

    /** Body: current_password. Starts setting up; returns the key and QR code to add to the app. */
    public function twoFactorEnable(Request $request)
    {
        $user = $request->user();
        $this->checkCurrentPassword($request, $user);
        TwoFactor::start($user);

        return ApiResponse::success($this->twoFactorState($user->fresh()), 'Add NurseryFlow to your authenticator app, then enter the 6-digit code.');
    }

    /** Body: code. Switches it on and returns the backup codes (shown once). */
    public function twoFactorConfirm(Request $request)
    {
        $request->validate(['code' => ['required', 'string', 'max:10']]);
        $user = $request->user();

        $codes = TwoFactor::confirm($user, $request->input('code'));
        if ($codes === null) {
            throw ValidationException::withMessages(['code' => ['That code is not right. Check the time on your phone and try the newest code.']]);
        }

        return ApiResponse::success($this->twoFactorState($user->fresh()) + ['recovery_codes' => $codes], 'Two-step login is on.');
    }

    /** Body: current_password. New backup codes; the old ones stop working. */
    public function twoFactorRecoveryCodes(Request $request)
    {
        $user = $request->user();
        abort_unless($user->hasTwoFactorEnabled(), 404);
        $this->checkCurrentPassword($request, $user);

        return ApiResponse::success(
            $this->twoFactorState($user) + ['recovery_codes' => TwoFactor::regenerateRecoveryCodes($user)],
            'New backup codes made. The old ones no longer work.'
        );
    }

    /** Body: current_password. Turns it off (also cancels setting up). */
    public function twoFactorDisable(Request $request)
    {
        $user = $request->user();
        $this->checkCurrentPassword($request, $user);
        TwoFactor::disable($user);

        return ApiResponse::success($this->twoFactorState($user->fresh()), 'Two-step login is off.');
    }

    private function twoFactorState(User $user): array
    {
        $settingUp = !$user->hasTwoFactorEnabled() && !empty($user->two_factor_secret);

        return [
            'enabled' => $user->hasTwoFactorEnabled(),
            'setting_up' => $settingUp,
            'confirmed_at' => optional($user->two_factor_confirmed_at)->toIso8601String(),
            'recovery_codes_left' => $user->hasTwoFactorEnabled() ? TwoFactor::remainingRecoveryCodes($user) : 0,
            // Only while setting up: what the authenticator app needs.
            'secret' => $settingUp ? TwoFactor::readableSecret($user) : null,
            'otpauth_url' => $settingUp ? TwoFactor::otpauthUrl($user) : null,
            'qr_svg' => $settingUp ? TwoFactor::qrSvg($user) : null,
        ];
    }

    private function checkCurrentPassword(Request $request, User $user): void
    {
        $request->validate(['current_password' => ['required', 'string']]);
        if (!Hash::check($request->input('current_password'), $user->password)) {
            throw ValidationException::withMessages(['current_password' => ['The password is not right.']]);
        }
    }

    /** Code or backup code for [user], with the same 5-tries-a-minute limit as the website. */
    private function checkTwoFactorCode(Request $request, User $user, ?string $code, ?string $recoveryCode): void
    {
        $limiterKey = 'two-factor:' . $user->id . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($limiterKey, 5)) {
            throw ValidationException::withMessages([
                'code' => ['Too many tries. Please wait ' . RateLimiter::availableIn($limiterKey) . ' seconds.'],
            ]);
        }

        if (!TwoFactor::verify($user, $code, $recoveryCode)) {
            RateLimiter::hit($limiterKey, 60);
            throw ValidationException::withMessages([filled($recoveryCode) ? 'recovery_code' : 'code' => ['That code is not right.']]);
        }

        RateLimiter::clear($limiterKey);
    }

    public function register(RegisterRequest $request, NurseryRegistrationService $registration)
    {
        [$user] = $registration->register($request->validated());
        $token = $user->createToken($request->validated()['device_name'] ?? 'NurseryFlow Mobile')->plainTextToken;

        return ApiResponse::created(
            $this->sessionPayload($user, $token),
            'Account created. Please check your email to verify your address.'
        );
    }

    /**
     * Owner whose app access waits on billing (new nursery: add the card for the free month):
     * a 15-minute signed link that opens the website's billing page signed in.
     */
    public function billingLink(Request $request)
    {
        $user = $request->user();
        abort_unless($user->role === 'nursery', 403);
        $nursery = $user->nursery ?? $user->ownedNursery;

        return ApiResponse::success([
            'checkout_url' => \Illuminate\Support\Facades\URL::temporarySignedRoute('billing.app-checkout', now()->addMinutes(15), ['user' => $user->id]),
            'can_start_trial' => (bool) $nursery?->canStartTrial(),
        ]);
    }

    public function forgotPassword(ForgotPasswordRequest $request)
    {
        $status = Password::sendResetLink(['email' => $request->validated()['email']]);

        if (in_array($status, [Password::RESET_LINK_SENT, Password::INVALID_USER], true)) {
            // Same answer either way so the endpoint cannot be used to discover accounts.
            return ApiResponse::success(null, 'If that email exists, a password reset link has been sent.');
        }

        throw ValidationException::withMessages(['email' => [__($status)]]);
    }

    public function me(Request $request)
    {
        return ApiResponse::success($this->sessionPayload($request->user()));
    }

    public function logout(Request $request)
    {
        $request->validate(['device_token' => ['nullable', 'string', 'max:512']]);

        if ($request->filled('device_token')) {
            $request->user()->deviceTokens()
                ->where('token_hash', DeviceToken::hashToken($request->input('device_token')))
                ->delete();
        }

        $request->user()->currentAccessToken()?->delete();

        return ApiResponse::success(null, 'Logged out.');
    }

    public function logoutAll(Request $request)
    {
        $request->user()->tokens()->delete();
        $request->user()->deviceTokens()->delete();

        return ApiResponse::success(null, 'Logged out from all devices.');
    }

    public function resendVerification(Request $request)
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return ApiResponse::success(null, 'Email address is already verified.');
        }

        $user->sendEmailVerificationNotification();

        return ApiResponse::success(null, 'Verification link sent.');
    }

    private function sessionPayload(User $user, ?string $token = null): array
    {
        if ($user->isParent()) {
            // Parent accounts only use the family screens (GET /family/...).
            return array_filter([
                'token' => $token,
                'token_type' => $token ? 'Bearer' : null,
                'user' => new UserResource($user),
                'is_parent' => true,
                'permissions' => array_fill_keys(['manage_staff', 'view_finance', 'manage_billing', 'manage_lesson_plans', 'customize_labels', 'manage_rooms', 'manage_children', 'record_logs'], false),
            ], fn ($value) => $value !== null);
        }

        $nursery = CurrentNursery::for($user);
        $isOwner = $user->role === 'nursery';

        return array_filter([
            'token' => $token,
            'token_type' => $token ? 'Bearer' : null,
            'user' => new UserResource($user),
            'nursery' => $nursery ? new NurseryResource($nursery) : null,
            // What the web app lets each role do; the app can hide screens accordingly.
            // Staff can use lesson plans and labels too, limited to their assigned rooms.
            'permissions' => [
                'manage_staff' => $isOwner,
                'view_finance' => $isOwner,
                'manage_billing' => $isOwner,
                'manage_lesson_plans' => true,
                'customize_labels' => true,
                'manage_rooms' => true,
                'manage_children' => true,
                'record_logs' => true,
            ],
        ], fn ($value) => $value !== null);
    }
}
