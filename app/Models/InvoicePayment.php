<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Money received against a parent invoice (pence): card through Square, or recorded by staff. */
class InvoicePayment extends Model
{
    protected $fillable = ['invoice_id', 'nursery_id', 'amount', 'method', 'paid_at', 'reference', 'square_payment_id', 'gocardless_payment_id', 'recorded_by'];

    protected $casts = [
        'amount' => 'integer',
        'paid_at' => 'date',
    ];

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }

    public function methodLabel(): string
    {
        return Invoice::METHODS[$this->method] ?? ucfirst(str_replace('_', ' ', $this->method));
    }
}
