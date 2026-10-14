<?php

namespace App\Http\Middleware\Api;

use App\Support\Api\ApiResponse;
use Closure;
use Illuminate\Http\Request;

/**
 * Usage: ->middleware('api.role:nursery') for nursery-owner-only endpoints.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        if (!in_array($request->user()?->role, $roles, true)) {
            return ApiResponse::error('You do not have permission to perform this action.', 403, ['access' => ['forbidden']], ['code' => 'forbidden']);
        }

        return $next($request);
    }
}
