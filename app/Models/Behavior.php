<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Behavior extends Model
{
    use HasFactory;

    protected $fillable = [
        'nursery_id',
        'room_id',
        'user_id',
        'recorded_at',
        'all_day',
        'behavior_type',
        'note',
        'extra_note',
        'staff_only',
        'private_notes',
        'image_paths',
    ];

    protected $casts = [
        'recorded_at' => 'datetime',
        'all_day' => 'boolean',
        'staff_only' => 'boolean',
        'image_paths' => 'array',
    ];

    public function children()
    {
        return $this->belongsToMany(Child::class, 'behavior_child');
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

