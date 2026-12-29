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
 * Section 8: two-step login on the website.
 * Profile > Two-step login: turn on (scan QR, enter a code, save backup codes), new backup codes, turn off.
 * Login: after a correct password, people with it on enter a code from their app (or a backup code).
 */
class TwoFactorController extends Controller
{
    private const SESSION_USER = 'two_factor.user_id';
    private const SESSION_REMEMBER = 'two_factor.remember';
    private const SESSION_EXPIRES = 'two_factor.expires_at';

    // ---------- Profile settings ----------

    public function enable(Request $request)
    {
        $user = $request->user();
        $this->checkPassword($request, $user);
        TwoFactor::start($user);

        return redirect()->to(route('profile.edit') . '#two-factor')
            ->with('status', __('Scan the QR code with your authenticator app, then enter the 6-digit code to finish.'));
    }

    public function confirm(Request $request)
    {
        $request->validate(['code' => ['required', 'string', 'max:10']]);
        $user = $request->user();

        $codes = TwoFactor::confirm($user, $request->input('code'));
        if ($codes === null) {
            throw ValidationException::withMessages(['code' => __('That code is not right. Check the time on your phone and try the newest code.')])
                ->redirectTo(route('profile.edit') . '#two-factor');
        }

        return redirect()->to(route('profile.edit') . '#two-factor')
            ->with('status', __('Two-step login is on.'))
            ->with('two_factor_recovery_codes', $codes);
    }

    public function recoveryCodes(Request $request)
    {
        $user = $request->user();
        abort_unless($user->hasTwoFactorEnabled(), 404);
        $this->checkPassword($request, $user);

        return redirect()->to(route('profile.edit') . '#two-factor')
            ->with('status', __('New backup codes made. The old ones no longer work.'))
            ->with('two_factor_recovery_codes', TwoFactor::regenerateRecoveryCodes($user));
    }

    public function disable(Request $request)
    {
        $user = $request->user();
        $this->checkPassword($request, $user);
        TwoFactor::disable($user);

        return redirect()->to(route('profile.edit') . '#two-factor')->with('status', __('Two-step login is off.'));
    }

    /** An owner (for their staff) or the super admin turns it off for someone who lost their phone. */
    public function reset(Request $request, User $staff)
    {
        $actor = $request->user();
        $ownerNursery = $actor->role === 'nursery' ? ($actor->nursery ?? $actor->ownedNursery) : null;
        $allowed = $actor->role === 'super_admin'
            || ($ownerNursery && $staff->role === 'staff' && (int) $staff->nursery_id === (int) $ownerNursery->id);
        abort_unless($allowed && $staff->id !== $actor->id, 403);

        TwoFactor::disable($staff);

        return back()->with('status', __('Two-step login turned off for :name. They can turn it on again from their profile.', ['name' => $staff->name]));
    }

    // ---------- Login step ----------

    /** Called by the LoginController after a correct password. */
    public static function beginChallenge(Request $request, User $user, bool $remember): void
    {
        Auth::guard()->logout();
        $request->session()->regenerate();
        $request->session()->put([
            self::SESSION_USER => $user->id,
            self::SESSION_REMEMBER => $remember,
            self::SESSION_EXPIRES => now()->addMinutes(TwoFactor::CHALLENGE_MINUTES)->timestamp,
        ]);
    }

    public function showChallenge(Request $request)
    {
        if (!$this->pendingUser($request)) {
            return redirect()->route('login')->withErrors(['email' => __('Please sign in again.')]);
        }

        return view('auth.two-factor-challenge');
    }

    public function challenge(Request $request)
    {
        $user = $this->pendingUser($request);
        if (!$user) {
            return redirect()->route('login')->withErrors(['email' => __('Please sign in again.')]);
        }

        $request->validate([
            'code' => ['nullable', 'string', 'max:10'],
            'recovery_code' => ['nullable', 'string', 'max:20'],
        ]);

        $limiterKey = 'two-factor:' . $user->id . '|' . $request->ip();
        if (RateLimiter::tooManyAttempts($limiterKey, 5)) {
            throw ValidationException::withMessages([
                'code' => __('Too many tries. Please wait :seconds seconds.', ['seconds' => RateLimiter::availableIn($limiterKey)]),
            ]);
        }

        if (!TwoFactor::verify($user, $request->input('code'), $request->input('recovery_code'))) {
            RateLimiter::hit($limiterKey, 60);
            $field = filled($request->input('recovery_code')) ? 'recovery_code' : 'code';
            throw ValidationException::withMessages([$field => __('That code is not right.')]);
        }

        RateLimiter::clear($limiterKey);
        $remember = (bool) $request->session()->get(self::SESSION_REMEMBER, false);
        $request->session()->forget([self::SESSION_USER, self::SESSION_REMEMBER, self::SESSION_EXPIRES]);

        Auth::guard()->login($user, $remember);
        $request->session()->regenerate();

        $home = ($user->role ?? null) === 'super_admin' ? route('super_admin.index') : '/home';

        return redirect()->intended($home);
    }

    private function pendingUser(Request $request): ?User
    {
        $id = $request->session()->get(self::SESSION_USER);
        $expires = (int) $request->session()->get(self::SESSION_EXPIRES, 0);
        if (!$id || $expires < now()->timestamp) {
            return null;
        }

        $user = User::find($id);

        return $user && $user->hasTwoFactorEnabled() ? $user : null;
    }

    private function checkPassword(Request $request, User $user): void
    {
        $request->validate(['current_password' => ['required', 'string']]);
        if (!Hash::check($request->input('current_password'), $user->password)) {
            throw ValidationException::withMessages(['current_password' => __('The password is not right.')])
                ->redirectTo(route('profile.edit') . '#two-factor');
        }
    }
}
