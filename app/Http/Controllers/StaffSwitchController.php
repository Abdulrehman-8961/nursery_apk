<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\TwoFactor;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Top bar staff list (staff accounts only): switch to another staff member in the same nursery.
 * Asks for that person's password, and their two-step login code when theirs is on, the same as
 * the app's switch-staff (Api\V1\AuthController::switchStaff).
 */
class StaffSwitchController extends Controller
{
    public function __construct()
    {
        $this->middleware(['auth', 'verified', 'nursery.subscription']);
    }

    public function switch(Request $request, User $target)
    {
        $user = Auth::user();

        if (!$user || ($user->role ?? null) !== 'staff') {
            abort(403);
        }

        if (($target->role ?? null) !== 'staff') {
            abort(403);
        }

        if (!$user->nursery_id || (int) $target->nursery_id !== (int) $user->nursery_id) {
            abort(403);
        }

        // No-op when selecting current user.
        if ((int) $target->id === (int) $user->id) {
            return back();
        }

        $request->validate([
            'password' => ['required', 'string'],
            'code' => ['nullable', 'string', 'max:10'],
            'recovery_code' => ['nullable', 'string', 'max:20'],
        ]);

        // Same limit as the login code step: 5 wrong tries a minute for this staff member.
        $limiterKey = 'staff-switch:' . $target->id . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($limiterKey, 5)) {
            return $this->failed($target, 'password', __('Too many tries. Please wait :seconds seconds.', ['seconds' => RateLimiter::availableIn($limiterKey)]));
        }

        if (!Hash::check((string) $request->input('password'), $target->password)) {
            RateLimiter::hit($limiterKey, 60);

            return $this->failed($target, 'password', __('The password is not right.'));
        }

        if ($target->hasTwoFactorEnabled()) {
            if (!$request->filled('code') && !$request->filled('recovery_code')) {
                return $this->failed($target, 'code', __('Enter the code from :name\'s authenticator app.', ['name' => $target->name]));
            }
            if (!TwoFactor::verify($target, $request->input('code'), $request->input('recovery_code'))) {
                RateLimiter::hit($limiterKey, 60);

                return $this->failed($target, 'code', __('That code is not right.'));
            }
        }

        RateLimiter::clear($limiterKey);
        Auth::login($target);
        $request->session()->regenerate();

        return redirect()->route('home');
    }

    /** Back to the page with the switch window open again for [target] and the error shown. */
    private function failed(User $target, string $field, string $message)
    {
        session()->flash('staff_switch_target', $target->id);

        throw ValidationException::withMessages([$field => $message])
            ->errorBag('staffSwitch')
            ->redirectTo(url()->previous() ?: route('home'));
    }
}
