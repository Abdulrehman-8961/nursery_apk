<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** The family area is for parent accounts; staff and owners go back to their dashboard. */
class EnsureParent
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();
        if (!$user || ($user->role ?? null) !== 'parent') {
            return redirect()->route('home');
        }

        return $next($request);
    }
}
