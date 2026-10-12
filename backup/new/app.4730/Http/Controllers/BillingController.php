<?php

namespace App\Http\Controllers;

use App\Models\Nursery;
use App\Models\Payment;
use App\Services\NurseryBillingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Stripe\StripeClient;
use Stripe\Webhook;
use Stripe\Exception\SignatureVerificationException;

class BillingController extends Controller
{
    private NurseryBillingService $billingService;

    public function __construct()
    {
        $this->billingService = app(NurseryBillingService::class);
        $this->middleware('auth')->except('webhook');
    }

    public function show()
    {
        $user = Auth::user();

        if ($user->role !== 'nursery') {
            abort(403);
        }

        $nursery = $user->nursery ?? $user->ownedNursery;

        if (!$nursery) {
            return redirect()->route('nurseries.create');
        }

        return view('billing.subscribe', compact('nursery'));
    }

    public function history()
    {
        $user = Auth::user();

        if ($user->role !== 'nursery') {
            abort(403);
        }

        $nursery = $user->nursery ?? $user->ownedNursery;

        if (!$nursery) {
            return redirect()->route('nurseries.create');
        }

        $payments = $nursery->payments()
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->get();

        return view('billing.history', compact('nursery', 'payments'));
    }

    public function invoice(Payment $payment)
    {
        $user = Auth::user();

        if ($user->role !== 'nursery') {
            abort(403);
        }

        $nursery = $user->nursery ?? $user->ownedNursery;

        if (!$nursery) {
            return redirect()->route('nurseries.create');
        }

        if ($payment->nursery_id !== $nursery->id) {
            abort(403);
        }

        $invoiceNumber = 'INV-' . str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT);
        $transactionId = $payment->charge_id ?: $payment->payment_intent_id;

        return view('billing.invoice', compact('nursery', 'payment', 'invoiceNumber', 'transactionId'));
    }

    public function checkout(Request $request)
    {
        $user = Auth::user();

        if ($user->role !== 'nursery') {
            abort(403);
        }

        $nursery = $user->nursery ?? $user->ownedNursery;

        if (!$nursery) {
            return response()->json(['message' => 'Nursery not found.'], 404);
        }

        if ($nursery->isSubscriptionActive() && $nursery->stripe_status !== 'past_due') {
            return response()->json(['message' => 'Subscription already active.'], 409);
        }

        $stripeSecret = config('services.stripe.secret');
        $stripeKey = config('services.stripe.key');
        $amount = (int) ($nursery->billing_monthly_amount ?? config('services.stripe.amount', 5000));
        $currency = (string) ($nursery->billing_currency ?? config('services.stripe.currency', 'gbp'));

        if (!$stripeSecret || !$stripeKey) {
            return response()->json(['message' => 'Stripe is not configured yet.'], 422);
        }

        $stripe = new StripeClient($stripeSecret);

        if (!$nursery->stripe_customer_id) {
            $customer = $stripe->customers->create([
                'email' => $user->email,
                'name' => $nursery->name,
                'metadata' => [
                    'nursery_id' => (string) $nursery->id,
                    'user_id' => (string) $user->id,
                ],
            ]);

            $nursery->stripe_customer_id = $customer->id;
            $nursery->save();
        }

        $paymentIntent = $stripe->paymentIntents->create([
            'amount' => $amount,
            'currency' => $currency,
            'customer' => $nursery->stripe_customer_id,
            'setup_future_usage' => 'off_session',
            'automatic_payment_methods' => [
                'enabled' => true,
            ],
            'metadata' => [
                'nursery_id' => (string) $nursery->id,
                'user_id' => (string) $user->id,
            ],
            'description' => 'Nursery monthly subscription',
        ]);

        return response()->json([
            'client_secret' => $paymentIntent->client_secret,
        ]);
    }

    public function confirm(Request $request)
    {
        $user = Auth::user();

        if ($user->role !== 'nursery') {
            abort(403);
        }

        $nursery = $user->nursery ?? $user->ownedNursery;

        if (!$nursery) {
            return response()->json(['message' => 'Nursery not found.'], 404);
        }

        $validated = $request->validate([
            'payment_intent_id' => ['required', 'string'],
        ]);

        $stripeSecret = config('services.stripe.secret');
        if (!$stripeSecret) {
            return response()->json(['message' => 'Stripe is not configured yet.'], 422);
        }

        $stripe = new StripeClient($stripeSecret);

        try {
            $paymentIntent = $stripe->paymentIntents->retrieve($validated['payment_intent_id'], [
                'expand' => ['charges.data.payment_method_details'],
            ]);
        } catch (\Throwable $e) {
            return response()->json(['message' => 'Unable to verify payment.'], 422);
        }

        if (!$paymentIntent || $paymentIntent->status !== 'succeeded') {
            return response()->json(['message' => 'Payment not completed yet.'], 422);
        }

        $targetNursery = $this->findNurseryForPaymentIntent($paymentIntent);

        if (!$targetNursery || $targetNursery->id !== $nursery->id) {
            return response()->json(['message' => 'Payment does not match nursery.'], 403);
        }

        $this->applySuccessfulPayment($targetNursery, $paymentIntent, $stripe);

        return response()->json(['message' => 'Payment recorded.']);
    }

    public function webhook(Request $request)
    {
        $payload = $request->getContent();
        $signature = $request->header('Stripe-Signature');
        $secret = config('services.stripe.webhook_secret');

        if (!$secret) {
            return response('Webhook secret not configured.', 400);
        }

        try {
            $event = Webhook::constructEvent($payload, $signature, $secret);
        } catch (\UnexpectedValueException $e) {
            return response('Invalid payload.', 400);
        } catch (SignatureVerificationException $e) {
            return response('Invalid signature.', 400);
        }

        $object = $event->data->object ?? null;
        $stripe = new StripeClient(config('services.stripe.secret'));

        switch ($event->type) {
            case 'payment_intent.succeeded':
                if ($object) {
                    $nursery = $this->findNurseryForPaymentIntent($object);
                    if ($nursery) {
                        $this->applySuccessfulPayment($nursery, $object, $stripe);
                    }
                }
                break;
            case 'payment_intent.payment_failed':
                if ($object) {
                    $nursery = $this->findNurseryForPaymentIntent($object);
                    if ($nursery) {
                        $this->markPastDue($nursery);
                    }
                }
                break;
        }

        return response('ok', 200);
    }

    private function findNurseryForPaymentIntent($paymentIntent)
    {
        $nurseryId = $paymentIntent->metadata->nursery_id ?? null;

        if ($nurseryId) {
            $nursery = Nursery::find($nurseryId);
            if ($nursery) {
                return $nursery;
            }
        }

        $customerId = $paymentIntent->customer ?? null;
        if ($customerId) {
            return Nursery::where('stripe_customer_id', $customerId)->first();
        }

        return null;
    }

    private function applySuccessfulPayment(Nursery $nursery, $paymentIntent, ?StripeClient $stripe = null)
    {
        $details = $this->billingService->extractPaymentDetails($paymentIntent, $stripe);
        $this->billingService->recordSuccessfulPayment($nursery, $details);
        $this->billingService->sendReceipt($nursery, $details);
    }

    private function markPastDue(Nursery $nursery)
    {
        $this->billingService->markPastDue($nursery);
    }
}
