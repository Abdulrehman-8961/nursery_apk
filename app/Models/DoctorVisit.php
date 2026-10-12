<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DoctorVisit extends Model
{
    use HasFactory;

    protected $fillable = [
        'nursery_id',
        'room_id',
        'user_id',
        'recorded_at',
        'doctor',
        'reaction',
        'notes',
        'image_paths',
    ];

    protected $casts = [
        'recorded_at' => 'datetime',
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
        return $this->belongsToMany(Child::class, 'doctor_visit_child')->withTimestamps();
    }
}
