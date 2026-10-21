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
            'payment' => new PaymentResource($payment),
        ]);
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

        return ApiResponse::list($payments, PaymentResource::class);
    }
}
