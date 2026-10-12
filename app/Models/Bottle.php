<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\Child;
use App\Models\Room;
use App\Models\User;

class Bottle extends Model
{
    use HasFactory;

    protected $fillable = [
        'nursery_id',
        'room_id',
        'user_id',
        'served_at',
        'duration_minutes',
        'type',
        'quantity',
        'unit',
        'reaction',
        'note',
        'extra_note',
        'image_paths',
    ];

    protected $casts = [
        'served_at' => 'datetime',
        'image_paths' => 'array',
    ];

    public function children()
    {
        return $this->belongsToMany(Child::class, 'bottle_child');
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
