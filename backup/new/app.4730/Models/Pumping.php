<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pumping extends Model
{
    use HasFactory;

    protected $fillable = [
        'nursery_id',
        'room_id',
        'user_id',
        'recorded_at',
        'duration_minutes',
        'bottle_label',
        'volume',
        'unit',
        'side',
        'note',
        'extra_note',
        'image_paths',
    ];

    protected $casts = [
        'recorded_at' => 'datetime',
        'image_paths' => 'array',
        'volume' => 'decimal:2',
    ];

    public function children()
    {
        return $this->belongsToMany(Child::class, 'pumping_child');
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

