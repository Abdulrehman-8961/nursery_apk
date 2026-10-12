<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Diary extends Model
{
    use HasFactory;

    protected $fillable = [
        'nursery_id',
        'room_id',
        'user_id',
        'entry_at',
        'title',
        'notes',
        'add_to_portfolio',
        'image_paths',
    ];

    protected $casts = [
        'entry_at' => 'datetime',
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
        return $this->belongsToMany(Child::class, 'diary_child')->withTimestamps();
    }
}
