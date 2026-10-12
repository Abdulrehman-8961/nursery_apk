<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureNurserySubscription
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();

        if (!$user || !in_array($user->role, ['nursery', 'staff'], true)) {
            return $next($request);
        }

        $nursery = $user->nursery ?? $user->ownedNursery;

        if (!$nursery) {
            return redirect()->route('nurseries.create');
        }

        if ($nursery->disabled_at) {
            return redirect()->route('nursery.disabled')
                ->withErrors(['nursery' => $nursery->disabled_reason ?: 'This nursery is temporarily disabled.']);
        }

        // Subscription checks only apply to nursery owners (staff can continue if the nursery is active).
        if ($user->role !== 'nursery') {
            return $next($request);
        }

        // Super Admin controlled: nurseries start free. If billing is not enabled for this nursery,
        // don't block access behind subscription/payment.
        if (!$nursery->billing_enabled) {
            return $next($request);
        }

        if ($nursery->isSubscriptionActive()) {
            return $next($request);
        }

        if ($nursery->isSubscriptionLocked()) {
            return redirect()->route('billing.subscribe')
                ->withErrors(['billing' => 'Payment overdue. Access is paused until the subscription is paid.']);
        }

        return redirect()->route('billing.subscribe')
            ->withErrors(['billing' => 'Subscription required to continue.']);
    }
}
