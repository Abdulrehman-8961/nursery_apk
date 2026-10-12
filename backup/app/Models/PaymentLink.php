<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PaymentLink extends Model
{
    use HasFactory;

    protected $fillable = [
        'token',
        'payment_amount',
        'currency',
        'valid_until',
        'created_by',
    ];

    protected $casts = [
        'valid_until' => 'date',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function isExpired()
    {
        if (!$this->valid_until) {
            return true;
        }

        return now()->startOfDay()->gt($this->valid_until->copy()->startOfDay());
    }

    public function isActive()
    {
        return !$this->isExpired();
    }

    public function resolvedCurrency()
    {
        return strtolower((string) config('services.square.currency', 'gbp'));
    }

    public function applyToNursery(Nursery $nursery)
    {
        $nursery->billing_enabled = true;
        $nursery->billing_currency = $this->resolvedCurrency();
        $nursery->billing_monthly_amount = (int) $this->payment_amount;
        $nursery->save();
    }
}
