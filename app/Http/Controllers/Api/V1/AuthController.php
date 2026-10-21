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
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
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

        if (!in_array($user->role, ['nursery', 'staff'], true)) {
            return ApiResponse::error('This app is available for nursery and staff accounts only.', 403, ['access' => ['role_not_allowed']], ['code' => 'role_not_allowed']);
        }

        $token = $user->createToken($validated['device_name'] ?? 'NurseryFlow Mobile')->plainTextToken;

        return ApiResponse::success($this->sessionPayload($user, $token), 'Logged in.');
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
