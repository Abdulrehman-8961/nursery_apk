<?php

namespace App\Http\Resources\V1;

use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Payment */
class PaymentResource extends JsonResource
{
    public function toArray($request): array
    {
        return [
            'id' => $this->id,
            'gateway' => $this->gateway,
            'amount' => $this->amount,
            'currency' => strtoupper((string) $this->currency),
            'status' => $this->status,
            'description' => $this->description,
            'card_brand' => $this->card_brand,
            'card_last4' => $this->card_last4,
            'paid_at' => optional($this->paid_at)->toIso8601String(),
            'receipt_url' => $this->receipt_url,
        ];
    }
}
