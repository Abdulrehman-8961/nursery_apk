<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Observation extends Model
{
    use HasFactory;

    protected $fillable = [
        'nursery_id',
        'room_id',
        'user_id',
        'recorded_at',
        'description',
        'add_to_portfolio',
        'topics',
        'notes',
        'staff_only',
        'private_notes',
        'image_paths',
    ];

    protected $casts = [
        'recorded_at' => 'datetime',
        'add_to_portfolio' => 'boolean',
        'topics' => 'array',
        'staff_only' => 'boolean',
        'image_paths' => 'array',
    ];

    public function children()
    {
        return $this->belongsToMany(Child::class, 'observation_child');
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

