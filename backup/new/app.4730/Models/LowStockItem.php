<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LowStockItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'low_stock_list_id',
        'item',
        'quantity',
        'sort_order',
    ];

    public function list()
    {
        return $this->belongsTo(LowStockList::class, 'low_stock_list_id');
    }
}
