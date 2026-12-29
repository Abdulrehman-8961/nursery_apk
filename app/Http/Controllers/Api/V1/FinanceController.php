<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Requests\Api\V1\ListRequest;
use App\Http\Resources\V1\PaymentResource;
use App\Models\Payment;
use App\Support\Api\ApiResponse;
use Illuminate\Http\Request;

/** Nursery-owner only (route middleware), as on the web. */
class FinanceController extends ApiController
{
    public function invoice(Payment $payment)
    {
        $data = $this->forwarder()->viewData(\App\Http\Controllers\BillingController::class, 'invoice', [], [$payment]);
        return ApiResponse::success([
            'number' => $data['invoiceNumber'], 'transaction_id' => $data['transactionId'],
            'nursery' => $data['nursery']->only(['name', 'address', 'city', 'postal_code']),
            'contact_email' => optional($data['nursery']->owner)->email,
            'payment' => new PaymentResource($payment),
        ]);
    }

    /** The website's "Print invoice" button, as a PDF. */
    public function invoicePdf(Payment $payment)
    {
        $data = $this->forwarder()->viewData(\App\Http\Controllers\BillingController::class, 'invoice', [], [$payment]);
        abort_unless($data, 404);

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.invoice', $data)->download($data['invoiceNumber'] . '.pdf');
    }

    public function summary(Request $request)
    {
        return ApiResponse::success($this->mobileData($this->mobile()->finance($request))['summary'] ?? null);
    }

    public function payments(ListRequest $request)
    {
        $payments = Payment::where('nursery_id', $this->nursery()->id)
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->paginate($request->perPage());

        // The four stat boxes of the website's Invoices page.
        $all = Payment::where('nursery_id', $this->nursery()->id)->orderByDesc('paid_at')->orderByDesc('id')->get();
        $paid = $all->filter(fn (Payment $payment) => ($payment->status ?? 'succeeded') === 'succeeded');
        $latest = $all->first();
        $stats = [
            ['label' => 'Invoices', 'value' => (string) $all->count(), 'hint' => 'Payment records'],
            ['label' => 'Paid invoices', 'value' => (string) $paid->count(), 'hint' => 'Succeeded payments'],
            ['label' => 'Total paid', 'value' => number_format($paid->sum('amount') / 100, 2) . ' ' . strtoupper(config('services.square.currency', 'gbp')), 'hint' => 'Recorded total'],
            ['label' => 'Latest invoice', 'value' => $latest ? optional($latest->paid_at ?? $latest->created_at)->format('d/m/Y') : 'None', 'hint' => 'Most recent record'],
        ];

        return ApiResponse::list($payments, PaymentResource::class, extra: ['invoice_stats' => $stats]);
    }
}
