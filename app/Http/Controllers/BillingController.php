<?php

namespace App\Http\Controllers;

use App\Models\Nursery;
use App\Models\Payment;
use App\Services\NurseryBillingService;
use App\Services\SquarePaymentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class BillingController extends Controller
{
    private NurseryBillingService $billingService;
    private SquarePaymentService $squarePayments;

    public function __construct()
    {
        $this->billingService = app(NurseryBillingService::class);
        $this->squarePayments = app(SquarePaymentService::class);
        $this->middleware('auth')->except('square_webhook', 'appCheckout');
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

    /** Opened from the mobile app with a signed, 15-minute link: sign the owner in, then billing. */
    public function appCheckout(Request $request, \App\Models\User $user)
    {
        abort_unless($user->role === 'nursery', 403);

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect()->route('billing.subscribe');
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
        $transactionId = $payment->gateway_transaction_id
            ?: $payment->gateway_payment_id
            ?: $payment->charge_id
            ?: $payment->payment_intent_id;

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

        if ($nursery->isSubscriptionActive() && !in_array($nursery->gateway_status, ['past_due', 'trial_canceled'], true)) {
            return response()->json(['message' => 'Subscription already active.'], 409);
        }

        if (!$this->squarePayments->isConfigured()) {
            return response()->json(['message' => 'Square is not configured yet.'], 422);
        }

        $validated = $request->validate([
            'source_id' => ['required', 'string'],
            'cardholder_name' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $result = $this->squarePayments->chargeNewCard(
                $nursery,
                $validated['source_id'],
                $validated['cardholder_name'] ?? null
            );
        } catch (\Throwable $e) {
            Log::warning('Square payment failed.', [
                'nursery_id' => $nursery->id,
                'message' => $e->getMessage(),
            ]);

            return response()->json(['message' => $e->getMessage()], 422);
        }

        $payment = $result['payment'] ?? [];
        if (!$this->isSquarePaymentSuccessful($payment)) {
            $this->markPastDue($nursery);

            return response()->json(['message' => 'Payment was not completed.'], 422);
        }

        $this->applySuccessfulSquarePayment($nursery, $payment, $result['card'] ?? null);

        return response()->json([
            'message' => 'Payment recorded.',
            'payment_id' => data_get($payment, 'id'),
        ]);
    }

    /** New nurseries: save the card and start one month free (charged automatically after). */
    public function startTrial(Request $request)
    {
        $nursery = $this->ownerNursery();

        if (!$nursery->canStartTrial()) {
            return response()->json(['message' => 'The free trial is not available for this nursery.'], 409);
        }

        if (!$this->squarePayments->isConfigured()) {
            return response()->json(['message' => 'Square is not configured yet.'], 422);
        }

        $validated = $request->validate([
            'source_id' => ['required', 'string'],
            'cardholder_name' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $result = $this->squarePayments->saveCard(
                $nursery,
                $validated['source_id'],
                $validated['cardholder_name'] ?? null
            );
        } catch (\Throwable $e) {
            Log::warning('Square card save failed.', [
                'nursery_id' => $nursery->id,
                'message' => $e->getMessage(),
            ]);

            return response()->json(['message' => $e->getMessage()], 422);
        }

        $this->billingService->startTrial($nursery, $result['customer'], $result['card']);

        return response()->json(['message' => 'Free trial started.']);
    }

    public function cancelTrial()
    {
        $nursery = $this->ownerNursery();

        if (!$nursery->isOnTrial()) {
            return back()->withErrors(['billing' => 'There is no active free trial to cancel.']);
        }

        $this->billingService->cancelTrial($nursery, $this->squarePayments);

        return back()->with('status', 'Free trial cancelled. Your card will not be charged.');
    }

    private function ownerNursery(): Nursery
    {
        $user = Auth::user();

        if ($user->role !== 'nursery') {
            abort(403);
        }

        $nursery = $user->nursery ?? $user->ownedNursery;
        abort_unless($nursery, 404, 'Nursery not found.');

        return $nursery;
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
            'payment_id' => ['required', 'string'],
        ]);

        try {
            $payment = $this->squarePayments->retrievePayment($validated['payment_id']);
        } catch (\Throwable $e) {
            return response()->json(['message' => 'Unable to verify payment.'], 422);
        }

        $targetNursery = $this->findNurseryForSquarePayment($payment);

        if (!$targetNursery || $targetNursery->id !== $nursery->id) {
            return response()->json(['message' => 'Payment does not match nursery.'], 403);
        }

        if (!$this->isSquarePaymentSuccessful($payment)) {
            return response()->json(['message' => 'Payment not completed yet.'], 422);
        }

        $this->applySuccessfulSquarePayment($targetNursery, $payment);

        return response()->json(['message' => 'Payment recorded.']);
    }

    public function square_webhook(Request $request)
    {
        if (!$this->squarePayments->verifyWebhookSignature($request)) {
            return response('Invalid signature.', 400);
        }

        $payload = $request->json()->all();
        $eventType = (string) data_get($payload, 'type', '');

        if (!in_array($eventType, ['payment.created', 'payment.updated'], true)) {
            return response('ok', 200);
        }

        $payment = data_get($payload, 'data.object.payment');

        if (!is_array($payment)) {
            $paymentId = (string) data_get($payload, 'data.id', '');
            if ($paymentId !== '') {
                try {
                    $payment = $this->squarePayments->retrievePayment($paymentId);
                } catch (\Throwable $e) {
                    Log::warning('Square webhook payment lookup failed.', [
                        'payment_id' => $paymentId,
                        'message' => $e->getMessage(),
                    ]);
                }
            }
        }

        if (is_array($payment)) {
            $nursery = $this->findNurseryForSquarePayment($payment);
            if ($nursery) {
                if ($this->isSquarePaymentSuccessful($payment)) {
                    $this->applySuccessfulSquarePayment($nursery, $payment);
                } elseif ($this->isSquarePaymentFailed($payment)) {
                    $this->markPastDue($nursery);
                }
            }
        }

        return response('ok', 200);
    }

    private function findNurseryForSquarePayment(array $payment): ?Nursery
    {
        $referenceId = (string) data_get($payment, 'reference_id', '');
        if (preg_match('/^nursery:(\d+)$/', $referenceId, $matches)) {
            $nursery = Nursery::find((int) $matches[1]);
            if ($nursery) {
                return $nursery;
            }
        }

        $customerId = data_get($payment, 'customer_id');
        if ($customerId) {
            return Nursery::where('payment_gateway', 'square')
                ->where('gateway_customer_id', $customerId)
                ->first();
        }

        return null;
    }

    private function applySuccessfulSquarePayment(Nursery $nursery, array $payment, ?array $card = null): void
    {
        $details = $this->billingService->extractSquarePaymentDetails($payment, $card);
        $this->billingService->recordSuccessfulPayment($nursery, $details);
        $this->billingService->sendReceipt($nursery, $details);
    }

    private function markPastDue(Nursery $nursery): void
    {
        $this->billingService->markPastDue($nursery);
    }

    private function isSquarePaymentSuccessful(array $payment): bool
    {
        return strtoupper((string) data_get($payment, 'status')) === 'COMPLETED';
    }

    private function isSquarePaymentFailed(array $payment): bool
    {
        return in_array(strtoupper((string) data_get($payment, 'status')), ['CANCELED', 'FAILED'], true);
    }
}
