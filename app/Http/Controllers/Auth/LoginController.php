<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\AuthenticatesUsers;

class LoginController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Login Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles authenticating users for the application and
    | redirecting them to your home screen. The controller uses a trait
    | to conveniently provide its functionality to your applications.
    |
    */

    use AuthenticatesUsers;

    /**
     * Where to redirect users after login.
     *
     * @var string
     */
    protected $redirectTo = '/home';

    /**
     * Redirect users based on role after login.
     */
    protected function redirectTo()
    {
        $user = auth()->user();

        if ($user && ($user->role ?? null) === 'super_admin') {
            return route('super_admin.index');
        }

        return '/home';
    }

    /**
     * Section 8: people with two-step login on are signed out again straight away and asked
     * for the code from their authenticator app before they get in.
     */
    protected function authenticated(\Illuminate\Http\Request $request, $user)
    {
        if ($user->hasTwoFactorEnabled()) {
            \App\Http\Controllers\TwoFactorController::beginChallenge($request, $user, $request->boolean('remember'));

            return redirect()->route('two-factor.challenge');
        }

        return null;
    }

    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('guest')->except('logout');
        $this->middleware('auth')->only('logout');
        // Spam / bots: honeypot + Turnstile (App\Http\Middleware\BotCheck).
        $this->middleware('bot.check:login')->only('login');
    }
}
