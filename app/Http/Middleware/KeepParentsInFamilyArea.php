<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Parent accounts may only use the family area (and sign-out, two-step login, files and the public
 * invoice page). Every other page is for nursery staff, so a parent is sent to the family area.
 * Runs on every web request, so a staff page that forgets to check the role is still safe.
 */
class KeepParentsInFamilyArea
{
    private const ALLOWED = [
        'family.*', 'logout', 'two-factor.*', 'uploads.show', 'parent-invoices.*', 'parent.children.*',
        'password.*', 'verification.*', 'login', 'register', 'privacy', 'terms', 'child-registration.*',
    ];

    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();
        if (!$user || ($user->role ?? null) !== 'parent') {
            return $next($request);
        }

        $route = $request->route();
        if ($route && $route->named(self::ALLOWED)) {
            return $next($request);
        }

        if ($request->isMethod('GET') && !$request->expectsJson()) {
            return redirect()->route('family.home');
        }

        abort(403);
    }
}
