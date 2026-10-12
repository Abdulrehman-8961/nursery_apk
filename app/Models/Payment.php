<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'nursery_id',
        'gateway',
        'gateway_payment_id',
        'gateway_transaction_id',
        'payment_intent_id',
        'charge_id',
        'amount',
        'currency',
        'card_brand',
        'card_last4',
        'status',
        'description',
        'receipt_url',
        'paid_at',
    ];

    protected $casts = [
        'paid_at' => 'datetime',
    ];

    public function nursery()
    {
        return $this->belongsTo(Nursery::class);
    }
}
