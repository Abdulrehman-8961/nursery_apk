<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IncidentReport extends Model
{
    use HasFactory;

    protected $fillable = [
        'nursery_id',
        'room_id',
        'user_id',
        'recorded_at',
        'duration_minutes',
        'title',
        'notes',
        'staff_only',
        'private_notes',
        'image_paths',
    ];

    protected $casts = [
        'recorded_at' => 'datetime',
        'duration_minutes' => 'integer',
        'staff_only' => 'boolean',
        'image_paths' => 'array',
    ];

    public function children()
    {
        return $this->belongsToMany(Child::class, 'incident_report_child');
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

