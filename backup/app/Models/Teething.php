<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Teething extends Model
{
    use HasFactory;

    protected $fillable = [
        'nursery_id',
        'room_id',
        'user_id',
        'tooth_key',
        'tooth_label',
        'recorded_at',
        'erupted',
        'lost',
        'extra_note',
        'image_paths',
    ];

    protected $casts = [
        'recorded_at' => 'datetime',
        'erupted' => 'boolean',
        'lost' => 'boolean',
        'image_paths' => 'array',
    ];

    public function children()
    {
        return $this->belongsToMany(Child::class, 'teething_child');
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
