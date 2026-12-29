<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One line on a parent invoice. kind: session, extra, discount or funding (discount and funding are negative). */
class InvoiceLine extends Model
{
    protected $fillable = ['invoice_id', 'kind', 'description', 'quantity', 'unit_amount', 'amount', 'sort'];

    protected $casts = [
        'quantity' => 'float',
        'unit_amount' => 'integer',
        'amount' => 'integer',
    ];

    public function invoice()
    {
        return $this->belongsTo(Invoice::class);
    }
}
