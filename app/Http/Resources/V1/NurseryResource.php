<?php

namespace App\Http\Resources\V1;

use App\Support\Api\PublicFile;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Nursery */
class NurseryResource extends JsonResource
{
    public function toArray($request): array
    {
        $isOwner = ($request->user()?->role ?? null) === 'nursery';

        return [
            'id' => $this->id,
            'name' => $this->name,
            'operation' => $this->operation,
            'address' => $this->address,
            'city' => $this->city,
            'state' => $this->state,
            'postal_code' => $this->postal_code,
            'country' => $this->country,
            'phone' => $this->phone,
            'timezone' => $this->timezone ?: config('app.timezone'),
            'logo_url' => PublicFile::url($this->logo_path),
            'opening_days' => $this->opening_days ?? [],
            'opening_times' => $this->opening_times ?? [],
            'billing' => $this->when($isOwner, fn () => [
                'enabled' => (bool) $this->billing_enabled,
                'active' => !$this->billing_enabled || $this->isSubscriptionActive(),
                'locked' => (bool) $this->billing_enabled && $this->isSubscriptionLocked(),
                'monthly_amount' => $this->billing_monthly_amount,
                'currency' => $this->billing_currency,
                'current_period_end' => optional($this->current_period_end)->toIso8601String(),
            ]),
        ];
    }
}
