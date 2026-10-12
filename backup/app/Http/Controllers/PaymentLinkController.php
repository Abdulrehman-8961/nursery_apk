<?php

namespace App\Http\Controllers;

use App\Models\PaymentLink;
use Illuminate\Support\Facades\Auth;

class PaymentLinkController extends Controller
{
    public function show(PaymentLink $paymentLink)
    {
        if ($paymentLink->isExpired()) {
            return view('payment_links.show', compact('paymentLink'));
        }

        $user = Auth::user();
        if (!$user) {
            return redirect()->route('register', ['payment_link' => $paymentLink->token]);
        }

        if (($user->role ?? null) !== 'nursery') {
            abort(403);
        }

        $user->payment_link_id = $paymentLink->id;
        $user->save();

        $nursery = $user->ownedNursery ?? $user->nursery;
        if ($nursery) {
            $paymentLink->applyToNursery($nursery);
            $user->payment_link_id = null;
            $user->save();

            return redirect()->route('billing.subscribe')
                ->with('status', 'Payment link applied. Please continue with subscription payment.');
        }

        return redirect()->route('nurseries.create')
            ->with('status', 'Complete nursery setup to continue with your payment link.');
    }

}
