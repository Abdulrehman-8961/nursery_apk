<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Temperature extends Model
{
    use HasFactory;

    protected $fillable = [
        'nursery_id',
        'room_id',
        'user_id',
        'recorded_at',
        'value',
        'unit',
        'note',
        'extra_note',
        'staff_only',
        'private_notes',
        'image_paths',
    ];

    protected $casts = [
        'recorded_at' => 'datetime',
        'staff_only' => 'boolean',
        'image_paths' => 'array',
        'value' => 'decimal:1',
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
        return $this->belongsToMany(Child::class, 'temperature_child')->withTimestamps();
    }
}
