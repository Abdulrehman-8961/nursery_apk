<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StaffActionLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'nursery_id',
        'user_id',
        'room_id',
        'action',
        'entity_type',
        'entity_id',
        'child_ids',
        'occurred_at',
        'meta',
    ];

    protected $casts = [
        'child_ids' => 'array',
        'occurred_at' => 'datetime',
        'meta' => 'array',
    ];

    public function nursery()
    {
        return $this->belongsTo(Nursery::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }
}

