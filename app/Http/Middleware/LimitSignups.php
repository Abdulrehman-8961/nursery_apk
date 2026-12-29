<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

/**
 * At most 3 new accounts per hour from one IP address (spam sign-ups, client fix list 3).
 * Shared by the website sign-up and both app sign-up APIs. Only accounts that were really
 * created count, so someone who mistypes the form is not locked out.
 */
class LimitSignups
{
    public const MAX_PER_HOUR = 3;

    public function handle(Request $request, Closure $next)
    {
        $key = 'signups:' . $request->ip();

        if (RateLimiter::tooManyAttempts($key, self::MAX_PER_HOUR)) {
            $minutes = max(1, (int) ceil(RateLimiter::availableIn($key) / 60));
            $message = "Too many new accounts from your network. Please try again in {$minutes} minutes.";

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json(['success' => false, 'message' => $message, 'data' => null, 'errors' => ['email' => [$message]]], 429);
            }

            return back()->withInput($request->except('password', 'password_confirmation'))->withErrors(['email' => $message]);
        }

        $response = $next($request);

        // Website: the new owner is signed in straight after sign-up. Apps: 201 Created.
        $created = $response->getStatusCode() === 201 || (!$request->is('api/*') && Auth::guard('web')->check());
        if ($created) {
            RateLimiter::hit($key, 3600);
        }

        return $response;
    }
}
