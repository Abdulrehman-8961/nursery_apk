<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Need extends Model
{
    use HasFactory;

    protected $fillable = [
        'nursery_id',
        'room_id',
        'user_id',
        'recorded_at',
        'need_items',
        'note',
        'extra_note',
    ];

    protected $casts = [
        'recorded_at' => 'datetime',
        'need_items' => 'array',
    ];

    public function children()
    {
        return $this->belongsToMany(Child::class, 'need_child');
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

