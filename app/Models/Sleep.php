<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Sleep extends Model
{
    use HasFactory;

    protected $fillable = [
        'nursery_id',
        'room_id',
        'user_id',
        'sleep_date',
        'start_time',
        'end_time',
        'duration_minutes',
        'note',
    ];

    protected $casts = [
        'sleep_date' => 'datetime',
        'start_time' => 'datetime',
        'end_time' => 'datetime',
    ];

    public function nursery()
    {
        return $this->belongsTo(Nursery::class);
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function children()
    {
        return $this->belongsToMany(Child::class, 'sleep_child')->withTimestamps();
    }
}
