<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AttendanceDispatchLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'nursery_id',
        'child_id',
        'session_date',
        'channel',
        'to',
        'status',
        'error_message',
        'payload',
        'sent_at',
    ];

    protected $casts = [
        'session_date' => 'date',
        'payload' => 'array',
        'sent_at' => 'datetime',
    ];

    public function nursery()
    {
        return $this->belongsTo(Nursery::class);
    }

    public function child()
    {
        return $this->belongsTo(Child::class);
    }
}

