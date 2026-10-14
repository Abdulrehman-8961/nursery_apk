<?php

namespace App\Http\Middleware\Api;

use App\Support\Api\ApiResponse;
use App\Support\Api\CurrentNursery;
use Closure;
use Illuminate\Http\Request;

/**
 * JSON equivalent of the web 'verified' + 'nursery.subscription' middleware
 * (EnsureNurserySubscription), which answers with redirects and so cannot be used here.
 */
class EnsureMobileAccess
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (!$user || !in_array($user->role, ['nursery', 'staff'], true)) {
            return $this->deny('role_not_allowed', 'This app is available for nursery and staff accounts only.', 403);
        }

        if (!$user->hasVerifiedEmail()) {
            return $this->deny('email_unverified', 'Please verify your email address before continuing.', 403);
        }

        $nursery = $user->nursery ?? $user->ownedNursery;

        if (!$nursery) {
            return $this->deny('nursery_missing', 'No nursery is attached to this account.', 403);
        }

        if ($nursery->disabled_at) {
            return $this->deny('nursery_disabled', $nursery->disabled_reason ?: 'This nursery is temporarily disabled.', 403);
        }

        // Subscription checks only apply to nursery owners, as on the web.
        if ($user->role !== 'nursery' || !$nursery->billing_enabled || $nursery->isSubscriptionActive()) {
            return $next($request);
        }

        if ($nursery->isSubscriptionLocked()) {
            return $this->deny('subscription_locked', 'Payment overdue. Access is paused until the subscription is paid.', 402);
        }

        return $this->deny('subscription_required', 'Subscription required to continue.', 402);
    }

    private function deny(string $code, string $message, int $status)
    {
        return ApiResponse::error($message, $status, ['access' => [$code]], ['code' => $code]);
    }
}
