<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LowStockList extends Model
{
    use HasFactory;

    protected $fillable = [
        'nursery_id',
        'user_id',
        'message',
        'status',
        'sent_at',
    ];

    protected $casts = [
        'sent_at' => 'datetime',
    ];

    public function nursery()
    {
        return $this->belongsTo(Nursery::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(LowStockItem::class)->orderBy('sort_order')->orderBy('id');
    }
}

