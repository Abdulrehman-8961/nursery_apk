<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Diaper extends Model
{
    use HasFactory;

    protected $fillable = [
        'nursery_id',
        'room_id',
        'user_id',
        'changed_at',
        'type',
        'open_air_accident',
        'diaper_cream',
        'diaper_leak',
        'quantity',
        'stool_consistency',
        'stool_color',
        'note',
        'extra_note',
        'image_paths',
    ];

    protected $casts = [
        'changed_at' => 'datetime',
        'open_air_accident' => 'boolean',
        'diaper_cream' => 'boolean',
        'diaper_leak' => 'boolean',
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
        return $this->belongsToMany(Child::class, 'diaper_child')->withTimestamps();
    }
}
