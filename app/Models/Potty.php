<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Potty extends Model
{
    use HasFactory;

    protected $fillable = [
        'nursery_id',
        'room_id',
        'user_id',
        'start_time',
        'end_time',
        'duration_minutes',
        'poo',
        'pee',
        'empty',
        'accident',
        'note',
        'extra_note',
        'image_paths',
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'end_time' => 'datetime',
        'poo' => 'boolean',
        'pee' => 'boolean',
        'empty' => 'boolean',
        'accident' => 'boolean',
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
        return $this->belongsToMany(Child::class, 'potty_child')->withTimestamps();
    }
}
