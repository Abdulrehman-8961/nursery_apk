<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LowStockCatalogItem extends Model
{
    use HasFactory;

    protected $fillable = [
        'nursery_id',
        'name',
        'category',
        'supplier',
    ];

    public function nursery()
    {
        return $this->belongsTo(Nursery::class);
    }
}
