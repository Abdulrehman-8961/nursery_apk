<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ChildAttendanceSession extends Model
{
    use HasFactory;

    protected $fillable = [
        'nursery_id',
        'room_id',
        'child_id',
        'recorded_by_user_id',
        'session_date',
        'period',
        'checked_in_at',
        'checked_out_at',
        'note',
    ];

    protected $casts = [
        'session_date' => 'date',
        'checked_in_at' => 'datetime',
        'checked_out_at' => 'datetime',
    ];

    public function nursery()
    {
        return $this->belongsTo(Nursery::class);
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function child()
    {
        return $this->belongsTo(Child::class);
    }

    public function recordedBy()
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id');
    }
}

