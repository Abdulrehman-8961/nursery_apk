<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Lesson extends Model
{
    use HasFactory;

    protected $fillable = [
        'nursery_id',
        'room_id',
        'user_id',
        'recorded_at',
        'until_at',
        'duration_minutes',
        'title',
        'notes',
        'staff_only',
        'file_path',
        'original_name',
        'mime_type',
        'file_size',
    ];

    protected $casts = [
        'recorded_at' => 'datetime',
        'until_at' => 'datetime',
        'staff_only' => 'boolean',
    ];

    public function children()
    {
        return $this->belongsToMany(Child::class, 'lesson_child');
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

