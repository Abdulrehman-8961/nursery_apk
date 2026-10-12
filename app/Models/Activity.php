<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Activity extends Model
{
    use HasFactory;

    protected $fillable = [
        'nursery_id',
        'room_id',
        'user_id',
        'activity_date',
        'start_time',
        'end_time',
        'duration_minutes',
        'activity_type',
        'reaction',
        'note',
        'extra_note',
        'add_to_portfolio',
        'image_paths',
    ];

    protected $casts = [
        'activity_date' => 'datetime',
        'start_time' => 'datetime',
        'end_time' => 'datetime',
        'add_to_portfolio' => 'boolean',
        'image_paths' => 'array',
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
        return $this->belongsToMany(Child::class, 'activity_child')->withTimestamps();
    }
}
