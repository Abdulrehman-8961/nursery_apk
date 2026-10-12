<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NameToFace extends Model
{
    use HasFactory;

    protected $fillable = [
        'nursery_id',
        'room_id',
        'user_id',
        'recorded_at',
        'target_room',
        'target_playground',
        'selected_scope',
        'selected_count',
        'note',
    ];

    protected $casts = [
        'recorded_at' => 'datetime',
        'target_room' => 'boolean',
        'target_playground' => 'boolean',
        'selected_count' => 'integer',
    ];

    public function children()
    {
        return $this->belongsToMany(Child::class, 'name_to_face_child');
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

