<?php

namespace App\Http\Controllers;

use App\Models\DirectDebitMandate;
use App\Models\FeeSetting;
use App\Models\Invoice;
use App\Services\NurseryGoCardless;
use App\Services\NurserySquare;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * The parent's invoice page (no login: the link in the email has a long random token) and card payment
 * through the nursery's own Square account, plus Square's webhook for those payments.
 */
class PublicInvoiceController extends Controller
{
    private function find(string $token): Invoice
    {
        $invoice = Invoice::with('child', 'nursery', 'lines', 'payments')->where('public_token', $token)->firstOrFail();
        abort_if(in_array($invoice->status, ['draft', 'void'], true), 404);

        return $invoice;
    }

    public function show(Request $request, string $token)
    {
        $invoice = $this->find($token);
        $square = NurserySquare::for($invoice->nursery_id);

        // Back from Square checkout: record the payment now if Square says it is complete.
        if ($request->boolean('paid') && $invoice->balance() > 0) {
            try {
                $square->sync($invoice);
                $invoice->refresh()->load('payments');
            } catch (RuntimeException $e) {
                Log::warning('Parent invoice Square check failed', ['invoice' => $invoice->id, 'error' => $e->getMessage()]);
            }
        }

        // Back from GoCardless: pick up the new Direct Debit and collect this invoice from it,
        // because the parent chose to pay this invoice by Direct Debit.
        $gocardless = NurseryGoCardless::for($invoice->nursery_id);
        if ($request->boolean('dd') && $gocardless->ready() && $invoice->child) {
            try {
                $gocardless->syncMandates($invoice->child);
                $invoice->refresh();
                if ($invoice->child?->activeMandate() && $invoice->balance() > 0 && !self::isCollecting($invoice)) {
                    $gocardless->collect($invoice);
                }
            } catch (RuntimeException $e) {
                Log::warning('Parent invoice Direct Debit check failed', ['invoice' => $invoice->id, 'error' => $e->getMessage()]);
            }
            $invoice->refresh()->load('payments');
        }
        $mandate = $invoice->child?->activeMandate();
        $owed = $invoice->balance() > 0;
        // While a Direct Debit collection is on its way the card button is hidden, so nobody pays twice.
        $collecting = self::isCollecting($invoice);

        return view('parent_fees.public', [
            'invoice' => $invoice,
            'fees' => FeeSetting::forNursery($invoice->nursery_id),
            'canPayOnline' => $square->ready() && $owed && !$collecting,
            'justPaid' => $request->boolean('paid'),
            // The parent chooses: card, or Direct Debit (set one up, or use the one they already have).
            'canSetUpDirectDebit' => $gocardless->ready() && !$mandate && $owed && !$collecting,
            'canPayByDirectDebit' => $gocardless->ready() && $mandate && $owed && !$collecting,
            'collecting' => $collecting,
            'mandate' => $mandate,
        ]);
    }

    public function pay(string $token)
    {
        $invoice = $this->find($token);
        if (self::isCollecting($invoice)) {
            return redirect()->route('parent-invoices.public', $token)
                ->withErrors(['pay' => __('This invoice is already being collected by Direct Debit.')]);
        }
        try {
            return redirect()->away(NurserySquare::for($invoice->nursery_id)->paymentLink($invoice));
        } catch (RuntimeException $e) {
            return redirect()->route('parent-invoices.public', $token)->withErrors(['pay' => $e->getMessage()]);
        }
    }

    /** A Direct Debit collection for this invoice is on its way (not failed or cancelled). */
    public static function isCollecting(Invoice $invoice): bool
    {
        return (bool) $invoice->gocardless_payment_id
            && !in_array($invoice->dd_status, ['failed', 'cancelled', 'charged_back', 'customer_approval_denied'], true);
    }

    /**
     * Pay by Direct Debit. When the child already has a Direct Debit, this invoice is collected from it
     * straight away; otherwise the parent sets one up on GoCardless's page and comes back here.
     */
    public function directDebit(string $token)
    {
        $invoice = $this->find($token);
        $gocardless = NurseryGoCardless::for($invoice->nursery_id);
        if ($invoice->child?->activeMandate()) {
            if ($invoice->balance() > 0 && !self::isCollecting($invoice)) {
                try {
                    $gocardless->collect($invoice);
                } catch (RuntimeException $e) {
                    return redirect()->route('parent-invoices.public', $token)->withErrors(['pay' => $e->getMessage()]);
                }
            }

            return redirect()->route('parent-invoices.public', $token);
        }

        try {
            $url = $gocardless->setupUrl(
                $invoice->child,
                route('parent-invoices.public', $token) . '?dd=1',
                $invoice->parentEmail(),
                $invoice->child?->parent_name
            );
        } catch (RuntimeException $e) {
            return redirect()->route('parent-invoices.public', $token)->withErrors(['pay' => $e->getMessage()]);
        }

        return redirect()->away($url);
    }

    /** GoCardless events for a nursery's own account: mandates, payments and finished set-ups. */
    public function goCardlessWebhook(Request $request, int $nursery)
    {
        $gocardless = NurseryGoCardless::for($nursery);
        if (!$gocardless->verifyWebhook($request)) {
            return response()->json(['ok' => false], 498);
        }

        foreach ((array) $request->json('events', []) as $event) {
            try {
                $links = (array) ($event['links'] ?? []);
                $type = $event['resource_type'] ?? '';
                if ($type === 'payments' && !empty($links['payment'])) {
                    $invoice = Invoice::where('nursery_id', $nursery)->where('gocardless_payment_id', $links['payment'])->first();
                    if ($invoice) {
                        $gocardless->syncPayment($invoice);
                    }
                } elseif (in_array($type, ['mandates', 'billing_requests'], true)) {
                    $mandate = DirectDebitMandate::where('nursery_id', $nursery)
                        ->where(fn ($q) => $q->where('mandate_id', $links['mandate'] ?? '-')->orWhere('billing_request_id', $links['billing_request'] ?? '-'))
                        ->first();
                    if ($mandate?->child) {
                        $gocardless->syncMandates($mandate->child);
                    }
                }
            } catch (RuntimeException $e) {
                Log::warning('GoCardless webhook event failed', ['nursery' => $nursery, 'event' => $event['id'] ?? null, 'error' => $e->getMessage()]);
            }
        }

        return response()->json(['ok' => true]);
    }

    /** Square "payment.updated" / "payment.created" for a nursery's own account. */
    public function squareWebhook(Request $request, int $nursery)
    {
        $square = NurserySquare::for($nursery);
        if (!$square->verifyWebhook($request)) {
            return response()->json(['ok' => false], 403);
        }
        $orderId = (string) data_get($request->json()->all(), 'data.object.payment.order_id', '');
        if ($orderId !== '') {
            $invoice = Invoice::where('nursery_id', $nursery)->where('square_order_id', $orderId)->first();
            if ($invoice) {
                try {
                    $square->sync($invoice);
                } catch (RuntimeException $e) {
                    Log::warning('Parent invoice webhook sync failed', ['invoice' => $invoice->id, 'error' => $e->getMessage()]);
                }
            }
        }

        return response()->json(['ok' => true]);
    }
}
